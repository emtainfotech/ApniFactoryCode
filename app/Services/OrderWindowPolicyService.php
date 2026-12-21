<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Order;
use App\Models\SellerFulfilment;
use App\Models\SellerSettlement;
use App\Traits\WhatsappTraits;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderWindowPolicyService
{
    public const DEFAULT_CANCEL_WINDOW_HOURS = 24;

    public const DEFAULT_RETURN_WINDOW_DAYS = 21;

    /**
     * Common cancellation reasons shown to buyers (with explicit 'other' option).
     */
    public function getCancelReasons(): array
    {
        $configured = config('returns.cancel_reasons', []);
        if (empty($configured)) {
            $configured = [
                'ordered_by_mistake' => ['label' => 'Ordered by mistake / duplicate order', 'requires_other_text' => false],
                'wrong_item_or_size' => ['label' => 'Wrong product, shade, or pack size selected', 'requires_other_text' => false],
                'found_better_price' => ['label' => 'Found a better price / changed mind', 'requires_other_text' => false],
                'dispatch_delay'     => ['label' => 'Need urgent delivery / delayed dispatch', 'requires_other_text' => false],
                'wrong_address_gst'  => ['label' => 'Wrong delivery address or GST details', 'requires_other_text' => false],
                'quantity_or_payment'=> ['label' => 'Need to change quantity or payment method', 'requires_other_text' => false],
                'other'              => ['label' => 'Other reason', 'requires_other_text' => true],
            ];
        }

        $out = [];
        foreach ($configured as $code => $meta) {
            $out[] = [
                'code'                => (string) $code,
                'label'               => (string) ($meta['label'] ?? $code),
                'requires_other_text' => (bool) ($meta['requires_other_text'] ?? ($code === 'other')),
            ];
        }

        return $out;
    }

    /**
     * Compute buyer cancellation eligibility:
     * Cancellation remains open until the Seller BOTH accepts the order/payment
     * AND uploads their Seller GST Invoice (and before dispatch/delivery).
     */
    public function computeCancelWindow(
        Order $order,
        ?Collection $statuses = null,
        ?SellerFulfilment $fulfilment = null,
        ?object $track = null
    ): array {
        $windowHours = max(1, (int) config('returns.cancel_window_hours', self::DEFAULT_CANCEL_WINDOW_HOURS));
        $createdAt = $order->created_at ? Carbon::parse($order->created_at) : now();
        $expiresAt = $createdAt->copy()->addHours($windowHours);

        $statusList = $statuses ?? DB::table('order_status')
            ->where(function ($q) use ($order) {
                $q->where('order_id', $order->id)
                    ->orWhere('order_no', $order->orderno);
            })
            ->orderBy('id', 'asc')
            ->get();

        $latestStatus = '';
        $isCancelled = false;
        $isDelivered = false;
        $isDispatched = false;
        $isSellerAccepted = false;

        foreach ($statusList as $st) {
            $val = strtolower(trim((string) ($st->status ?? '')));
            if ($val === '') {
                continue;
            }
            $latestStatus = $val;
            if (str_contains($val, 'cancel') || str_contains($val, 'reject') || str_contains($val, 'fail')) {
                $isCancelled = true;
            }
            if (str_contains($val, 'deliver') || str_contains($val, 'complet') || str_contains($val, 'acknowledg')) {
                $isDelivered = true;
                $isSellerAccepted = true;
            }
            if (str_contains($val, 'dispatch') || str_contains($val, 'transit') || str_contains($val, 'ship') || str_contains($val, 'out for')) {
                $isDispatched = true;
                $isSellerAccepted = true;
            }
            if (str_contains($val, 'process') || str_contains($val, 'accept') || str_contains($val, 'confirm')) {
                $isSellerAccepted = true;
            }
        }

        $fulfilment = $fulfilment ?? $this->safeLoadFulfilment((int) $order->id);
        if ($fulfilment) {
            $fStatus = strtolower(trim((string) ($fulfilment->fulfilment_status ?? '')));
            if (in_array($fStatus, ['accepted', 'processing_packed', 'dispatched', 'buyer_acknowledged', 'delivered', 'completed'], true)) {
                $isSellerAccepted = true;
            }
            if (!empty($fulfilment->dispatched_at) || in_array($fStatus, ['dispatched', 'in_transit', 'delivered', 'completed'], true)) {
                $isDispatched = true;
                $isSellerAccepted = true;
            }
            if (!empty($fulfilment->buyer_acknowledged_at) || in_array($fStatus, ['delivered', 'completed'], true)) {
                $isDelivered = true;
                $isSellerAccepted = true;
            }
        }

        $track = $track ?? $this->safeLoadTrack((int) $order->id, (string) ($order->orderno ?? ''));
        if ($track && trim((string) ($track->status ?? '')) === '1') {
            $isSellerAccepted = true;
        }

        $invNo = trim((string) ($track?->invoiceno ?? $fulfilment?->seller_invoice_no ?? ''));
        $invFile = trim((string) ($track?->invoice ?? $fulfilment?->seller_invoice_path ?? ''));
        $cleanInvNo = ($invNo !== '' && strtoupper($invNo) !== 'NA') ? $invNo : null;
        $hasSellerInvoice = ($cleanInvNo !== null) || ($invFile !== '' && strtoupper($invFile) !== 'NA');

        // Extended policy: Buyer can cancel until Seller BOTH accepts order/payment AND uploads Seller Invoice.
        $sellerLockedCancellation = $isSellerAccepted && $hasSellerInvoice;
        $eligible = !$isCancelled && !$isDelivered && !$isDispatched && !$sellerLockedCancellation;

        if ($isCancelled) {
            $reason = str_contains($latestStatus, 'reject')
                ? 'This order was rejected by the seller.'
                : 'This order has already been cancelled.';
        } elseif ($isDelivered) {
            $reason = 'Order has already been delivered. Please use Return / Exchange instead.';
        } elseif ($isDispatched) {
            $reason = 'Order has already been dispatched and can no longer be cancelled.';
        } elseif ($sellerLockedCancellation) {
            $invLabel = $cleanInvNo ? " (#{$cleanInvNo})" : '';
            $reason = "Seller has accepted the order and uploaded Invoice{$invLabel}, so cancellation is closed.";
        } elseif ($isSellerAccepted) {
            $reason = 'Seller has accepted the order. Cancellation remains open until the seller uploads their tax invoice.';
        } else {
            $reason = 'You can cancel this order until the seller accepts payment/order and uploads their tax invoice.';
        }

        $secondsRemaining = max(0, (int) now()->diffInSeconds($expiresAt, false));

        return [
            'window_hours'            => $windowHours,
            'policy_mode'             => 'until_seller_accept_and_invoice',
            'eligible'                => $eligible,
            'is_cancelled'            => $isCancelled,
            'is_dispatched'           => $isDispatched,
            'is_delivered'            => $isDelivered,
            'seller_accepted'         => $isSellerAccepted,
            'seller_invoice_uploaded' => $hasSellerInvoice,
            'seller_invoice_no'       => $cleanInvNo,
            'within_window'           => $eligible,
            'expires_at'              => $expiresAt->toIso8601String(),
            'seconds_remaining'       => $eligible ? $secondsRemaining : 0,
            'reason'                  => $reason,
            'common_reasons'          => $this->getCancelReasons(),
        ];
    }

    /**
     * Compute post-delivery Return & Exchange window metadata for an order.
     */
    public function computeReturnExchangeWindow(
        Order $order,
        ?Collection $statuses = null,
        ?SellerFulfilment $fulfilment = null
    ): array {
        $windowDays = max(1, (int) config('returns.return_window_days', self::DEFAULT_RETURN_WINDOW_DAYS));

        $statusList = $statuses ?? DB::table('order_status')
            ->where(function ($q) use ($order) {
                $q->where('order_id', $order->id)
                    ->orWhere('order_no', $order->orderno);
            })
            ->orderBy('id', 'asc')
            ->get();

        $isCancelled = false;
        $deliveredAt = null;
        foreach ($statusList as $st) {
            $val = strtolower(trim((string) ($st->status ?? '')));
            if (str_contains($val, 'cancel') || str_contains($val, 'reject') || str_contains($val, 'fail')) {
                $isCancelled = true;
            }
            if (str_contains($val, 'deliver') || str_contains($val, 'complet')) {
                $deliveredAt = !empty($st->created_at) ? Carbon::parse($st->created_at) : now();
            }
        }

        $fulfilment = $fulfilment ?? $this->safeLoadFulfilment((int) $order->id);
        if ($fulfilment?->buyer_acknowledged_at) {
            $deliveredAt = Carbon::parse($fulfilment->buyer_acknowledged_at);
        }

        $isDelivered = !$isCancelled && $deliveredAt !== null;
        $endsAt = $isDelivered ? $deliveredAt->copy()->addDays($windowDays) : null;
        $withinWindow = $isDelivered && $endsAt !== null && now()->lessThanOrEqualTo($endsAt);
        $daysRemaining = ($withinWindow && $endsAt) ? max(0, (int) now()->startOfDay()->diffInDays($endsAt->copy()->startOfDay(), false)) : 0;
        if ($withinWindow && $daysRemaining === 0 && $endsAt && now()->lessThan($endsAt)) {
            $daysRemaining = 1;
        }

        if ($isCancelled) {
            $label = 'Return & Exchange unavailable for cancelled/rejected orders.';
        } elseif (!$isDelivered) {
            $label = "Return & Exchange ({$windowDays}-day window) activates after successful delivery.";
        } elseif ($withinWindow) {
            $label = "Return & Exchange open until {$endsAt->format('d M Y')} ({$daysRemaining} " . ($daysRemaining === 1 ? 'day' : 'days') . " left).";
        } else {
            $label = "The {$windowDays}-day Return & Exchange window closed on {$endsAt->format('d M Y')}.";
        }

        return [
            'window_days'    => $windowDays,
            'delivered'      => $isDelivered,
            'delivered_at'   => $isDelivered ? $deliveredAt->toIso8601String() : null,
            'ends_at'        => $endsAt?->toIso8601String(),
            'within_window'  => $withinWindow,
            'days_remaining' => $daysRemaining,
            'eligible'       => $withinWindow && !$isCancelled,
            'status_label'   => $label,
        ];
    }

    /**
     * Cancel an order placed within 24 hours and persist reason + optional custom explanation.
     */
    public function cancelBuyerOrder(
        Order $order,
        int $customerId,
        string $reasonCode,
        ?string $otherReason = null
    ): array {
        if ($customerId > 0 && (int) $order->customer_id !== $customerId) {
            throw ValidationException::withMessages([
                'customer' => ['You are not authorized to cancel this order.'],
            ]);
        }

        $cancelWindow = $this->computeCancelWindow($order);
        if (!$cancelWindow['eligible']) {
            throw ValidationException::withMessages([
                'window' => [$cancelWindow['reason']],
            ]);
        }

        $reasons = collect($this->getCancelReasons())->keyBy('code');
        $cleanCode = strtolower(trim($reasonCode));
        $reasonMeta = $reasons->get($cleanCode);

        if (!$reasonMeta) {
            // Allow matching by label if caller passed readable reason string
            $matched = $reasons->first(fn ($r) => strtolower($r['label']) === strtolower(trim($reasonCode)));
            if ($matched) {
                $reasonMeta = $matched;
                $cleanCode = $matched['code'];
            }
        }

        if (!$reasonMeta) {
            throw ValidationException::withMessages([
                'reason_code' => ['Please select a valid cancellation reason.'],
            ]);
        }

        $customText = trim((string) $otherReason);
        if (!empty($reasonMeta['requires_other_text']) && mb_strlen($customText) < 3) {
            throw ValidationException::withMessages([
                'other_reason' => ['Please specify why you want to cancel this order.'],
            ]);
        }

        $formattedReason = $cleanCode === 'other'
            ? 'Other: ' . $customText
            : ($customText !== '' ? "{$reasonMeta['label']} ({$customText})" : $reasonMeta['label']);

        $statusMessage = "Cancelled by Buyer within 24h — Reason: {$formattedReason}";

        DB::table('order_status')->insert([
            'order_id'   => $order->id,
            'order_no'   => $order->orderno,
            'user_id'    => $order->user_id,
            'status'     => 'Cancelled',
            'msg'        => $statusMessage,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            if (DB::getSchemaBuilder()->hasTable('seller_settlements')) {
                SellerSettlement::where('order_id', $order->id)
                    ->where('settlement_status', '!=', SellerSettlement::STATUS_COMPLETED)
                    ->update([
                        'settlement_status' => 'cancelled',
                        'notes'             => $statusMessage,
                    ]);
            }
        } catch (\Throwable $e) {
            // Safe skip on minimal schemas
        }

        try {
            $seller = Company::where('user_id', $order->user_id)->first();
            if ($seller && !empty($seller->mobile) && method_exists(WhatsappTraits::class, 'sendtobuyerthatorderstatuschangedororderplaced')) {
                WhatsappTraits::sendtobuyerthatorderstatuschangedororderplaced(
                    (string) $seller->mobile,
                    'Cancelled',
                    (string) $order->orderno,
                    $statusMessage
                );
            }
        } catch (\Throwable $e) {
            // Non-blocking notification
        }

        return [
            'orderno'       => $order->orderno,
            'status'        => 'Cancelled',
            'reason_code'   => $cleanCode,
            'reason'        => $formattedReason,
            'message'       => $statusMessage,
            'cancel_window' => $this->computeCancelWindow($order),
        ];
    }

    private function safeLoadFulfilment(int $orderId): ?SellerFulfilment
    {
        try {
            if (!DB::getSchemaBuilder()->hasTable('seller_fulfilments')) {
                return null;
            }
            return SellerFulfilment::where('order_id', $orderId)->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function safeLoadTrack(int $orderId, string $orderNo = ''): ?object
    {
        try {
            if (!DB::getSchemaBuilder()->hasTable('order_tracks')) {
                return null;
            }
            return DB::table('order_tracks')
                ->where(function ($q) use ($orderId, $orderNo) {
                    $q->where('order_id', $orderId);
                    if ($orderNo !== '') {
                        $q->orWhere('orderno', $orderNo);
                    }
                })
                ->first();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
