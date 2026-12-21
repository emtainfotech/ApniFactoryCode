<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Apni Factory Commission Tax Invoice &amp; Seller Settlement Statement</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1f2937;
            font-size: 11px;
            margin: 0;
            padding: 0;
        }
        .invoice-card {
            border: 2px solid #e27d24;
            border-radius: 10px;
            padding: 18px 20px;
            background-color: #ffffff;
        }
        .settlement-card {
            border: 2px solid #4f46e5;
            border-radius: 10px;
            padding: 18px 20px;
            background-color: #ffffff;
        }
        .doc-pill {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #ffffff;
            background-color: #065f46;
            margin-bottom: 8px;
        }
        .doc-pill-purple {
            background-color: #4f46e5;
        }
        .header-title-container {
            text-align: center;
            margin-bottom: 16px;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 10px;
        }
        .main-header-title {
            color: #e27d24;
            font-size: 16px;
            font-weight: bold;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .main-header-title-purple {
            color: #4f46e5;
        }
        .sub-header-title {
            color: #6b7280;
            font-size: 10px;
            margin: 3px 0 0 0;
        }
        .w-100 { width: 100%; border-collapse: collapse; }
        .v-top { vertical-align: top; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .meta-table td { padding: 2px 0; font-size: 10.5px; }
        .meta-label { color: #4b5563; }
        .meta-value { font-weight: bold; color: #111827; }

        .billing-grid {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 14px 0;
            border-top: 1px solid #d1d5db;
            border-bottom: 1px solid #d1d5db;
        }
        .billing-grid td {
            padding: 10px 8px;
            vertical-align: top;
            font-size: 10.5px;
            line-height: 1.5;
        }
        .billing-title {
            font-weight: bold;
            font-size: 10.5px;
            color: #065f46;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .items-table th {
            border: 1px solid #9ca3af;
            padding: 7px 8px;
            font-weight: bold;
            background-color: #f3f4f6;
            color: #111827;
            font-size: 10.5px;
        }
        .items-table td {
            border: 1px solid #9ca3af;
            padding: 8px;
            font-size: 10.5px;
        }

        .breakdown-table {
            border-collapse: collapse;
            width: 100%;
        }
        .breakdown-table td {
            border: 1px solid #9ca3af;
            padding: 6px 8px;
            font-size: 10.5px;
        }
        .bg-light { background-color: #f3f4f6; }
        .bg-green-soft { background-color: #ecfdf5; color: #065f46; }
        .bg-purple-soft { background-color: #eef2ff; color: #312e81; }
        .font-bold { font-weight: bold; }
        .text-danger { color: #b91c1c; }

        .confirm-box {
            margin-top: 16px;
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            border-radius: 8px;
            padding: 10px 14px;
            color: #065f46;
            font-size: 10.5px;
            line-height: 1.5;
        }
        .footer-notes {
            margin-top: 14px;
            line-height: 1.55;
            color: #374151;
            font-size: 10px;
        }
        .computer-generated {
            text-align: center;
            color: #6b7280;
            font-size: 9px;
            margin-top: 16px;
            border-top: 1px dashed #d1d5db;
            padding-top: 8px;
        }
    </style>
</head>
<body>

    {{-- ================================================================ --}}
    {{-- PART 1 / SECTION B: APNI FACTORY COMMISSION TAX INVOICE          --}}
    {{-- ================================================================ --}}
    <div class="invoice-card">
        <div class="header-title-container">
            <div class="doc-pill">Apni Factory Commission Tax Invoice</div>
            <h1 class="main-header-title">TAX INVOICE (ISSUED BY APNI FACTORY TO SELLER)</h1>
            <p class="sub-header-title">Generated exclusively by Apni Factory Admin for Marketplace Facilitation Services (SAC 998311)</p>
        </div>

        <table class="w-100" style="margin-bottom: 10px;">
            <tr>
                <td class="v-top" style="width: 50%;">
                    @if(file_exists(public_path('img/Apni-Factory-3.png')))
                        <img src="{{ public_path('img/Apni-Factory-3.png') }}" alt="Apni Factory" width="180px">
                    @else
                        <div style="font-size: 18px; font-weight: bold; color: #0d3578;">Apni Factory</div>
                    @endif
                </td>
                <td class="v-top text-right" style="width: 50%;">
                    <table class="meta-table" align="right">
                        <tr>
                            <td class="meta-label text-right" style="padding-right: 8px;">Commission Invoice No.</td>
                            <td class="meta-label">:</td>
                            <td class="meta-value text-right" style="padding-left: 6px;">{{ $invoice_no }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label text-right" style="padding-right: 8px;">Invoice Date</td>
                            <td class="meta-label">:</td>
                            <td class="meta-value text-right" style="padding-left: 6px;">{{ $invoice_date }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label text-right" style="padding-right: 8px;">Order ID</td>
                            <td class="meta-label">:</td>
                            <td class="meta-value text-right" style="padding-left: 6px;">#{{ $order_id }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label text-right" style="padding-right: 8px;">Linked Seller Invoice No.</td>
                            <td class="meta-label">:</td>
                            <td class="meta-value text-right" style="padding-left: 6px;">{{ $linked_invoice }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label text-right" style="padding-right: 8px;">Seller ID</td>
                            <td class="meta-label">:</td>
                            <td class="meta-value text-right" style="padding-left: 6px;">{{ $seller_id }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <table class="billing-grid">
            <tr>
                <td style="width: 50%; border-right: 1px solid #e5e7eb;">
                    <div class="billing-title">Issued By (Supplier)</div>
                    <strong>{{ $platform_name ?? 'Apni Factory (H Bose E-commerce Pvt. Ltd.)' }}</strong><br>
                    {!! nl2br(e($platform_address ?? 'Apni Factory Corporate Office, Noida, India')) !!}<br>
                    <strong>GSTIN:</strong> {{ $platform_gstin ?? '07AAAAA0000A1Z5' }}
                </td>
                <td style="width: 50%; padding-left: 14px;">
                    <div class="billing-title">Billed To (Seller)</div>
                    <strong>{{ $seller_name }}</strong><br>
                    {!! nl2br(e($seller_address)) !!}<br>
                    <strong>GSTIN:</strong> {{ $seller_gstin }}
                </td>
            </tr>
        </table>

        <table class="items-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 8%;">Sl.</th>
                    <th style="width: 48%; text-align: left;">Particulars / Description of Service</th>
                    <th class="text-center" style="width: 14%;">SAC</th>
                    <th class="text-right" style="width: 30%;">Taxable Value (₹)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-center">1</td>
                    <td>
                        <strong>{{ $items['text'] }}</strong><br>
                        <span style="color: #4b5563; font-size: 10px;">{{ $items['smalltext'] }}</span>
                    </td>
                    <td class="text-center">998311</td>
                    <td class="text-right font-bold">{{ number_format($subtotal, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <table class="w-100" style="margin-top: 10px;">
            <tr>
                <td class="v-top" style="width: 52%; padding-right: 16px;">
                    <div class="footer-notes" style="margin-top: 0;">
                        <strong>Description of Service:</strong><br>
                        Marketplace facilitation, seller platform services, order reconciliation, and transaction-related services.<br><br>
                        <strong>Amount In Words:</strong><br>
                        <span style="font-style: italic; color: #374151;">{{ $amount_in_words }}</span><br><br>
                        <span style="color: #6b7280; font-size: 9.5px;">Please refer to the attached <strong>Seller Settlement Statement (Page 2)</strong> for complete payout deductions, TCS, and Bank UTR details.</span>
                    </div>
                </td>
                <td class="v-top" style="width: 48%;">
                    <table class="breakdown-table">
                        <tr>
                            <td style="width: 60%;" class="text-right font-bold bg-light">Taxable Commission (₹)</td>
                            <td style="width: 40%;" class="text-right font-bold bg-light">{{ number_format($subtotal, 2) }}</td>
                        </tr>
                        @if(!empty($is_interstate) && ($igst ?? 0) > 0)
                            <tr>
                                <td class="text-right">IGST @ 18% (₹)</td>
                                <td class="text-right">{{ number_format($igst, 2) }}</td>
                            </tr>
                        @else
                            <tr>
                                <td class="text-right">CGST @ 9% (₹)</td>
                                <td class="text-right">{{ number_format($cgst, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="text-right">SGST @ 9% (₹)</td>
                                <td class="text-right">{{ number_format($sgst, 2) }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="text-right font-bold bg-green-soft">Total Invoice Value (₹)</td>
                            <td class="text-right font-bold bg-green-soft">{{ number_format($total_value, 2) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <div class="computer-generated">
            Commission Tax Invoice &bull; Linked Order: #{{ $order_id }} &bull; Linked Seller Invoice: {{ $linked_invoice }} &bull; Computer-generated document.
        </div>
    </div>

    <pagebreak />

    {{-- ================================================================ --}}
    {{-- PART 2 / SECTION C: SELLER SETTLEMENT STATEMENT                  --}}
    {{-- ================================================================ --}}
    <div class="settlement-card">
        <div class="header-title-container">
            <div class="doc-pill doc-pill-purple">Seller Settlement Statement</div>
            <h1 class="main-header-title main-header-title-purple">SELLER SETTLEMENT STATEMENT</h1>
            <p class="sub-header-title">(Issued by Apni Factory to Seller &bull; Order-Wise Payout Reconciliation)</p>
        </div>

        <table class="billing-grid" style="margin-top: 4px;">
            <tr>
                <td style="width: 50%; border-right: 1px solid #e5e7eb;">
                    <table class="meta-table" style="width: 100%;">
                        <tr>
                            <td class="meta-label" style="width: 44%;">Order ID</td>
                            <td class="meta-label">:</td>
                            <td class="meta-value" style="padding-left: 6px;">#{{ $order_id }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Buyer Name</td>
                            <td class="meta-label">:</td>
                            <td class="meta-value" style="padding-left: 6px;">{{ $buyer_name ?? 'Customer' }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Seller Name</td>
                            <td class="meta-label">:</td>
                            <td class="meta-value" style="padding-left: 6px;">{{ $seller_name }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Seller Invoice No.</td>
                            <td class="meta-label">:</td>
                            <td class="meta-value" style="padding-left: 6px;">{{ $linked_invoice }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Commission Inv. No.</td>
                            <td class="meta-label">:</td>
                            <td class="meta-value" style="padding-left: 6px;">{{ $invoice_no }}</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 50%; padding-left: 14px;">
                    <table class="meta-table" style="width: 100%;">
                        <tr>
                            <td class="meta-label" style="width: 46%;">Settlement Ref</td>
                            <td class="meta-label">:</td>
                            <td class="meta-value" style="padding-left: 6px;">{{ $settlement_ref ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Buyer Payment Date</td>
                            <td class="meta-label">:</td>
                            <td class="meta-value" style="padding-left: 6px;">{{ $buyer_payment_date ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Settlement Date</td>
                            <td class="meta-label">:</td>
                            <td class="meta-value" style="padding-left: 6px;">{{ $settlement_date ?? 'Pending' }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Bank UTR / Mode</td>
                            <td class="meta-label">:</td>
                            <td class="meta-value" style="padding-left: 6px;">{{ $bank_utr ?? 'Pending' }} ({{ $payout_mode ?? 'NEFT' }})</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Order Invoice Ref</td>
                            <td class="meta-label">:</td>
                            <td class="meta-value" style="padding-left: 6px;">{{ $apni_order_invoice_no ?? ('INV-' . $order_id) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <table class="breakdown-table" style="margin-top: 12px;">
            <thead>
                <tr class="bg-light">
                    <td class="font-bold" style="width: 72%; padding: 8px 10px;">Particulars</td>
                    <td class="font-bold text-right" style="width: 28%; padding: 8px 10px;">Amount (₹)</td>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="padding: 8px 10px;">
                        <strong>Total amount collected from buyer (invoice value)</strong>
                    </td>
                    <td class="text-right font-bold" style="padding: 8px 10px;">
                        {{ number_format($gross_order_amount ?? 0, 2) }}
                    </td>
                </tr>
                <tr>
                    <td style="padding: 8px 10px;">
                        Less: Marketplace commission @if(auth()->check() && auth()->user()->isAdmin()) ({{ number_format($commission_rate ?? 0, 2) }}%) @endif
                    </td>
                    <td class="text-right text-danger" style="padding: 8px 10px;">
                        ({{ number_format($subtotal, 2) }})
                    </td>
                </tr>
                <tr>
                    <td style="padding: 8px 10px;">
                        Less: GST on commission ({{ number_format($commission_gst_rate ?? 18, 0) }}%)
                    </td>
                    <td class="text-right text-danger" style="padding: 8px 10px;">
                        ({{ number_format($commission_gst_total ?? 0, 2) }})
                    </td>
                </tr>
                <tr>
                    <td style="padding: 8px 10px;">
                        Less: GST TCS u/s 52 ({{ number_format($tcs_rate ?? 0.5, 2) }}% of taxable value ₹{{ number_format($taxable_order_value ?? 0, 2) }})
                    </td>
                    <td class="text-right text-danger" style="padding: 8px 10px;">
                        ({{ number_format($tcs_amount ?? 0, 2) }})
                    </td>
                </tr>
                @if(($return_deduction ?? 0) > 0)
                    <tr>
                        <td style="padding: 8px 10px;">
                            Less: Approved Return Adjustment Deduction
                        </td>
                        <td class="text-right text-danger" style="padding: 8px 10px;">
                            ({{ number_format($return_deduction, 2) }})
                        </td>
                    </tr>
                @endif
                <tr class="bg-purple-soft">
                    <td class="font-bold" style="padding: 10px; font-size: 12px;">
                        Net amount payable to seller
                    </td>
                    <td class="text-right font-bold" style="padding: 10px; font-size: 12.5px;">
                        ₹{{ number_format($net_payable ?? 0, 2) }}
                    </td>
                </tr>
            </tbody>
        </table>

        <div style="margin-top: 10px; font-size: 10.5px; color: #374151;">
            <strong>Net Payable In Words:</strong>
            <span style="font-style: italic;">{{ $net_payable_words ?? '' }}</span>
        </div>

        <div class="confirm-box">
            @if(!empty($is_completed))
                <strong>Payment Confirmation:</strong> Apni Factory confirms that <strong>₹{{ number_format($net_payable ?? 0, 2) }}</strong>
                has been transferred to the seller's registered bank account ({{ $bank_summary ?? 'Registered Bank' }} &bull; UTR/Ref: <strong>{{ $bank_utr ?? '-' }}</strong>).
                The GST TCS amount will be reported and deposited as per applicable statutory requirements.
            @else
                <strong>Settlement Preview:</strong> Net amount payable to seller is <strong>₹{{ number_format($net_payable ?? 0, 2) }}</strong>.
                Final transfer confirmation and UTR reference will update once Admin disburses the payout to {{ $bank_summary ?? 'the seller bank account' }}.
            @endif
        </div>

        <div class="computer-generated">
            Apni Factory Marketplace Settlement Statement &bull; Commission Inv: {{ $invoice_no }} &bull; Order: #{{ $order_id }} &bull; Computer-generated document.
        </div>
    </div>

</body>
</html>
