<?php

namespace App\Services;

use App\Models\BankDetails;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\SellerFulfilment;
use App\Models\SellerSettlement;
use App\Models\User;
use App\Traits\WhatsappTraits;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CommissionSettlementInvoiceService
{
    use WhatsappTraits;

    /**
     * Resolve Seller's uploaded invoice number across track, fulfilment, and settlement.
     */
    public function resolveSellerInvoiceNo(?Order $order, ?SellerSettlement $settlement = null, ?object $track = null, ?SellerFulfilment $fulfilment = null): ?string
    {
        $candidates = [
            $settlement?->seller_invoice_no ?? null,
            $track?->invoiceno ?? null,
            $fulfilment?->seller_invoice_no ?? null,
        ];

        foreach ($candidates as $cand) {
            $clean = trim((string) $cand);
            if ($clean !== '' && strtoupper($clean) !== 'NA') {
                return $clean;
            }
        }

        if ($order) {
            $goodsInv = Invoice::where('order_id', $order->id)
                ->where('invoice_type', Invoice::TYPE_GOODS_TAX_INVOICE)
                ->value('invoice_no');
            if (!empty($goodsInv)) {
                return (string) $goodsInv;
            }
        }

        return null;
    }

    /**
     * Build unified template payload for:
     *   - Section B: Apni Factory Commission Tax Invoice
     *   - Section C: Seller Settlement Statement
     */
    public function buildStatementDataFromSettlement(SellerSettlement $settlement): array
    {
        $order = $settlement->order ?? ($settlement->order_id ? Order::find($settlement->order_id) : null);
        $company = $settlement->company ?? ($settlement->seller_user_id ? Company::where('user_id', $settlement->seller_user_id)->first() : null);
        $sellerUser = $settlement->seller ?? ($settlement->seller_user_id ? User::find($settlement->seller_user_id) : null);
        $customer = $order?->customer ?? ($order?->customer_id ? Customer::find($order->customer_id) : null);

        $track = $order ? DB::table('order_tracks')
            ->where(function ($q) use ($order) {
                $q->where('order_id', $order->id)->orWhere('orderno', $order->orderno);
            })->first() : null;

        $fulfilment = $order && Schema::hasTable('seller_fulfilments')
            ? SellerFulfilment::where('order_id', $order->id)->first()
            : null;

        $latestTxn = $order ? DB::table('transections')
            ->where('order_no', $order->orderno)
            ->orderByDesc('id')
            ->first() : null;

        $commissionInvoice = $order ? Invoice::where('order_id', $order->id)
            ->where('invoice_type', Invoice::TYPE_PLATFORM_COMMISSION_INVOICE)
            ->first() : null;

        $walletRecord = !empty($settlement->wallet_id)
            ? DB::table('wallet')->find($settlement->wallet_id)
            : ($order ? DB::table('wallet')->where('orderno', $order->orderno)->where('credit', '>', 0)->first() : null);

        $orderNo = $order?->orderno ?: ('ORD-' . $settlement->order_id);
        $sellerInvoiceNo = $this->resolveSellerInvoiceNo($order, $settlement, $track, $fulfilment) ?: ('INV-' . $orderNo);

        $sellerName = $company?->name ?: ($sellerUser?->name ?: ('Seller #' . $settlement->seller_user_id));
        $sellerEmail = $company?->email ?: ($sellerUser?->email ?: 'N/A');
        $sellerAddress = $company?->address
            ?: (implode(', ', array_filter([$company?->city, $company?->state, $company?->pincode])) ?: 'N/A');
        $sellerGstin = $company?->gst ?: 'N/A';
        $sellerState = trim((string) ($company?->state ?? ''));

        $platformName = config('marketplace_tax.platform_legal_name', 'Apni Factory (H Bose E-commerce Pvt. Ltd.)');
        $platformGstin = config('marketplace_tax.platform_gstin', '07AAAAA0000A1Z5');
        $platformState = trim((string) config('marketplace_tax.platform_state', 'Uttar Pradesh'));
        $platformAddress = config('marketplace_tax.platform_address', 'Apni Factory Corporate Office, Noida, India');

        $grossAmount = (float) ($settlement->gross_order_amount ?: ($order?->grandtotal ?? 0));
        $taxableOrderValue = (float) ($order?->netamount > 0 ? $order->netamount : $grossAmount);

        $commissionRate = (float) ($company?->comission ?: 25.0);
        if ($grossAmount > 0 && (float) $settlement->commission_amount > 0) {
            $derivedBase = $taxableOrderValue > 0 ? $taxableOrderValue : $grossAmount;
            $commissionRate = round(((float) $settlement->commission_amount / $derivedBase) * 100, 2);
        }

        $commissionSubtotal = round((float) $settlement->commission_amount, 2);
        $commGstRate = (float) config('marketplace_tax.commission_gst_rate', 18.0);
        $commGstTotal = (float) ($settlement->commission_gst_amount > 0
            ? $settlement->commission_gst_amount
            : round($commissionSubtotal * ($commGstRate / 100), 2));

        $isInterstate = $sellerState !== '' && $platformState !== '' && strcasecmp($sellerState, $platformState) !== 0;
        if ($commissionInvoice) {
            $cgst = (float) $commissionInvoice->cgst_amount;
            $sgst = (float) $commissionInvoice->sgst_amount;
            $igst = (float) $commissionInvoice->igst_amount;
            if ($cgst == 0.0 && $sgst == 0.0 && $igst == 0.0 && $commGstTotal > 0) {
                $cgst = round($commGstTotal / 2, 2);
                $sgst = round($commGstTotal / 2, 2);
            }
        } elseif ($isInterstate) {
            $cgst = 0.00;
            $sgst = 0.00;
            $igst = round($commGstTotal, 2);
        } else {
            $cgst = round($commGstTotal / 2, 2);
            $sgst = round($commGstTotal / 2, 2);
            $igst = 0.00;
        }

        $commissionInvoiceTotal = round($commissionSubtotal + $cgst + $sgst + $igst, 2);

        $tcsRate = (float) config('marketplace_tax.tcs_rate', 0.5);
        $tcsAmount = (float) ($settlement->tcs_amount ?? 0);
        if ($tcsAmount <= 0 && $taxableOrderValue > 0) {
            $tcsAmount = round($taxableOrderValue * ($tcsRate / 100), 2);
        }

        $returnDeduction = round((float) ($settlement->approved_return_deduction ?? 0), 2);
        $rawComputedNet = max(0.0, round($grossAmount - $commissionSubtotal - ($cgst + $sgst + $igst) - $tcsAmount - $returnDeduction, 2));
        $netPayable = $settlement->tcs_amount > 0
            ? $rawComputedNet
            : max(0.0, round($settlement->effectivePayable() - $tcsAmount, 2));

        $invoiceNo = $settlement->commission_invoice_no
            ?: ($commissionInvoice?->invoice_no ?: ('AF/COM/' . date('Y') . '/' . str_pad((string) $settlement->id, 5, '0', STR_PAD_LEFT)));

        $invoiceDate = ($commissionInvoice?->issued_at ?? $settlement->processed_at ?? $settlement->created_at ?? now())
            ->format('d-M-Y');
        $buyerPaymentDate = $order?->paid_at
            ? Carbon::parse($order->paid_at)->format('d-M-Y')
            : ($order?->created_at ? Carbon::parse($order->created_at)->format('d-M-Y') : 'N/A');
        $settlementDate = $settlement->processed_at
            ? Carbon::parse($settlement->processed_at)->format('d-M-Y')
            : ($settlement->isCompleted() ? now()->format('d-M-Y') : 'Pending Disbursement');

        $bankSnap = $settlement->bank_snapshot_json;
        if (empty($bankSnap) && $settlement->seller_user_id) {
            $bank = BankDetails::where('user_id', $settlement->seller_user_id)->latest('id')->first();
            if ($bank) {
                $acct = (string) ($bank->accountno ?? '');
                $bankSnap = [
                    'bankname'     => $bank->bankname ?: 'Registered Bank',
                    'account_mask' => strlen($acct) >= 4 ? ('XXXX' . substr($acct, -4)) : $acct,
                    'ifsc'         => $bank->ifsc ?: '',
                ];
            }
        }

        return [
            'invoice_no'            => $invoiceNo,
            'invoice_date'          => $invoiceDate,
            'seller_id'             => $sellerEmail,
            'order_id'              => $orderNo,
            'linked_invoice'        => $sellerInvoiceNo,
            'apni_order_invoice_no' => 'INV-' . $orderNo,
            'settlement_ref'        => $settlement->settlement_ref,

            'platform_name'         => $platformName,
            'platform_gstin'        => $platformGstin,
            'platform_address'      => $platformAddress,
            'platform_state'        => $platformState,

            'seller_name'           => $sellerName,
            'seller_address'        => $sellerAddress,
            'seller_gstin'          => $sellerGstin,
            'buyer_name'            => $customer?->name ?: ($order?->customer_name ?? 'Valued Buyer'),
            'buyer_payment_date'    => $buyerPaymentDate,
            'settlement_date'       => $settlementDate,
            'payment_ref'           => $latestTxn?->txnid ?: ($latestTxn?->gateway_payment_id ?? 'N/A'),
            'bank_utr'              => $settlement->payout_reference ?: ($settlement->isCompleted() ? 'Confirmed' : 'Pending'),
            'payout_mode'           => $settlement->payout_mode ?: 'NEFT',
            'bank_summary'          => !empty($bankSnap)
                ? trim(($bankSnap['bankname'] ?? '') . ' ' . ($bankSnap['account_mask'] ?? ''))
                : 'Seller Registered Bank Account',
            'is_completed'          => $settlement->isCompleted(),

            // Section B: Commission Invoice
            'subtotal'              => $commissionSubtotal,
            'commission_rate'       => $commissionRate,
            'is_interstate'         => $isInterstate,
            'cgst'                  => $cgst,
            'sgst'                  => $sgst,
            'igst'                  => $igst,
            'total_value'           => $commissionInvoiceTotal,
            'amount_in_words'       => $this->spellRupees($commissionInvoiceTotal),
            'items'                 => [
                'text'      => 'Marketplace Commission on Accepted Order Value',
                'smalltext' => '( Order Value ₹' . number_format($grossAmount, 2) . ' • Commission ₹' . number_format($commissionSubtotal, 2) . ' )',
            ],

            // Section C: Seller Settlement Statement
            'gross_order_amount'    => round($grossAmount, 2),
            'taxable_order_value'   => round($taxableOrderValue, 2),
            'commission_gst_total'  => round($cgst + $sgst + $igst, 2),
            'commission_gst_rate'   => $commGstRate,
            'tcs_rate'              => $tcsRate,
            'tcs_amount'            => round($tcsAmount, 2),
            'return_deduction'      => $returnDeduction,
            'net_payable'           => $netPayable,
            'net_payable_words'     => $this->spellRupees($netPayable),
            'wallet_id'             => $walletRecord?->id ?? null,
        ];
    }

    /**
     * Build template payload from a legacy wallet row (backwards compatibility for /invoice/{id}/pdf).
     */
    public function buildStatementDataFromWallet(object $wallet): array
    {
        if (!empty($wallet->order_id) || !empty($wallet->orderno)) {
            $settlement = SellerSettlement::where(function ($q) use ($wallet) {
                if (!empty($wallet->order_id)) {
                    $q->where('order_id', $wallet->order_id);
                }
            })->first();
            if ($settlement) {
                return $this->buildStatementDataFromSettlement($settlement);
            }
        }

        $user = !empty($wallet->user_id) ? DB::table('users')->find($wallet->user_id) : null;
        $company = !empty($wallet->user_id) ? Company::where('user_id', $wallet->user_id)->first() : null;
        $order = !empty($wallet->orderno) ? DB::table('orders')->where('orderno', $wallet->orderno)->first() : null;
        $customer = $order?->customer_id ? Customer::find($order->customer_id) : null;
        $track = !empty($wallet->orderno) ? DB::table('order_tracks')->where('orderno', $wallet->orderno)->first() : null;

        $sellerName = $company?->name ?: ($user?->name ?: 'Vendor / Seller');
        $sellerEmail = $company?->email ?: ($user?->email ?: 'N/A');
        $sellerAddress = $company?->address ?: (implode(', ', array_filter([$company?->city, $company?->state, $company?->pincode])) ?: 'N/A');
        $sellerGstin = $company?->gst ?: 'N/A';

        $commissionRate = (float) ($company?->comission ?: 25.0);
        $grossAmount = ($order && (float) $order->grandtotal > 0)
            ? (float) $order->grandtotal
            : (float) ($wallet->value ?: ($wallet->credit ?: $wallet->balance));
        $taxableOrderValue = ($order && (float) ($order->netamount ?? 0) > 0) ? (float) $order->netamount : $grossAmount;

        $subtotal = (!empty($wallet->commission) && (float) $wallet->commission > 0)
            ? (float) $wallet->commission
            : round(($grossAmount * $commissionRate) / 100, 2);

        $cgst = round($subtotal * 0.09, 2);
        $sgst = round($subtotal * 0.09, 2);
        $igst = 0.00;
        $commGstTotal = round($cgst + $sgst, 2);
        $totalValue = round($subtotal + $commGstTotal, 2);

        $tcsRate = (float) config('marketplace_tax.tcs_rate', 0.5);
        $tcsAmount = round($taxableOrderValue * ($tcsRate / 100), 2);
        $netPayable = max(0.0, round($grossAmount - $subtotal - $commGstTotal - $tcsAmount, 2));

        $orderNo = $wallet->orderno ?: ('ORD-' . $wallet->id);
        $linkedInv = ($track?->invoiceno && strtoupper((string) $track->invoiceno) !== 'NA')
            ? $track->invoiceno
            : ('INV-' . $orderNo);

        return [
            'invoice_no'            => 'AF/COM/' . date('Y') . '/' . str_pad((string) $wallet->id, 5, '0', STR_PAD_LEFT),
            'invoice_date'          => $wallet->created_at ? Carbon::parse($wallet->created_at)->format('d-M-Y') : now()->format('d-M-Y'),
            'seller_id'             => $sellerEmail,
            'order_id'              => $orderNo,
            'linked_invoice'        => $linkedInv,
            'apni_order_invoice_no' => 'INV-' . $orderNo,
            'settlement_ref'        => 'SETTLE-' . $orderNo,

            'platform_name'         => config('marketplace_tax.platform_legal_name', 'Apni Factory (H Bose E-commerce Pvt. Ltd.)'),
            'platform_gstin'        => config('marketplace_tax.platform_gstin', '07AAAAA0000A1Z5'),
            'platform_address'      => config('marketplace_tax.platform_address', 'Apni Factory Corporate Office, Noida, India'),
            'platform_state'        => config('marketplace_tax.platform_state', 'Uttar Pradesh'),

            'seller_name'           => $sellerName,
            'seller_address'        => $sellerAddress,
            'seller_gstin'          => $sellerGstin,
            'buyer_name'            => $customer?->name ?: 'Customer',
            'buyer_payment_date'    => $order?->created_at ? Carbon::parse($order->created_at)->format('d-M-Y') : 'N/A',
            'settlement_date'       => $wallet->created_at ? Carbon::parse($wallet->created_at)->format('d-M-Y') : now()->format('d-M-Y'),
            'payment_ref'           => 'PAYU',
            'bank_utr'              => 'Processed',
            'payout_mode'           => 'Bank Transfer',
            'bank_summary'          => 'Seller Registered Bank Account',
            'is_completed'          => true,

            'subtotal'              => $subtotal,
            'commission_rate'       => $commissionRate,
            'is_interstate'         => false,
            'cgst'                  => $cgst,
            'sgst'                  => $sgst,
            'igst'                  => $igst,
            'total_value'           => $totalValue,
            'amount_in_words'       => $this->spellRupees($totalValue),
            'items'                 => [
                'text'      => 'Marketplace Commission on Accepted Sale Value',
                'smalltext' => '( ₹' . number_format($grossAmount, 2) . ' • Commission Rate ' . $commissionRate . '% )',
            ],

            'gross_order_amount'    => round($grossAmount, 2),
            'taxable_order_value'   => round($taxableOrderValue, 2),
            'commission_gst_total'  => $commGstTotal,
            'commission_gst_rate'   => 18.0,
            'tcs_rate'              => $tcsRate,
            'tcs_amount'            => $tcsAmount,
            'return_deduction'      => 0.00,
            'net_payable'           => $netPayable,
            'net_payable_words'     => $this->spellRupees($netPayable),
            'wallet_id'             => $wallet->id,
        ];
    }

    /**
     * Render combined Commission Tax Invoice + Seller Settlement Statement PDF bytes.
     */
    public function renderPdfBytes(array $data): string
    {
        $mpdfPath = public_path() . '/mpdf/vendor/autoload.php';
        if (file_exists($mpdfPath)) {
            require_once $mpdfPath;
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode'          => 'utf-8',
            'format'        => 'A4',
            'margin_left'   => 12,
            'margin_right'  => 12,
            'margin_top'    => 12,
            'margin_bottom' => 12,
        ]);

        $html = view('creditcmsn_invoice', $data)->render();
        $mpdf->WriteHTML($html);

        return $mpdf->Output("commission-settlement-{$data['order_id']}.pdf", 'S');
    }

    /**
     * Admin-only action: Issue/link Commission Tax Invoice + Settlement Statement for a settlement
     * and optionally send the PDF directly to the seller (triggered when sending payout money).
     */
    public function issueAndSendForSettlement(SellerSettlement $settlement, ?int $adminId = null, bool $sendToSeller = true): array
    {
        $data = $this->buildStatementDataFromSettlement($settlement);
        $order = $settlement->order ?? ($settlement->order_id ? Order::find($settlement->order_id) : null);

        $commissionInvoice = null;
        if ($order && Schema::hasTable('invoices')) {
            $commissionInvoice = Invoice::where('order_id', $order->id)
                ->where('invoice_type', Invoice::TYPE_PLATFORM_COMMISSION_INVOICE)
                ->first();

            if (!$commissionInvoice) {
                $prefix = config('marketplace_tax.commission_invoice_prefix', 'AF/COM/');
                $invNo = $data['invoice_no'] ?: ($prefix . date('Y') . '/' . str_pad((string) $settlement->id, 5, '0', STR_PAD_LEFT));
                $commissionInvoice = Invoice::create([
                    'invoice_no'               => $invNo,
                    'linked_seller_invoice_no' => $data['linked_invoice'],
                    'invoice_type'             => Invoice::TYPE_PLATFORM_COMMISSION_INVOICE,
                    'parent_order_id'          => $order->parent_order_id ?: $order->id,
                    'order_id'                 => $order->id,
                    'settlement_id'            => $settlement->id,
                    'seller_user_id'           => $settlement->seller_user_id,
                    'customer_id'              => $order->customer_id,
                    'company_id'               => $settlement->company_id,
                    'issuer_type'              => Invoice::ISSUER_PLATFORM,
                    'issuer_name'              => $data['platform_name'],
                    'issuer_gstin'             => $data['platform_gstin'],
                    'issuer_address'           => $data['platform_address'],
                    'issuer_state'             => $data['platform_state'],
                    'recipient_name'           => $data['seller_name'],
                    'recipient_gstin'          => $data['seller_gstin'],
                    'recipient_address'        => $data['seller_address'],
                    'recipient_state'          => $settlement->company?->state ?? 'Delhi',
                    'place_of_supply'          => $settlement->company?->state ?? 'Delhi',
                    'taxable_amount'           => $data['subtotal'],
                    'cgst_amount'              => $data['cgst'],
                    'sgst_amount'              => $data['sgst'],
                    'igst_amount'              => $data['igst'],
                    'total_tax_amount'         => $data['commission_gst_total'],
                    'round_off'                => 0.00,
                    'total_amount'             => $data['total_value'],
                    'status'                   => Invoice::STATUS_ISSUED,
                    'issued_at'                => now(),
                ]);

                if (Schema::hasTable('invoice_items')) {
                    InvoiceItem::create([
                        'invoice_id'      => $commissionInvoice->id,
                        'product_name'    => 'Marketplace Facilitation & Commission Services',
                        'sku'             => 'PLATFORM-COMM',
                        'hsn_code'        => '998311',
                        'quantity'        => 1,
                        'unit'            => 'service',
                        'unit_price'      => $data['subtotal'],
                        'discount_amount' => 0.00,
                        'taxable_value'   => $data['subtotal'],
                        'tax_rate'        => 18.00,
                        'cgst_amount'     => $data['cgst'],
                        'sgst_amount'     => $data['sgst'],
                        'igst_amount'     => $data['igst'],
                        'total_amount'    => $data['total_value'],
                    ]);
                }
            } else {
                $updates = [];
                if (Schema::hasColumn('invoices', 'linked_seller_invoice_no')) {
                    $updates['linked_seller_invoice_no'] = $data['linked_invoice'];
                }
                if (Schema::hasColumn('invoices', 'settlement_id')) {
                    $updates['settlement_id'] = $settlement->id;
                }
                if (!empty($updates)) {
                    $commissionInvoice->update($updates);
                }
            }
        }

        // Sync linked legacy wallet ledger entry for completed settlements
        $walletId = $settlement->wallet_id;
        if ($order && Schema::hasTable('wallet')) {
            $existingWallet = DB::table('wallet')->where('orderno', $order->orderno)->where('credit', '>', 0)->first();
            if (!$existingWallet && $settlement->isCompleted()) {
                $prevBal = (float) (DB::table('wallet')->where('user_id', $settlement->seller_user_id)->orderByDesc('id')->value('balance') ?? 0);
                $walletId = DB::table('wallet')->insertGetId([
                    'user_id'       => $settlement->seller_user_id,
                    'order_id'      => $order->id,
                    'orderno'       => $order->orderno,
                    'value'         => $data['gross_order_amount'],
                    'commission'    => $data['subtotal'],
                    'refundtobuyer' => $data['return_deduction'],
                    'debit'         => 0.00,
                    'credit'        => $data['net_payable'],
                    'balance'       => round($prevBal + $data['net_payable'], 2),
                    'addby'         => $adminId ? ('admin_' . $adminId) : 'admin',
                    'msg'           => "Settlement {$settlement->settlement_ref} | Comm. Inv: {$data['invoice_no']} | UTR: {$data['bank_utr']}",
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);
            } elseif ($existingWallet) {
                $walletId = $existingWallet->id;
            }
        }

        $settlementUpdates = [];
        if (Schema::hasColumn('seller_settlements', 'seller_invoice_no')) {
            $settlementUpdates['seller_invoice_no'] = $data['linked_invoice'];
        }
        if (Schema::hasColumn('seller_settlements', 'tcs_amount')) {
            $settlementUpdates['tcs_amount'] = $data['tcs_amount'];
        }
        if (Schema::hasColumn('seller_settlements', 'commission_invoice_no')) {
            $settlementUpdates['commission_invoice_no'] = $commissionInvoice?->invoice_no ?? $data['invoice_no'];
        }
        if (Schema::hasColumn('seller_settlements', 'commission_invoice_id') && $commissionInvoice) {
            $settlementUpdates['commission_invoice_id'] = $commissionInvoice->id;
        }
        if (Schema::hasColumn('seller_settlements', 'wallet_id') && $walletId) {
            $settlementUpdates['wallet_id'] = $walletId;
        }
        if ($sendToSeller && Schema::hasColumn('seller_settlements', 'commission_invoice_sent_at')) {
            $settlementUpdates['commission_invoice_sent_at'] = now();
        }
        if (!empty($settlementUpdates)) {
            $settlement->update($settlementUpdates);
        }

        $freshData = $this->buildStatementDataFromSettlement($settlement->fresh());

        if ($sendToSeller) {
            $this->dispatchCommissionAndSettlementToSeller($settlement->fresh(), $freshData);
        }

        return [
            'settlement'         => $settlement->fresh(),
            'commission_invoice' => $commissionInvoice,
            'data'               => $freshData,
        ];
    }

    protected function dispatchCommissionAndSettlementToSeller(SellerSettlement $settlement, array $data): void
    {
        $pdfBytes = '';
        try {
            $pdfBytes = $this->renderPdfBytes($data);
        } catch (\Throwable $e) {
            $pdfBytes = '';
        }

        $sellerEmail = filter_var($data['seller_id'] ?? '', FILTER_VALIDATE_EMAIL)
            ? $data['seller_id']
            : User::where('id', $settlement->seller_user_id)->value('email');

        if ($sellerEmail && filter_var($sellerEmail, FILTER_VALIDATE_EMAIL)) {
            try {
                $subject = "Commission Tax Invoice & Settlement Statement - Order #{$data['order_id']}";
                $html = "<h3>Apni Factory Commission Tax Invoice &amp; Settlement Statement</h3>"
                    . "<p>Dear <strong>" . e($data['seller_name']) . "</strong>,</p>"
                    . "<p>Your settlement for Order <strong>#" . e($data['order_id']) . "</strong> (Linked Seller Invoice: <strong>" . e($data['linked_invoice']) . "</strong>) has been processed.</p>"
                    . "<ul>"
                    . "<li><strong>Commission Invoice No.:</strong> " . e($data['invoice_no']) . "</li>"
                    . "<li><strong>Order Value Collected:</strong> ₹" . number_format($data['gross_order_amount'], 2) . "</li>"
                    . "<li><strong>Commission + GST (18%):</strong> ₹" . number_format($data['total_value'], 2) . "</li>"
                    . "<li><strong>GST TCS (u/s 52 @ " . number_format($data['tcs_rate'], 2) . "%):</strong> ₹" . number_format($data['tcs_amount'], 2) . "</li>"
                    . "<li><strong>Net Settled Amount:</strong> ₹" . number_format($data['net_payable'], 2) . "</li>"
                    . "<li><strong>Bank UTR / Ref:</strong> " . e($data['bank_utr']) . " (" . e($data['settlement_date']) . ")</li>"
                    . "</ul>"
                    . "<p>The official Commission Tax Invoice &amp; Seller Settlement Statement PDF is attached. You can also view it anytime in the Seller Panel under <strong>Invoices &amp; Statements</strong>.</p>";

                $attachments = [];
                if ($pdfBytes !== '') {
                    $attachments[] = [
                        'data' => $pdfBytes,
                        'name' => "Commission-Settlement-{$data['order_id']}.pdf",
                        'mime' => 'application/pdf',
                    ];
                }
                $this->sendemailfromapnifactory($sellerEmail, [$subject, $html], $attachments);
            } catch (\Throwable $e) {
                // Keep payout resilient even if SMTP fails
            }
        }

        try {
            if (Schema::hasTable('notifications')) {
                DB::table('notifications')->insert([
                    'user_id'     => $settlement->seller_user_id,
                    'customer_id' => null,
                    'title'       => "Commission Invoice & Settlement Sent (#{$data['order_id']})",
                    'msg'         => "Admin issued Commission Invoice {$data['invoice_no']} & Settlement Statement (Net ₹" . number_format($data['net_payable'], 2) . ", UTR: {$data['bank_utr']}).",
                    'screen'      => 'seller_invoices',
                    'screenid'    => (string) $settlement->id,
                    'deep_link'   => url('/seller/invoices?tab=commission'),
                    'msgread'     => 0,
                    'type'        => 'seller',
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }
        } catch (\Throwable $e) {
        }
    }

    private function spellRupees(float $amount): string
    {
        $amount = round($amount, 2);
        if (class_exists('\NumberFormatter')) {
            try {
                $formatter = new \NumberFormatter('en_IN', \NumberFormatter::SPELLOUT);
                $formatted = $formatter->format($amount);
                if ($formatted) {
                    return ucwords($formatted) . ' Rupees Only';
                }
            } catch (\Throwable $e) {
            }
        }

        return 'INR ' . number_format($amount, 2);
    }
}
