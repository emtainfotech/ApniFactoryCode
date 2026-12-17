<?php

namespace App\Services;

use App\Helper\Helper;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderCommissionSnapshot;
use App\Models\ReturnEvidence;
use App\Models\ReturnFinancialLedger;
use App\Models\ReturnInspection;
use App\Models\ReturnItem;
use App\Models\ReturnRefund;
use App\Models\ReturnReplacement;
use App\Models\ReturnRequest;
use App\Models\ReturnSellerResponse;
use App\Models\ReturnShipment;
use App\Models\ReturnStatusHistory;
use App\Models\SellerFulfilment;
use App\Models\SellerSettlement;
use App\Models\Transection;
use App\Traits\WhatsappTraits;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReturnManagementService
{
    use WhatsappTraits;

    public function __construct(
        protected SellerPayoutService $payoutService
    ) {
    }

    /**
     * Inspect an order and return exact item/size/pack combinations with purchased vs remaining returnable qty.
     */
    public function getEligibleOrderItems(Order $order, ?int $customerId = null): array
    {
        if ($customerId !== null && (int) $order->customer_id !== $customerId) {
            throw ValidationException::withMessages([
                'order' => ['You do not have permission to view return eligibility for this order.'],
            ]);
        }

        $latestStatus = (string) (DB::table('order_status')
            ->where('order_id', $order->id)
            ->orderByDesc('id')
            ->value('status') ?? '');

        $lowerStatus = strtolower(trim($latestStatus));
        if (in_array($lowerStatus, ['cancelled', 'rejected', 'failed'], true)) {
            return [
                'eligible'              => false,
                'reason'                => "Returns are not allowed for {$latestStatus} orders.",
                'order_status'          => $latestStatus,
                'window_days'           => (int) config('returns.return_window_days', 21),
                'delivered_at'          => null,
                'return_window_ends_at' => null,
                'within_window'         => false,
                'items'                 => [],
            ];
        }

        // Resolve delivery / dispatch timestamps without mutating order table
        $fulfilment = SellerFulfilment::where('order_id', $order->id)->first();
        $deliveredRow = DB::table('order_status')
            ->where('order_id', $order->id)
            ->whereRaw("LOWER(status) IN ('delivered')")
            ->orderByDesc('id')
            ->first();

        $deliveredAt = null;
        if ($fulfilment?->buyer_acknowledged_at) {
            $deliveredAt = Carbon::parse($fulfilment->buyer_acknowledged_at);
        } elseif ($deliveredRow && !empty($deliveredRow->created_at)) {
            $deliveredAt = Carbon::parse($deliveredRow->created_at);
        }

        $windowDays = (int) config('returns.return_window_days', 21);
        $anchorForWindow = $deliveredAt ?? ($fulfilment?->dispatched_at ? Carbon::parse($fulfilment->dispatched_at) : null);
        $windowEndsAt = $anchorForWindow ? $anchorForWindow->copy()->addDays($windowDays) : null;
        $withinWindow = $windowEndsAt ? now()->lessThanOrEqualTo($windowEndsAt) : true;

        $details = DB::table('orderdetail')
            ->where(function ($q) use ($order) {
                $q->where('order_id', $order->id)
                  ->orWhere('orderno', $order->orderno);
            })
            ->get();

        // Sum previously submitted (non-rejected/non-cancelled) return items for accurate remaining quantities
        $existingReturns = ReturnItem::query()
            ->join('return_requests', 'return_items.return_request_id', '=', 'return_requests.id')
            ->where('return_requests.order_id', $order->id)
            ->where('return_requests.status', '!=', ReturnRequest::STATUS_REJECTED)
            ->select('return_items.*')
            ->get();

        $returnedMap = [];
        foreach ($existingReturns as $ri) {
            $key = $this->makeItemKey(
                (int) ($ri->order_detail_id ?? 0),
                $ri->product_attributes_id ? (int) $ri->product_attributes_id : null,
                (string) $ri->pack_size,
                (string) $ri->color
            );
            $returnedMap[$key] = ($returnedMap[$key] ?? 0) + (int) $ri->return_qty;
        }

        $items = [];
        foreach ($details as $od) {
            $rawAttr = json_decode($od->attribute, true);
            $attrList = [];
            if (is_array($rawAttr)) {
                $attrList = array_is_list($rawAttr) ? $rawAttr : [$rawAttr];
            }

            if (empty($attrList)) {
                $attrList = [[
                    'boxpacking' => 'Standard Pack',
                    'color'      => 'Standard',
                    'qty'        => 1,
                    'unitprice'  => (float) ($order->grandtotal ?? 0),
                    'totalprice' => (float) ($order->grandtotal ?? 0),
                    'tax'        => 18,
                    'taxamount'  => 0,
                ]];
            }

            foreach ($attrList as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $qtyVal = max(1, (int) ($row['qty'] ?? $row['quantity'] ?? 1));
                $unitVal = (float) ($row['unitprice'] ?? $row['unit_price'] ?? $row['prprice'] ?? $row['price'] ?? 0);
                $totalVal = (float) ($row['totalprice'] ?? $row['total_price'] ?? $row['amntaftrcoupn'] ?? $row['amount'] ?? $row['total'] ?? ($unitVal * $qtyVal));
                if ($unitVal <= 0 && $totalVal > 0) {
                    $unitVal = round($totalVal / $qtyVal, 2);
                }

                $packSize = trim((string) ($row['boxpacking'] ?? $row['pack_size'] ?? $row['size'] ?? '')) ?: 'Standard Pack';
                $color = trim((string) ($row['color'] ?? $row['shade'] ?? '')) ?: 'Standard';
                $attrId = isset($row['product_attributes_id']) ? (int) $row['product_attributes_id'] : null;
                $taxRate = (float) preg_replace('/[^0-9.]/', '', (string) ($row['tax'] ?? '18'));
                $taxAmt = (float) ($row['taxamount'] ?? 0);

                $key = $this->makeItemKey((int) $od->id, $attrId, $packSize, $color);
                $alreadyReturned = (int) ($returnedMap[$key] ?? 0);
                $remainingQty = max(0, $qtyVal - $alreadyReturned);

                $items[] = [
                    'item_key'              => $key,
                    'order_detail_id'       => (int) $od->id,
                    'product_id'            => $od->product_id ? (int) $od->product_id : null,
                    'product_attributes_id' => $attrId,
                    'product_name'          => (string) $od->productname,
                    'product_image'         => $od->productimage ?? null,
                    'hsn_code'              => $od->hsn ?? null,
                    'pack_size'             => $packSize,
                    'color'                 => $color,
                    'purchased_qty'         => $qtyVal,
                    'already_returned_qty'  => $alreadyReturned,
                    'remaining_qty'         => $remainingQty,
                    'unit_price'            => round($unitVal, 2),
                    'tax_rate'              => $taxRate,
                    'unit_tax_amount'       => $qtyVal > 0 ? round($taxAmt / $qtyVal, 2) : 0,
                    'line_total'            => round($totalVal, 2),
                ];
            }
        }

        $hasReturnableQty = collect($items)->sum('remaining_qty') > 0;
        $daysRemaining = ($withinWindow && $windowEndsAt)
            ? max(0, (int) now()->startOfDay()->diffInDays($windowEndsAt->copy()->startOfDay(), false))
            : 0;
        if ($withinWindow && $daysRemaining === 0 && $windowEndsAt && now()->lessThan($windowEndsAt)) {
            $daysRemaining = 1;
        }

        return [
            'eligible'                     => $hasReturnableQty && $withinWindow,
            'reason'                       => !$withinWindow
                ? "The {$windowDays}-day return & exchange window expired on {$windowEndsAt->format('d M Y')}."
                : (!$hasReturnableQty ? 'All quantities from this order already have active or completed return/exchange requests.' : 'Eligible for item/size return or exchange.'),
            'order_status'                 => $latestStatus ?: 'Order Placed',
            'delivered'                    => $deliveredAt !== null,
            'window_days'                  => $windowDays,
            'delivered_at'                 => $deliveredAt?->toIso8601String(),
            'return_window_ends_at'        => $windowEndsAt?->toIso8601String(),
            'return_window_days_remaining' => $daysRemaining,
            'within_window'                => $withinWindow,
            'items'                        => $items,
        ];
    }

    /**
     * Create a new Return / Replacement Request with partial/full pack-size & quantity guards.
     */
    public function createReturnRequest(
        Order $order,
        int $customerId,
        array $payload,
        array $evidenceFiles = [],
        bool $isAdminOverride = false
    ): ReturnRequest {
        if ((int) $order->customer_id !== $customerId && !$isAdminOverride) {
            throw ValidationException::withMessages([
                'customer' => ['You are not authorized to raise a return request for this order.'],
            ]);
        }

        // Idempotency guard for retries/double-taps
        $idempotencyKey = !empty($payload['idempotency_key']) ? trim((string) $payload['idempotency_key']) : null;
        if ($idempotencyKey) {
            $existing = ReturnRequest::with(['items', 'evidence', 'statusHistory'])
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        $reasonCode = trim((string) ($payload['reason_code'] ?? ''));
        $reasonsConfig = config('returns.reasons', []);
        if (!isset($reasonsConfig[$reasonCode])) {
            throw ValidationException::withMessages([
                'reason_code' => ['Please select a valid return reason from the policy list.'],
            ]);
        }

        $reasonMeta = $reasonsConfig[$reasonCode];
        if (empty($reasonMeta['eligible']) && !$isAdminOverride) {
            throw ValidationException::withMessages([
                'reason_code' => ["Reason '{$reasonMeta['label']}' is not eligible under standard return policy: {$reasonMeta['description']}"],
            ]);
        }

        $eligibility = $this->getEligibleOrderItems($order, $isAdminOverride ? null : $customerId);
        if (!$eligibility['within_window'] && !$isAdminOverride) {
            throw ValidationException::withMessages([
                'window' => [$eligibility['reason']],
            ]);
        }

        if (in_array(strtolower((string) $eligibility['order_status']), ['cancelled', 'rejected', 'failed'], true)) {
            throw ValidationException::withMessages([
                'order' => ["Cannot initiate a return for a {$eligibility['order_status']} order."],
            ]);
        }

        $requestedItems = $payload['items'] ?? [];
        if (!is_array($requestedItems) || empty($requestedItems)) {
            throw ValidationException::withMessages([
                'items' => ['Please select at least one product, pack size, and quantity to return.'],
            ]);
        }

        // Index eligible items by key & fallback matcher
        $eligibleByKey = [];
        foreach ($eligibility['items'] as $item) {
            $eligibleByKey[$item['item_key']] = $item;
        }

        $validatedLines = [];
        $totalQty = 0;
        $totalTax = 0.0;
        $totalAmount = 0.0;

        foreach ($requestedItems as $reqLine) {
            $returnQty = (int) ($reqLine['return_qty'] ?? 0);
            if ($returnQty <= 0) {
                continue;
            }

            $matched = $this->matchEligibleItem($eligibility['items'], $reqLine);
            if (!$matched) {
                throw ValidationException::withMessages([
                    'items' => ['One or more selected products or pack sizes were not found in this order.'],
                ]);
            }

            if ($returnQty > (int) $matched['remaining_qty']) {
                throw ValidationException::withMessages([
                    'items' => [
                        "Requested return quantity ({$returnQty}) for '{$matched['product_name']} - {$matched['pack_size']}' exceeds remaining eligible quantity ({$matched['remaining_qty']} of {$matched['purchased_qty']}).",
                    ],
                ]);
            }

            $unitPrice = (float) $matched['unit_price'];
            $unitTax = (float) $matched['unit_tax_amount'];
            $lineTotal = round(($unitPrice * $returnQty) + ($unitTax * $returnQty), 2);
            // If unit_price was already tax-inclusive in orderdetail.totalprice, cap line_total cleanly
            $lineSubtotal = round($matched['purchased_qty'] > 0 ? ($matched['line_total'] / $matched['purchased_qty']) * $returnQty : ($unitPrice * $returnQty), 2);
            if ($lineSubtotal > 0) {
                $lineTotal = $lineSubtotal;
            }
            $lineTax = round($unitTax * $returnQty, 2);

            $validatedLines[] = [
                'order_detail_id'       => $matched['order_detail_id'],
                'product_id'            => $matched['product_id'],
                'product_attributes_id' => $matched['product_attributes_id'],
                'product_name'          => $matched['product_name'],
                'sku'                   => $reqLine['sku'] ?? ($matched['hsn_code'] ?: 'SKU-' . ($matched['product_id'] ?? $matched['order_detail_id'])),
                'pack_size'             => $matched['pack_size'],
                'color'                 => $matched['color'],
                'hsn_code'              => $matched['hsn_code'],
                'ordered_qty'           => $matched['purchased_qty'],
                'return_qty'            => $returnQty,
                'unit_price'            => $unitPrice,
                'tax_rate'              => $matched['tax_rate'],
                'tax_amount'            => $lineTax,
                'line_total'            => $lineTotal,
                'condition_notes'       => $reqLine['condition_notes'] ?? null,
                'inspection_result'     => 'pending',
            ];

            $totalQty += $returnQty;
            $totalTax += $lineTax;
            $totalAmount += $lineTotal;
        }

        if (empty($validatedLines)) {
            throw ValidationException::withMessages([
                'items' => ['Select a return quantity of at least 1 unit for any item.'],
            ]);
        }

        $maxImages = (int) config('returns.max_evidence_images', 5);
        $validFiles = array_values(array_filter($evidenceFiles, fn ($f) => $f instanceof UploadedFile));
        if (count($validFiles) > $maxImages + 1) {
            throw ValidationException::withMessages([
                'evidence' => ["You can attach up to {$maxImages} photos and 1 video per return request."],
            ]);
        }

        $returnType = in_array(($payload['return_type'] ?? 'refund'), ['refund', 'replacement'], true)
            ? $payload['return_type']
            : 'refund';

        return DB::transaction(function () use (
            $order,
            $customerId,
            $payload,
            $validatedLines,
            $totalQty,
            $totalTax,
            $totalAmount,
            $validFiles,
            $reasonCode,
            $reasonMeta,
            $eligibility,
            $returnType,
            $idempotencyKey,
            $isAdminOverride
        ) {
            $fulfilment = SellerFulfilment::where('order_id', $order->id)->first();
            $companyId = $fulfilment?->company_id ?? DB::table('companies')->where('user_id', $order->user_id)->value('id');
            $rmaNumber = $this->generateUniqueRmaNumber();
            $slaHours = (int) config('returns.seller_response_sla_hours', 48);

            $rma = ReturnRequest::create([
                'rma_number'               => $rmaNumber,
                'order_id'                 => $order->id,
                'parent_order_id'          => $order->parent_order_id ?: $order->id,
                'orderno'                  => $order->orderno,
                'customer_id'              => $order->customer_id,
                'seller_user_id'           => (int) $order->user_id,
                'company_id'               => $companyId,
                'fulfilment_id'            => $fulfilment?->id,
                'return_type'              => $returnType,
                'reason_code'              => $reasonCode,
                'reason_label'             => $reasonMeta['label'],
                'responsibility_type'      => $reasonMeta['responsibility'] ?? 'seller',
                'status'                   => ReturnRequest::STATUS_REQUESTED,
                'buyer_remarks'            => $payload['remarks'] ?? null,
                'is_policy_override'       => $isAdminOverride && empty($reasonMeta['eligible']),
                'override_reason'          => $payload['override_reason'] ?? null,
                'batch_number'             => $payload['batch_number'] ?? null,
                'mfg_date'                 => $payload['mfg_date'] ?? null,
                'shade_code'               => $payload['shade_code'] ?? null,
                'product_condition'        => $payload['product_condition'] ?? null,
                'freight_payer'            => $reasonMeta['default_freight_payer'] ?? 'seller',
                'requested_at'             => now(),
                'delivered_at_snapshot'    => $eligibility['delivered_at'] ? Carbon::parse($eligibility['delivered_at']) : null,
                'return_window_ends_at'    => $eligibility['return_window_ends_at'] ? Carbon::parse($eligibility['return_window_ends_at']) : now()->addDays(21),
                'seller_response_deadline' => now()->addHours($slaHours),
                'idempotency_key'          => $idempotencyKey ?: Str::uuid()->toString(),
                'total_return_qty'         => $totalQty,
                'total_tax_amount'         => round($totalTax, 2),
                'total_return_amount'      => round($totalAmount, 2),
            ]);

            foreach ($validatedLines as $line) {
                $rma->items()->create($line);
            }

            $customer = Customer::find($order->customer_id);
            foreach ($validFiles as $file) {
                $this->storeEvidenceFile($rma, $file, (int) $order->customer_id, 'buyer');
            }

            $this->logStatusTransition(
                $rma,
                null,
                ReturnRequest::STATUS_REQUESTED,
                (int) $order->customer_id,
                'buyer',
                $customer?->name ?? 'Buyer',
                "Return request {$rmaNumber} submitted for {$totalQty} unit(s) ({$reasonMeta['label']})."
            );

            // Notify seller immediately for 48h review & put return hold on settlement
            $settlement = SellerSettlement::where('order_id', $order->id)->first();
            if ($settlement) {
                $this->payoutService->refreshReturnImpact($settlement);
            }

            $this->notifyStakeholders($rma, 'REQUESTED');

            return $rma->load(['items', 'evidence', 'statusHistory']);
        });
    }

    /**
     * Seller response action: accept, dispute (mandatory reason + evidence), offer_replacement, request_info.
     * Enforces Blueprint restrictions: Sellers CANNOT issue refunds or close returns independently.
     */
    public function sellerRespond(
        ReturnRequest $rma,
        int $sellerUserId,
        string $sellerName,
        string $action,
        array $payload = [],
        $evidenceFile = null
    ): ReturnRequest {
        if ((int) $rma->seller_user_id !== $sellerUserId) {
            throw ValidationException::withMessages([
                'seller' => ['Unauthorized. You do not own this return request.'],
            ]);
        }

        if ($rma->isTerminal()) {
            throw ValidationException::withMessages([
                'status' => ['This return request is already finalized and cannot be modified.'],
            ]);
        }

        $allowedActions = ['accept', 'dispute', 'offer_replacement', 'request_info'];
        if (!in_array($action, $allowedActions, true)) {
            throw ValidationException::withMessages([
                'action' => ['Invalid seller action. Sellers may accept, dispute with evidence, offer replacement, or request info.'],
            ]);
        }

        $reason = trim((string) ($payload['reason'] ?? ''));
        $comments = trim((string) ($payload['comments'] ?? ''));
        $evidencePath = !empty($payload['evidence_path']) ? (string) $payload['evidence_path'] : null;

        if ($action === 'dispute') {
            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => ['A clear dispute reason is mandatory when disputing a return request.'],
                ]);
            }
            if (!($evidenceFile instanceof UploadedFile) && empty($evidencePath)) {
                throw ValidationException::withMessages([
                    'evidence' => ['Supporting dispatch/packaging/QC evidence file is mandatory to dispute a return.'],
                ]);
            }
        }

        return DB::transaction(function () use ($rma, $sellerUserId, $sellerName, $action, $reason, $comments, $evidenceFile, $evidencePath) {
            $storedPath = $evidencePath;
            if ($evidenceFile instanceof UploadedFile) {
                $ev = $this->storeEvidenceFile($rma, $evidenceFile, $sellerUserId, 'seller', 'Seller response evidence');
                $storedPath = $ev->file_path;
            }

            ReturnSellerResponse::create([
                'return_request_id' => $rma->id,
                'seller_user_id'    => $sellerUserId,
                'action'            => $action,
                'reason'            => $reason ?: ucfirst(str_replace('_', ' ', $action)),
                'comments'          => $comments,
                'evidence_path'     => $storedPath,
                'responded_at'      => now(),
            ]);

            $prevStatus = $rma->status;
            $newStatus = match ($action) {
                'accept', 'offer_replacement' => ReturnRequest::STATUS_SELLER_ACCEPTED,
                'dispute'                     => ReturnRequest::STATUS_SELLER_DISPUTED,
                'request_info'                => ReturnRequest::STATUS_UNDER_REVIEW,
            };

            $updates = ['status' => $newStatus];
            if ($action === 'offer_replacement') {
                $updates['return_type'] = 'replacement';
            }

            $rma->update($updates);

            $this->logStatusTransition(
                $rma,
                $prevStatus,
                $newStatus,
                $sellerUserId,
                'seller',
                $sellerName,
                "Seller action '{$action}': " . ($reason ?: $comments ?: 'Updated by seller')
            );

            $settlement = SellerSettlement::where('order_id', $rma->order_id)->first();
            if ($settlement) {
                $this->payoutService->refreshReturnImpact($settlement);
            }

            $this->notifyStakeholders($rma->fresh(), $newStatus);

            return $rma->fresh(['items', 'evidence', 'sellerResponses', 'statusHistory']);
        });
    }

    /**
     * Admin adjudication actions: under_review, request_seller, approve, reject, override_dispute, close.
     */
    public function adminReviewAction(
        ReturnRequest $rma,
        int $adminId,
        string $adminName,
        string $decision,
        array $payload = []
    ): ReturnRequest {
        return DB::transaction(function () use ($rma, $adminId, $adminName, $decision, $payload) {
            $prevStatus = $rma->status;
            $remarks = trim((string) ($payload['remarks'] ?? ''));

            if ($decision === 'under_review') {
                $rma->update(['status' => ReturnRequest::STATUS_UNDER_REVIEW, 'admin_remarks' => $remarks ?: $rma->admin_remarks]);
            } elseif ($decision === 'request_seller') {
                $rma->update([
                    'status'                   => ReturnRequest::STATUS_SELLER_RESPONSE_PENDING,
                    'seller_response_deadline' => now()->addHours((int) config('returns.seller_response_sla_hours', 48)),
                    'admin_remarks'            => $remarks ?: $rma->admin_remarks,
                ]);
            } elseif (in_array($decision, ['approve', 'override_dispute'], true)) {
                $freightPayer = $payload['freight_payer'] ?? $rma->freight_payer;
                $updates = [
                    'status'              => ReturnRequest::STATUS_APPROVED,
                    'approved_at'         => now(),
                    'approved_by_user_id' => $adminId,
                    'freight_payer'       => $freightPayer,
                    'admin_remarks'       => $remarks ?: $rma->admin_remarks,
                ];
                if ($decision === 'override_dispute' || !empty($payload['is_policy_override'])) {
                    $updates['is_policy_override'] = true;
                    $updates['override_reason'] = $payload['override_reason'] ?? ($remarks ?: 'Approved by Admin override');
                }
                if (!empty($payload['return_type']) && in_array($payload['return_type'], ['refund', 'replacement'], true)) {
                    $updates['return_type'] = $payload['return_type'];
                }
                $rma->update($updates);
            } elseif ($decision === 'reject') {
                if ($remarks === '' && empty($payload['rejection_reason'])) {
                    throw ValidationException::withMessages([
                        'rejection_reason' => ['Rejection reason is mandatory when rejecting a return request.'],
                    ]);
                }
                $reasonText = $payload['rejection_reason'] ?? $remarks;
                $rma->update([
                    'status'           => ReturnRequest::STATUS_REJECTED,
                    'rejection_reason' => $reasonText,
                    'admin_remarks'    => $remarks ?: $rma->admin_remarks,
                    'closed_at'        => now(),
                ]);
            } elseif ($decision === 'close') {
                $rma->update([
                    'status'        => ReturnRequest::STATUS_CLOSED,
                    'admin_remarks' => $remarks ?: $rma->admin_remarks,
                    'closed_at'     => now(),
                ]);
            } else {
                throw ValidationException::withMessages([
                    'decision' => ["Unsupported admin action '{$decision}'."],
                ]);
            }

            $rma = $rma->fresh();
            $this->logStatusTransition(
                $rma,
                $prevStatus,
                $rma->status,
                $adminId,
                'admin',
                $adminName,
                $remarks ?: "Admin action: {$decision}"
            );

            $settlement = SellerSettlement::where('order_id', $rma->order_id)->first();
            if ($settlement) {
                $this->payoutService->refreshReturnImpact($settlement);
            }

            $this->notifyStakeholders($rma, $rma->status);

            return $rma->load(['items', 'evidence', 'sellerResponses', 'statusHistory', 'shipments', 'inspections', 'refund', 'replacement']);
        });
    }

    /**
     * Schedule or update reverse pickup / shipment for an approved return.
     */
    public function scheduleReversePickup(ReturnRequest $rma, int $adminId, string $adminName, array $data): ReturnShipment
    {
        return DB::transaction(function () use ($rma, $adminId, $adminName, $data) {
            $shipment = ReturnShipment::create([
                'return_request_id'   => $rma->id,
                'shipment_direction'  => 'reverse',
                'courier_name'        => $data['courier_name'] ?? 'Authorized Logistics Partner',
                'awb_lr_number'       => $data['awb_lr_number'] ?? null,
                'pickup_address'      => $data['pickup_address'] ?? ($rma->order?->address ?? null),
                'drop_address'        => $data['drop_address'] ?? null,
                'freight_payer'       => $data['freight_payer'] ?? $rma->freight_payer,
                'freight_amount'      => (float) ($data['freight_amount'] ?? 0),
                'pickup_scheduled_at' => !empty($data['pickup_scheduled_at']) ? Carbon::parse($data['pickup_scheduled_at']) : now()->addDay(),
                'status'              => !empty($data['awb_lr_number']) ? 'in_transit' : 'scheduled',
                'tracking_url'        => $data['tracking_url'] ?? null,
                'notes'               => $data['notes'] ?? null,
            ]);

            $prevStatus = $rma->status;
            $newStatus = !empty($data['awb_lr_number']) ? ReturnRequest::STATUS_IN_TRANSIT : ReturnRequest::STATUS_RETURN_INITIATED;
            $rma->update(['status' => $newStatus, 'freight_payer' => $shipment->freight_payer]);

            $this->logStatusTransition(
                $rma,
                $prevStatus,
                $newStatus,
                $adminId,
                'admin',
                $adminName,
                "Reverse pickup assigned via {$shipment->courier_name}" . ($shipment->awb_lr_number ? " (LR/AWB: {$shipment->awb_lr_number})" : '')
            );

            $this->notifyStakeholders($rma->fresh(), $newStatus);

            return $shipment;
        });
    }

    /**
     * Mark reverse shipment status (picked_up / in_transit / received).
     */
    public function updateShipmentStage(ReturnRequest $rma, int $shipmentId, string $stage, int $adminId, string $adminName, ?string $awb = null): ReturnShipment
    {
        return DB::transaction(function () use ($rma, $shipmentId, $stage, $adminId, $adminName, $awb) {
            $shipment = ReturnShipment::where('return_request_id', $rma->id)->findOrFail($shipmentId);
            $updates = ['status' => $stage];
            if ($awb) {
                $updates['awb_lr_number'] = $awb;
            }
            if (in_array($stage, ['picked_up', 'in_transit'], true) && !$shipment->dispatched_at) {
                $updates['dispatched_at'] = now();
            }
            if ($stage === 'received') {
                $updates['received_at'] = now();
            }
            $shipment->update($updates);

            $prevStatus = $rma->status;
            $nextStatus = match ($stage) {
                'picked_up', 'in_transit' => ReturnRequest::STATUS_IN_TRANSIT,
                'received'                => ReturnRequest::STATUS_INSPECTION_PENDING,
                default                   => $rma->status,
            };

            if ($nextStatus !== $rma->status) {
                $rma->update(['status' => $nextStatus]);
                $this->logStatusTransition($rma, $prevStatus, $nextStatus, $adminId, 'warehouse', $adminName, "Return shipment updated to {$stage}.");
                $this->notifyStakeholders($rma->fresh(), $nextStatus);
            }

            return $shipment->fresh();
        });
    }

    /**
     * Record QC / physical inspection at factory or warehouse.
     */
    public function recordInspection(ReturnRequest $rma, int $adminId, string $inspectorName, array $data, $evidenceFile = null): ReturnInspection
    {
        return DB::transaction(function () use ($rma, $adminId, $inspectorName, $data, $evidenceFile) {
            $evidencePath = null;
            if ($evidenceFile instanceof UploadedFile) {
                $ev = $this->storeEvidenceFile($rma, $evidenceFile, $adminId, 'inspector', 'QC Inspection Photo');
                $evidencePath = $ev->file_path;
            }

            $receivedQty = (int) ($data['received_qty'] ?? $rma->total_return_qty);
            $passedQty = (int) ($data['passed_qty'] ?? $receivedQty);
            $failedQty = max(0, $receivedQty - $passedQty);
            $result = in_array(($data['result'] ?? ''), ['passed', 'partial', 'failed'], true)
                ? $data['result']
                : ($passedQty === 0 ? 'failed' : ($failedQty > 0 ? 'partial' : 'passed'));

            $inspection = ReturnInspection::create([
                'return_request_id' => $rma->id,
                'inspector_user_id' => $adminId,
                'inspector_name'    => $inspectorName,
                'inspected_at'      => now(),
                'received_qty'      => $receivedQty,
                'passed_qty'        => $passedQty,
                'failed_qty'        => $failedQty,
                'condition_grade'   => $data['condition_grade'] ?? 'damaged_packaging',
                'result'            => $result,
                'remarks'           => $data['remarks'] ?? null,
                'evidence_path'     => $evidencePath,
            ]);

            foreach ($rma->items as $item) {
                $item->update(['inspection_result' => $result]);
            }

            $prevStatus = $rma->status;
            $this->logStatusTransition($rma, $prevStatus, ReturnRequest::STATUS_INSPECTION_COMPLETED, $adminId, 'inspector', $inspectorName, "QC inspection recorded: {$result} ({$passedQty}/{$receivedQty} passed).");

            if ($result === 'failed') {
                $rma->update([
                    'status'           => ReturnRequest::STATUS_REJECTED,
                    'rejection_reason' => $data['remarks'] ?? 'Failed physical quality inspection.',
                    'closed_at'        => now(),
                ]);
                $this->logStatusTransition($rma, ReturnRequest::STATUS_INSPECTION_COMPLETED, ReturnRequest::STATUS_REJECTED, $adminId, 'inspector', $inspectorName, 'Return rejected after QC inspection.');
            } else {
                $nextStage = $rma->return_type === 'replacement'
                    ? ReturnRequest::STATUS_REPLACEMENT_PENDING
                    : ReturnRequest::STATUS_REFUND_PENDING;

                $rma->update(['status' => $nextStage]);
                $this->logStatusTransition($rma, ReturnRequest::STATUS_INSPECTION_COMPLETED, $nextStage, $adminId, 'system', 'System', "Moved to {$nextStage} after QC {$result}.");
            }

            $settlement = SellerSettlement::where('order_id', $rma->order_id)->first();
            if ($settlement) {
                $this->payoutService->refreshReturnImpact($settlement);
            }

            $this->notifyStakeholders($rma->fresh(), $rma->status);

            return $inspection;
        });
    }

    /**
     * Process refund to buyer linked to original payment/PayU transaction & post ReturnFinancialLedger entries.
     * Prevents duplicate refunds via single-row uniqueness and status lock.
     */
    public function processRefund(ReturnRequest $rma, int $adminId, string $adminName, array $payload = []): ReturnRefund
    {
        return DB::transaction(function () use ($rma, $adminId, $adminName, $payload) {
            $lockedRma = ReturnRequest::where('id', $rma->id)->lockForUpdate()->firstOrFail();

            if ($lockedRma->status === ReturnRequest::STATUS_REJECTED) {
                throw ValidationException::withMessages([
                    'refund' => ['Cannot process a refund for a rejected return request.'],
                ]);
            }

            $existingRefund = ReturnRefund::where('return_request_id', $lockedRma->id)->first();
            if ($existingRefund && $existingRefund->status === 'processed') {
                throw ValidationException::withMessages([
                    'refund' => ["Refund {$existingRefund->refund_ref} has already been processed for RMA {$lockedRma->rma_number}. Duplicate refunds are blocked."],
                ]);
            }

            $amount = isset($payload['refund_amount']) && (float) $payload['refund_amount'] > 0
                ? round((float) $payload['refund_amount'], 2)
                : (float) $lockedRma->total_return_amount;

            if ($amount > (float) $lockedRma->total_return_amount) {
                throw ValidationException::withMessages([
                    'refund_amount' => ["Refund amount cannot exceed approved return total of Rs.{$lockedRma->total_return_amount}."],
                ]);
            }

            $txn = Transection::where('order_id', $lockedRma->order_id)
                ->orWhere('order_no', $lockedRma->orderno)
                ->orderByDesc('id')
                ->first();

            $mode = in_array(($payload['refund_mode'] ?? 'payu'), ['payu', 'bank_transfer', 'wallet', 'credit_note'], true)
                ? $payload['refund_mode']
                : 'payu';

            $refundRef = $existingRefund?->refund_ref ?? ('REF-' . date('Y') . '-' . strtoupper(Str::random(7)));
            $gatewayRefundId = $payload['gateway_refund_id'] ?? ($mode === 'payu' ? ('PAYU-RFD-' . strtoupper(Str::random(8))) : ('MANUAL-' . strtoupper(Str::random(6))));

            $refund = ReturnRefund::updateOrCreate(
                ['return_request_id' => $lockedRma->id],
                [
                    'order_id'             => $lockedRma->order_id,
                    'customer_id'          => $lockedRma->customer_id,
                    'transection_id'       => $txn?->id,
                    'refund_ref'           => $refundRef,
                    'original_txnid'       => $txn?->txnid,
                    'gateway_mihpayid'     => $txn?->gateway_payment_id ?: $txn?->txnid,
                    'gateway_refund_id'    => $gatewayRefundId,
                    'refund_mode'          => $mode,
                    'refund_amount'        => $amount,
                    'status'               => 'processed',
                    'initiated_by_user_id' => $adminId,
                    'initiated_at'         => now(),
                    'processed_at'         => now(),
                    'notes'                => $payload['notes'] ?? "Refund processed via {$mode} against original Txn " . ($txn?->txnid ?? 'N/A'),
                ]
            );

            $prevStatus = $lockedRma->status;
            $lockedRma->update([
                'status' => ReturnRequest::STATUS_REFUND_PROCESSED,
            ]);

            $this->logStatusTransition(
                $lockedRma,
                $prevStatus,
                ReturnRequest::STATUS_REFUND_PROCESSED,
                $adminId,
                'admin',
                $adminName,
                "Refund of Rs." . number_format($amount, 2) . " processed ({$mode}, Ref: {$gatewayRefundId})."
            );

            // Post independent ReturnFinancialLedger entries & adjust SellerSettlement
            $this->postReturnFinancialAdjustments($lockedRma, $refund, $adminId);

            $this->notifyStakeholders($lockedRma->fresh(), ReturnRequest::STATUS_REFUND_PROCESSED);

            return $refund->fresh();
        });
    }

    /**
     * Dispatch or mark replacement delivered.
     */
    public function updateReplacement(ReturnRequest $rma, int $adminId, string $actorName, array $payload): ReturnReplacement
    {
        return DB::transaction(function () use ($rma, $adminId, $actorName, $payload) {
            $status = in_array(($payload['status'] ?? 'dispatched'), ['pending', 'dispatched', 'delivered', 'cancelled'], true)
                ? $payload['status']
                : 'dispatched';

            $replacement = ReturnReplacement::updateOrCreate(
                ['return_request_id' => $rma->id],
                [
                    'order_id'         => $rma->order_id,
                    'seller_user_id'   => $rma->seller_user_id,
                    'customer_id'      => $rma->customer_id,
                    'replacement_ref'  => ReturnReplacement::where('return_request_id', $rma->id)->value('replacement_ref') ?? ('RPL-' . date('Y') . '-' . strtoupper(Str::random(7))),
                    'transporter_name' => $payload['transporter_name'] ?? null,
                    'lr_awb_number'    => $payload['lr_awb_number'] ?? null,
                    'status'           => $status,
                    'dispatched_at'    => $status === 'dispatched' ? now() : null,
                    'delivered_at'     => $status === 'delivered' ? now() : null,
                    'notes'            => $payload['notes'] ?? null,
                ]
            );

            $prevStatus = $rma->status;
            $newRmaStatus = $status === 'delivered'
                ? ReturnRequest::STATUS_REPLACED
                : ReturnRequest::STATUS_REPLACEMENT_PENDING;

            $rma->update(['status' => $newRmaStatus]);
            $this->logStatusTransition($rma, $prevStatus, $newRmaStatus, $adminId, 'admin', $actorName, "Replacement status updated to {$status} (Ref: {$replacement->replacement_ref}).");

            $settlement = SellerSettlement::where('order_id', $rma->order_id)->first();
            if ($settlement) {
                $this->payoutService->refreshReturnImpact($settlement);
            }

            $this->notifyStakeholders($rma->fresh(), $newRmaStatus);

            return $replacement->fresh();
        });
    }

    /**
     * Record buyer refund, commission reversal, GST credit note reference, and seller settlement adjustment
     * in return_financial_ledger (never overwriting original invoices or order records).
     */
    protected function postReturnFinancialAdjustments(ReturnRequest $rma, ReturnRefund $refund, int $adminId): void
    {
        $settlement = SellerSettlement::where('order_id', $rma->order_id)->first();
        $refundAmount = (float) $refund->refund_amount;

        // Calculate proportional GST & commission reversal
        $ratio = ($rma->order && (float) $rma->order->grandtotal > 0)
            ? min(1.0, $refundAmount / (float) $rma->order->grandtotal)
            : 1.0;

        $commissionSnap = OrderCommissionSnapshot::where('order_id', $rma->order_id)->first();
        $baseCommission = $commissionSnap ? (float) $commissionSnap->commission_amount : (float) ($settlement?->commission_amount ?? 0);
        $commissionReversal = round($baseCommission * $ratio, 2);
        $sellerNetDebit = max(0, round($refundAmount - $commissionReversal, 2));
        $gstCreditAmount = round((float) $rma->total_tax_amount, 2);
        $creditNoteNo = 'AF-CN-' . date('Y') . '-' . str_pad((string) $rma->id, 5, '0', STR_PAD_LEFT);

        // 1. Buyer Refund Entry
        ReturnFinancialLedger::create([
            'return_request_id'  => $rma->id,
            'order_id'           => $rma->order_id,
            'seller_user_id'     => $rma->seller_user_id,
            'settlement_id'      => $settlement?->id,
            'entry_ref'          => 'RLED-BUY-' . strtoupper(Str::random(8)),
            'entry_type'         => ReturnFinancialLedger::TYPE_BUYER_REFUND,
            'direction'          => 'debit',
            'amount'             => $refundAmount,
            'gst_amount'         => $gstCreditAmount,
            'credit_note_no'     => $creditNoteNo,
            'notes'              => "Buyer refund ({$refund->refund_mode}, Ref: {$refund->refund_ref}) for RMA {$rma->rma_number}.",
            'created_by_user_id' => $adminId,
        ]);

        // 2. GST Credit Note Reference (keeps original goods invoice untouched)
        if ($gstCreditAmount > 0) {
            ReturnFinancialLedger::create([
                'return_request_id'  => $rma->id,
                'order_id'           => $rma->order_id,
                'seller_user_id'     => $rma->seller_user_id,
                'settlement_id'      => $settlement?->id,
                'entry_ref'          => 'RLED-GST-' . strtoupper(Str::random(8)),
                'entry_type'         => ReturnFinancialLedger::TYPE_GST_CREDIT_NOTE,
                'direction'          => 'credit',
                'amount'             => $gstCreditAmount,
                'gst_amount'         => $gstCreditAmount,
                'credit_note_no'     => $creditNoteNo,
                'notes'              => "GST Credit Note {$creditNoteNo} issued for RMA {$rma->rma_number}. Original order invoice preserved.",
                'created_by_user_id' => $adminId,
            ]);
        }

        // 3. Commission Reversal
        if ($commissionReversal > 0) {
            ReturnFinancialLedger::create([
                'return_request_id'  => $rma->id,
                'order_id'           => $rma->order_id,
                'seller_user_id'     => $rma->seller_user_id,
                'settlement_id'      => $settlement?->id,
                'entry_ref'          => 'RLED-COM-' . strtoupper(Str::random(8)),
                'entry_type'         => ReturnFinancialLedger::TYPE_COMMISSION_REVERSAL,
                'direction'          => 'credit',
                'amount'             => $commissionReversal,
                'credit_note_no'     => $creditNoteNo,
                'notes'              => "Proportional platform commission reversal for RMA {$rma->rma_number}.",
                'created_by_user_id' => $adminId,
            ]);
        }

        // 4. Seller Debit Adjustment (applies to unsettled payout OR creates recoverable receivable if already settled)
        if (in_array($rma->responsibility_type, ['seller', 'logistics'], true) && $sellerNetDebit > 0) {
            $alreadySettled = $settlement && $settlement->isCompleted();
            ReturnFinancialLedger::create([
                'return_request_id'  => $rma->id,
                'order_id'           => $rma->order_id,
                'seller_user_id'     => $rma->seller_user_id,
                'settlement_id'      => $settlement?->id,
                'entry_ref'          => 'RLED-SEL-' . strtoupper(Str::random(8)),
                'entry_type'         => ReturnFinancialLedger::TYPE_SELLER_DEBIT_ADJUSTMENT,
                'direction'          => 'debit',
                'amount'             => $sellerNetDebit,
                'gst_amount'         => $gstCreditAmount,
                'credit_note_no'     => $creditNoteNo,
                'notes'              => $alreadySettled
                    ? "Seller payout already settled; Rs." . number_format($sellerNetDebit, 2) . " recorded as recoverable debit balance against future settlements."
                    : "Deducted Rs." . number_format($sellerNetDebit, 2) . " from pending 21-day seller settlement.",
                'created_by_user_id' => $adminId,
            ]);
        }

        if ($settlement) {
            $this->payoutService->refreshReturnImpact($settlement);
        }
    }

    /**
     * Admin KPI metrics for Return CRM dashboard.
     */
    public function getAdminMetrics(): array
    {
        return [
            'total_requests'       => ReturnRequest::count(),
            'pending_verification' => ReturnRequest::whereIn('status', [ReturnRequest::STATUS_REQUESTED, ReturnRequest::STATUS_UNDER_REVIEW])->count(),
            'awaiting_seller'      => ReturnRequest::where('status', ReturnRequest::STATUS_SELLER_RESPONSE_PENDING)->count(),
            'seller_disputed'      => ReturnRequest::where('status', ReturnRequest::STATUS_SELLER_DISPUTED)->count(),
            'approved_in_transit'  => ReturnRequest::whereIn('status', [ReturnRequest::STATUS_APPROVED, ReturnRequest::STATUS_RETURN_INITIATED, ReturnRequest::STATUS_IN_TRANSIT, ReturnRequest::STATUS_RECEIVED, ReturnRequest::STATUS_INSPECTION_PENDING])->count(),
            'refunds_pending'      => ReturnRequest::where('status', ReturnRequest::STATUS_REFUND_PENDING)->count(),
            'completed_count'      => ReturnRequest::whereIn('status', [ReturnRequest::STATUS_REFUND_PROCESSED, ReturnRequest::STATUS_REPLACED, ReturnRequest::STATUS_CLOSED])->count(),
            'rejected_count'       => ReturnRequest::where('status', ReturnRequest::STATUS_REJECTED)->count(),
            'total_return_value'   => (float) ReturnRequest::where('status', '!=', ReturnRequest::STATUS_REJECTED)->sum('total_return_amount'),
        ];
    }

    protected function makeItemKey(int $orderDetailId, ?int $attrId, string $packSize, string $color): string
    {
        $normalizedPack = strtolower(trim($packSize));
        $normalizedColor = strtolower(trim($color));
        return "{$orderDetailId}|" . ($attrId ?? 0) . "|{$normalizedPack}|{$normalizedColor}";
    }

    protected function matchEligibleItem(array $eligibleItems, array $reqLine): ?array
    {
        if (!empty($reqLine['item_key'])) {
            foreach ($eligibleItems as $item) {
                if ($item['item_key'] === $reqLine['item_key']) {
                    return $item;
                }
            }
        }

        $odId = isset($reqLine['order_detail_id']) ? (int) $reqLine['order_detail_id'] : null;
        $attrId = isset($reqLine['product_attributes_id']) ? (int) $reqLine['product_attributes_id'] : null;
        $pack = strtolower(trim((string) ($reqLine['pack_size'] ?? $reqLine['boxpacking'] ?? '')));
        $color = strtolower(trim((string) ($reqLine['color'] ?? '')));
        $prodId = isset($reqLine['product_id']) ? (int) $reqLine['product_id'] : null;

        foreach ($eligibleItems as $item) {
            if ($odId && $item['order_detail_id'] !== $odId) {
                continue;
            }
            if ($prodId && $item['product_id'] && $item['product_id'] !== $prodId) {
                continue;
            }
            if ($attrId && $item['product_attributes_id'] && $item['product_attributes_id'] !== $attrId) {
                continue;
            }
            if ($pack !== '' && strtolower($item['pack_size']) !== $pack) {
                continue;
            }
            if ($color !== '' && strtolower($item['color']) !== $color) {
                continue;
            }
            return $item;
        }

        return null;
    }

    protected function generateUniqueRmaNumber(): string
    {
        $year = date('Y');
        $seq = (ReturnRequest::max('id') ?? 0) + 1;
        do {
            $candidate = 'AF-RMA-' . $year . '-' . str_pad((string) $seq, 6, '0', STR_PAD_LEFT);
            $exists = ReturnRequest::where('rma_number', $candidate)->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }

    protected function storeEvidenceFile(
        ReturnRequest $rma,
        UploadedFile $file,
        int $uploaderId,
        string $role,
        ?string $caption = null
    ): ReturnEvidence {
        $mime = (string) $file->getMimeType();
        $mediaType = str_starts_with($mime, 'video/') ? 'video' : (str_contains($mime, 'pdf') ? 'document' : 'image');
        $dir = "returns/{$rma->rma_number}/{$role}";
        $filename = Str::random(12) . '_' . preg_replace('/[^A-Za-z0-9.\-_]/', '_', $file->getClientOriginalName());
        $path = $file->storeAs($dir, $filename, 'public');

        return ReturnEvidence::create([
            'return_request_id' => $rma->id,
            'uploader_id'       => $uploaderId,
            'uploader_role'     => $role,
            'media_type'        => $mediaType,
            'file_path'         => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type'         => $mime,
            'file_size'         => (int) $file->getSize(),
            'caption'           => $caption,
        ]);
    }

    protected function logStatusTransition(
        ReturnRequest $rma,
        ?string $fromStatus,
        string $toStatus,
        ?int $userId,
        string $actorRole,
        string $actorName,
        ?string $remarks = null,
        array $metadata = []
    ): ReturnStatusHistory {
        return ReturnStatusHistory::create([
            'return_request_id' => $rma->id,
            'user_id'           => $userId,
            'actor_role'        => $actorRole,
            'actor_name'        => $actorName,
            'from_status'       => $fromStatus,
            'to_status'         => $toStatus,
            'remarks'           => $remarks,
            'metadata'          => $metadata,
            'created_at'        => now(),
        ]);
    }

    protected function notifyStakeholders(ReturnRequest $rma, string $status): void
    {
        try {
            $statusLabel = ReturnRequest::statusLabel($status);
            $orderNo = $rma->orderno;
            $rmaNo = $rma->rma_number;

            // 1. Buyer Notification
            Helper::addnotificationindb(
                (int) $rma->customer_id,
                'customer',
                "Return Update ({$rmaNo}): {$statusLabel}",
                "Your return request {$rmaNo} for Order #{$orderNo} is now {$statusLabel}."
            );

            // 2. Seller Notification
            Helper::addnotificationindb(
                (int) $rma->seller_user_id,
                'seller',
                "Return Request {$rmaNo}: {$statusLabel}",
                "Order #{$orderNo} return ({$rma->total_return_qty} unit(s), {$rma->reason_label}) is {$statusLabel}."
            );

            // 3. WhatsApp alert on major lifecycle transitions
            if (in_array($status, [
                ReturnRequest::STATUS_REQUESTED,
                ReturnRequest::STATUS_APPROVED,
                ReturnRequest::STATUS_REJECTED,
                ReturnRequest::STATUS_RETURN_INITIATED,
                ReturnRequest::STATUS_REFUND_PROCESSED,
                ReturnRequest::STATUS_REPLACED,
            ], true)) {
                $customer = Customer::find($rma->customer_id);
                if ($customer?->mobile) {
                    static::sendtobuyerthatorderstatuschangedororderplaced(
                        (string) $customer->mobile,
                        "Return {$statusLabel}",
                        (string) $rmaNo,
                        "Order #{$orderNo}: {$rma->reason_label}"
                    );
                }

                $company = Company::where('user_id', $rma->seller_user_id)->first();
                if ($company?->mobile && in_array($status, [ReturnRequest::STATUS_REQUESTED, ReturnRequest::STATUS_APPROVED, ReturnRequest::STATUS_REFUND_PROCESSED], true)) {
                    static::sendtobuyerthatorderstatuschangedororderplaced(
                        (string) $company->mobile,
                        "Return {$statusLabel}",
                        (string) $rmaNo,
                        "Order #{$orderNo}: {$rma->total_return_qty} unit(s)"
                    );
                }
            }
        } catch (\Throwable $e) {
            // Non-blocking notification failure guard
        }
    }
}
