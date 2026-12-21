@extends('layout')
@section('title', 'Order Detail')
@section('content')

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">

<style>
  :root {
    --brand-primary:   #4f46e5;
    --brand-secondary: #7c3aed;
    --brand-accent:    #06b6d4;
    --surface:         #ffffff;
    --bg:              #f1f5f9;
    --text-main:       #0f172a;
    --text-muted:      #64748b;
    --border:          #e2e8f0;
    --success:         #10b981;
    --danger:          #ef4444;
    --warning:         #f59e0b;
    --info:            #3b82f6;
  }

  body { background: var(--bg); font-family: 'Inter', sans-serif; color: var(--text-main); }

  /* ── Page Wrapper ── 
     Uses padding instead of auto-centering so it works inside any sidebar layout.
     The .page-wrapper/.page-content wrapping from the layout already handles the
     sidebar offset — we just add comfortable inner padding here.
  */
  .od-wrapper { max-width: 1080px; margin: 32px auto; padding: 0 24px 60px; }

  /* ── Hero Header ── */
  .od-hero {
    background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 60%, var(--brand-accent) 100%);
    border-radius: 20px;
    padding: 36px 40px;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 24px;
    margin-bottom: 32px;
    box-shadow: 0 8px 32px rgba(79,70,229,.25);
  }
  .od-hero .logo-wrap img { height: 64px; border-radius: 12px; background: #fff; padding: 6px; }
  .od-hero-left h1 { font-family: 'Space Grotesk', sans-serif; font-size: 2rem; margin: 0 0 4px; }
  .od-hero-left .meta { opacity: .85; font-size: .9rem; display: flex; gap: 16px; flex-wrap: wrap; }
  .od-hero-left .meta span { display: flex; align-items: center; gap: 6px; }
  .od-company { text-align: right; }
  .od-company ul { list-style: none; padding: 0; margin: 0; font-size: .88rem; line-height: 1.8; }
  .od-company ul li:first-child { font-size: 1.05rem; font-weight: 700; }

  /* ── Section Card ── */
  .od-card {
    background: var(--surface);
    border-radius: 16px;
    border: 1px solid var(--border);
    box-shadow: 0 2px 12px rgba(15,23,42,.06);
    margin-bottom: 28px;
    overflow: hidden;
  }
  .od-card-header {
    padding: 16px 24px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-family: 'Space Grotesk', sans-serif;
    font-weight: 700;
    font-size: 1rem;
    border-bottom: 1px solid var(--border);
    background: #fafafa;
  }
  .od-card-header .icon-badge {
    width: 34px; height: 34px; border-radius: 8px;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: 1rem; flex-shrink: 0;
  }
  .od-card-body { padding: 24px; }

  /* ── Party Cards ── */
  .party-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
  @media(max-width:640px){ .party-grid { grid-template-columns: 1fr; } }

  .party-card {
    border-radius: 14px;
    border: 1px solid var(--border);
    padding: 20px 24px;
  }
  .party-card .party-label {
    font-size: .72rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase;
    padding: 4px 10px; border-radius: 20px; display: inline-flex; align-items: center; gap: 5px;
    margin-bottom: 14px;
  }
  .seller-label { background: #ede9fe; color: var(--brand-primary); }
  .buyer-label  { background: #ccfbf1; color: #047857; }

  .party-name { font-size: 1.15rem; font-weight: 700; margin-bottom: 12px; }
  .party-row { display: flex; gap: 8px; align-items: flex-start; font-size: .88rem; margin-bottom: 8px; color: var(--text-muted); }
  .party-row i { color: var(--brand-accent); margin-top: 2px; flex-shrink: 0; }
  .party-row span { color: var(--text-main); }

  /* ── Products Table ── */
  .od-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
  .od-table thead tr { background: linear-gradient(90deg, var(--brand-primary), var(--brand-secondary)); color: #fff; }
  .od-table thead th { padding: 14px 16px; font-weight: 600; white-space: nowrap; border: none; }
  .od-table tbody tr { border-bottom: 1px solid var(--border); transition: background .15s; }
  .od-table tbody tr:hover { background: #f8f7ff; }
  .od-table tbody td { padding: 13px 16px; vertical-align: middle; }
  .product-name { font-weight: 600; }
  .product-cat  { font-size: .78rem; color: var(--text-muted); }
  .color-dot { display: inline-block; width: 16px; height: 16px; border-radius: 50%; border: 1.5px solid rgba(15, 23, 42, 0.28); box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.85) inset; margin-right: 4px; vertical-align: middle; background-color: #e5e7eb; background-size: cover; background-position: center; flex-shrink: 0; }
  .color-cell { display: flex; align-items: center; gap: 6px; }
  .badge-gst { background: #fef3c7; color: #92400e; border-radius: 20px; padding: 3px 10px; font-size: .78rem; font-weight: 600; }

  /* ── Summary Table ── */
  .summary-table { width: 100%; }
  .summary-table tr td { padding: 10px 0; font-size: .9rem; border: none; }
  .summary-table tr td:first-child { color: var(--text-muted); display: flex; align-items: center; gap: 8px; }
  .summary-table tr td:last-child { text-align: right; font-weight: 600; }
  .summary-divider td { border-top: 1px dashed var(--border) !important; padding-top: 14px !important; }
  .grand-row td { font-size: 1.15rem; font-weight: 800; color: var(--brand-primary); }
  .credit-row td { color: var(--success) !important; }

  /* ── Tracking Section ── */
  .tracking-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
  @media(max-width:640px){ .tracking-grid { grid-template-columns: 1fr; } }
  .od-input { border-radius: 10px; border: 1px solid var(--border); padding: 10px 14px; width: 100%; font-size: .9rem; transition: border-color .2s; }
  .od-input:focus { outline: none; border-color: var(--brand-primary); box-shadow: 0 0 0 3px rgba(79,70,229,.12); }
  .od-label { font-size: .82rem; font-weight: 600; margin-bottom: 6px; display: block; color: var(--text-muted); letter-spacing: .04em; text-transform: uppercase; }

  /* ── Action Buttons ── */
  .btn-accept { background: linear-gradient(135deg, #10b981, #059669); border: none; color: #fff; border-radius: 10px; padding: 10px 22px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 7px; transition: opacity .2s; }
  .btn-reject { background: linear-gradient(135deg, #ef4444, #dc2626); border: none; color: #fff; border-radius: 10px; padding: 10px 22px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 7px; transition: opacity .2s; }
  .btn-accept:hover, .btn-reject:hover { opacity: .85; }
  .btn-submit { background: linear-gradient(135deg, var(--brand-primary), var(--brand-secondary)); border: none; color: #fff; border-radius: 10px; padding: 12px 32px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; font-size: .95rem; }
  .btn-submit:hover { opacity: .9; }

  .file-link { display: inline-flex; align-items: center; gap: 6px; font-size: .82rem; color: var(--brand-primary); text-decoration: none; font-weight: 600; }
  .file-link:hover { text-decoration: underline; }

  /* ── Order Status Timeline ── */
  .status-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
  .status-table thead tr { background: #f1f5f9; }
  .status-table thead th { padding: 12px 16px; font-weight: 600; color: var(--text-muted); font-size: .78rem; text-transform: uppercase; letter-spacing: .07em; border-bottom: 1px solid var(--border); }
  .status-table tbody tr { border-bottom: 1px solid var(--border); }
  .status-table tbody td { padding: 13px 16px; vertical-align: middle; }
  .status-pill { border-radius: 20px; padding: 4px 14px; font-size: .8rem; font-weight: 600; display: inline-block; }

  /* ── Add Status Row ── */
  .add-status-row { background: #f8f7ff; }
  .add-status-row td { padding: 16px; }
  .od-select { border-radius: 10px; border: 1px solid var(--border); padding: 10px 14px; font-size: .9rem; background: #fff; width: 100%; }
  .btn-add-status { background: var(--info); border: none; color: #fff; border-radius: 10px; padding: 10px 20px; font-weight: 600; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 6px; }

  @media(max-width:768px) {
    .od-hero { padding: 24px 20px; }
    .od-hero-left h1 { font-size: 1.5rem; }
    .od-company { text-align: left; }
  }

  /* Ensure table scrolls on small screens inside sidebar layout */
  .od-table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }

  .hidden { display: none; }
  .alert-danger { background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; color: #991b1b; padding: 12px 16px; margin-bottom: 12px; font-size: .9rem; }
</style>
<div class="page-wrapper">
			<div class="page-content">
<div class="od-wrapper">

  {{-- ── HERO HEADER ── --}}
  <div class="od-hero">
    <div class="od-hero-left">
      <h1><i class="bi bi-receipt-cutoff me-2"></i>Order Detail</h1>
      <div class="meta">
        <span><i class="bi bi-hash"></i> {{ $order->orderno }}</span>
        <span><i class="bi bi-calendar3"></i> {{ \App\Helper\Helper::formatIndianDateTime($order->created_at ?? null) }}</span>
      </div>
      <div class="mt-3 d-flex flex-wrap gap-2">
        <a href="{{ route('order.orderinvoice', ['order' => $order->id, 'doc' => 'order_details']) }}" target="_blank" class="btn btn-sm btn-light text-primary fw-bold">
          <i class="bi bi-file-earmark-text-fill me-1"></i> Order Details Receipt
        </a>
        <a href="{{ route('order.orderinvoice', ['order' => $order->id, 'doc' => 'invoice']) }}" target="_blank" class="btn btn-sm btn-warning text-dark fw-bold">
          <i class="bi bi-file-earmark-pdf-fill me-1"></i> Invoice Format
        </a>
        <a href="{{ route('seller.invoices.index') }}" class="btn btn-sm btn-outline-light fw-semibold">
          <i class="bi bi-folder2-open me-1"></i> Invoices &amp; Statements Hub
        </a>
      </div>
    </div>
    <div class="d-flex align-items-center gap-3">
      <div class="logo-wrap">
        <img src="{{ asset('public/img/Apni-Factory-3.png') }}" alt="Logo">
      </div>
      <div class="od-company">
        <ul>
          @foreach($profile as $lt)
            <li @if($lt->attribute=='Name') style="font-weight:700" @endif>
              @if($lt->attribute=='Name') <i class="bi bi-building me-1"></i> @endif
              {{ $lt->value }}
            </li>
          @endforeach
        </ul>
      </div>
    </div>
  </div>

  @php
    $lastStatusRecord = (!empty($status) && count($status) > 0) ? $status->last() : null;
    $currentStatusStr = $lastStatusRecord ? $lastStatusRecord->status : (Helper::getstatusoforder($order->orderno) ?: 'Pending');
    $stLower = strtolower(trim($currentStatusStr ?? ''));
    $isPending = in_array($stLower, ['pending', 'wait for confirmation', 'order received', '']);
    $orderCreated = \Carbon\Carbon::parse($order->created_at);
    $deadline = $orderCreated->copy()->addHours(72);
    $diffSecs = max(0, now()->diffInSeconds($deadline, false));
    $isOverdue = now()->greaterThan($deadline);
  @endphp

  @if($isPending)
  {{-- ── 3-DAY SELLER RESPONSE COUNTDOWN BANNER ── --}}
  <div class="card mb-4 border-{{ $isOverdue ? 'danger' : 'warning' }} shadow-sm" style="border-left: 6px solid {{ $isOverdue ? '#dc3545' : '#f59e0b' }}; background: #fffdf5;">
    <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3">
      <div class="d-flex align-items-center gap-3">
        <div style="font-size: 2.2rem; color: {{ $isOverdue ? '#dc3545' : '#f59e0b' }};">
          <i class="bi bi-alarm-fill"></i>
        </div>
        <div>
          <h5 class="mb-1 font-weight-bold text-dark">Seller Response Required (3-Day Limit)</h5>
          <p class="mb-0 text-muted small">
            You must <strong>Accept</strong> or <strong>Reject</strong> this order within 72 hours of placement. Unanswered orders will be automatically cancelled by the system.
          </p>
        </div>
      </div>
      <div class="text-end">
        @if($isOverdue)
          <span class="badge bg-danger fs-6 px-3 py-2">⚠️ Response Window Expired</span>
        @else
          <div class="text-muted small mb-1">Time Remaining:</div>
          <span id="detail-timer" class="badge bg-warning text-dark fs-5 font-monospace px-3 py-2 border border-warning shadow-sm" data-seconds="{{ $diffSecs }}">
            ⏱️ Calculating...
          </span>
        @endif
      </div>
    </div>
  </div>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const timerEl = document.getElementById('detail-timer');
      if (timerEl) {
        let secs = parseInt(timerEl.getAttribute('data-seconds'), 10);
        function tick() {
          if (secs <= 0) {
            timerEl.className = 'badge bg-danger text-white fs-6 px-3 py-2';
            timerEl.textContent = '⏱️ Expired';
            return;
          }
          secs -= 1;
          const h = Math.floor(secs / 3600);
          const m = Math.floor((secs % 3600) / 60);
          const s = secs % 60;
          timerEl.textContent = `⏱️ ${h}h ${m}m ${s}s`;
        }
        tick();
        setInterval(tick, 1000);
      }
    });
  </script>
  @endif

  {{-- ── SELLER & BUYER ── --}}
  <div class="od-card">
    <div class="od-card-header">
      <span class="icon-badge" style="background:#ede9fe;color:var(--brand-primary)"><i class="bi bi-people-fill"></i></span>
      Party Details
    </div>
    <div class="od-card-body">
      @php
        $rawAddr = $order->address;
        $address = is_string($rawAddr) ? json_decode($rawAddr) : (is_object($rawAddr) ? $rawAddr : null);
      @endphp
      <div class="party-grid">

        {{-- Seller --}}
        <div class="party-card">
          <div class="party-label seller-label"><i class="bi bi-shop"></i> Seller</div>
          <div class="party-name">{{ $seller->name ?? (Auth::user()->name ?? 'Seller') }}</div>
          <div class="party-row"><i class="bi bi-briefcase"></i><span>GST: {{ $seller->gst ?? 'N/A' }}</span></div>
          <div class="party-row"><i class="bi bi-envelope"></i><span>{{ $seller->email ?? (Auth::user()->email ?? 'N/A') }}</span></div>
          <div class="party-row"><i class="bi bi-geo-alt"></i><span>{{ array_filter([$seller->city ?? null, $seller->state ?? null]) ? implode(', ', array_filter([$seller->city ?? null, $seller->state ?? null])) : 'N/A' }}</span></div>
          <div class="party-row"><i class="bi bi-mailbox"></i><span>Pincode: {{ $seller->pincode ?? 'N/A' }}</span></div>
        </div>

        {{-- Buyer --}}
        <div class="party-card">
          <div class="party-label buyer-label"><i class="bi bi-person-circle"></i> Buyer</div>
          <div class="party-name">{{ $buyer->name ?? 'N/A' }}</div>
          @if($address)
          <div class="party-row"><i class="bi bi-house-door"></i><span>{{ $address->name ?? '' }}, {{ $address->landmark1 ?? '' }}, {{ $address->landmark2 ?? '' }}</span></div>
          <div class="party-row"><i class="bi bi-geo-alt"></i><span>{{ $address->city ?? '' }}, {{ $address->state ?? '' }}, {{ $address->country ?? '' }}</span></div>
          <div class="party-row"><i class="bi bi-mailbox"></i><span>Pincode: {{ $address->pincode ?? 'N/A' }}</span></div>
          @elseif(!empty($order->address))
          <div class="party-row"><i class="bi bi-house-door"></i><span>{{ $order->address }}</span></div>
          @else
          <div class="party-row"><span class="text-muted italic">No address recorded</span></div>
          @endif
        </div>

      </div>
    </div>
  </div>

  {{-- ── PRODUCTS TABLE ── --}}
  @php $totl = 0; @endphp
  <div class="od-card">
    <div class="od-card-header">
      <span class="icon-badge" style="background:#dbeafe;color:#1d4ed8"><i class="bi bi-box-seam-fill"></i></span>
      Products / Services
    </div>
    <div class="od-table-scroll">
      <table class="od-table">
        <thead>
          <tr>
            <th><i class="bi bi-tag me-1"></i>Item</th>
            <th>HSN</th>
            <th>Color</th>
            <th>Qty (Box+Pcs)</th>
            <th>Rate</th>
            <th>Discount</th>
            <th>After Disc.</th>
            <th>Box Price</th>
            <th>GST</th>
            <th>Sub Total</th>
          </tr>
        </thead>
        <tbody>
          @foreach($orderdetail as $od)
            @php
              $att = !empty($od->attribute) ? (is_string($od->attribute) ? json_decode($od->attribute, true) : (array)$od->attribute) : [];
            @endphp
            @if(!empty($att) && is_array($att))
            @foreach($att as $rawAttri)
            @php
              $a = is_array($rawAttri) ? $rawAttri : (array)$rawAttri;
              $shadeVisual = \App\Helper\Helper::resolveOrderShadeVisual($a, isset($od->product_id) ? (int) $od->product_id : null);
              $itemColor = $shadeVisual['name'];
              $shadeHex = $shadeVisual['hex'];
              $shadeImg = $shadeVisual['image_url'];
              $linePricing = \App\Helper\Helper::resolveOrderLinePricing($a, $od->quantity ?? 1);
              $itemQty = $linePricing['qty'];
              $itemPacking = $linePricing['pack_label'];
              $itemBoxPcs = $linePricing['box_pcs'];
              $itemTotalPcs = $linePricing['total_pcs'];
              $itemRate = $linePricing['rate'];
              $itemCoupon = $linePricing['discount'];
              $itemAfterDisc = $linePricing['after_disc'];
              $itemBoxPrice = $linePricing['box_price'];
              $itemTax = $linePricing['tax'];
              $itemSubtotal = $linePricing['subtotal'];
              $totl += $itemSubtotal;
            @endphp
            <tr>
              <td>
                <div class="product-name">{{ $od->productname ?? 'N/A' }}</div>
                <div class="product-cat">{{ $od->brdcmpcat ?? '' }}</div>
              </td>
              <td><strong>{{ $od->hsn ?? 'N/A' }}</strong></td>
              <td>
                <div class="color-cell">
                  @if($itemColor !== 'N/A')
                    @if(!empty($shadeHex))
                      <span class="color-dot" style="background-color: {{ $shadeHex }};" title="{{ $itemColor }} ({{ $shadeHex }})"></span>
                    @elseif(!empty($shadeImg))
                      <span class="color-dot" style="background-image: url('{{ $shadeImg }}');" title="{{ $itemColor }}"></span>
                    @else
                      <span class="color-dot" title="{{ $itemColor }}"></span>
                    @endif
                  @endif
                  <span>{{ $itemColor }}</span>
                </div>
              </td>
              <td>
                <strong>{{ $itemQty }} {{ $itemQty === 1 ? 'Box' : 'Boxes' }}</strong>
                <small class="text-muted d-block">({{ $itemPacking }}{{ $itemBoxPcs > 0 ? ' • ' . $itemBoxPcs . ($itemBoxPcs === 1 ? ' pc' : ' pcs') . '/box' : '' }}{{ ($itemBoxPcs > 0 && $itemQty > 1) ? ' • ' . $itemTotalPcs . ' pcs' : '' }})</small>
              </td>
              <td>₹{{ number_format($itemRate, 2) }}</td>
              <td>₹{{ number_format($itemCoupon, 2) }}</td>
              <td>₹{{ number_format($itemAfterDisc, 2) }}</td>
              <td>₹{{ number_format($itemBoxPrice, 2) }}</td>
              <td><span class="badge-gst">{{ $itemTax }}%</span></td>
              <td><strong>₹{{ number_format($itemSubtotal, 2) }}</strong></td>
            </tr>
            @endforeach
            @else
            <tr>
              <td>
                <div class="product-name">{{ $od->productname ?? 'N/A' }}</div>
                <div class="product-cat">{{ $od->brdcmpcat ?? '' }}</div>
              </td>
              <td><strong>{{ $od->hsn ?? 'N/A' }}</strong></td>
              <td><span>N/A</span></td>
              <td>{{ $od->quantity ?? 1 }}</td>
              <td colspan="6" class="text-muted italic">Standard Item</td>
            </tr>
            @endif
          @endforeach
        </tbody>
      </table>
    </div>{{-- end od-table-scroll --}}
  </div>{{-- end od-card (products) --}}
  @php $taxdetail = json_decode($order->taxdetail, true); @endphp
  <div class="od-card">
    <div class="od-card-header">
      <span class="icon-badge" style="background:#fef9c3;color:#854d0e"><i class="bi bi-calculator-fill"></i></span>
      Order Summary
    </div>
    <div class="od-card-body">
      <div style="max-width:480px;margin-left:auto">
        <table class="summary-table">
          <tr>
            <td><i class="bi bi-list-ul"></i> Total Amount</td>
            <td>₹{{ number_format((float) $totl, 2) }}</td>
          </tr>
          <tr>
            <td><i class="bi bi-tag"></i> Seller Discount</td>
            <td style="color:var(--success)">− ₹{{ number_format((float) ($order->sellercouponamount ?? 0), 2) }}</td>
          </tr>
          <tr>
            <td><i class="bi bi-percent"></i> ApniFactory Discount</td>
            <td style="color:var(--success)">− ₹{{ number_format((float) ($order->admincouponamount ?? 0), 2) }}</td>
          </tr>
          <tr class="summary-divider">
            <td><i class="bi bi-receipt"></i> Net After Discount</td>
            <td>₹{{ number_format((float) ($order->netamount ?? 0), 2) }}</td>
          </tr>
          @if(!empty($taxdetail) && (is_array($taxdetail) || is_object($taxdetail)))
          @foreach($taxdetail as $taxdt)
          <tr>
            <td><i class="bi bi-plus-circle"></i> {{ is_array($taxdt) ? ($taxdt['name'] ?? '') : ($taxdt->name ?? '') }}</td>
            <td>₹{{ number_format((float) (is_array($taxdt) ? ($taxdt['value'] ?? 0) : ($taxdt->value ?? 0)), 2) }}</td>
          </tr>
          @endforeach
          @endif
          <tr class="summary-divider grand-row">
            <td><i class="bi bi-currency-rupee"></i> Grand Total Payable</td>
            <td>₹{{ number_format((float) ($order->grandtotal ?? 0), 2) }}</td>
          </tr>
          @php $sellerComm = floatval($seller->comission ?? 12.0); @endphp
          <tr class="credit-row">
            <td><i class="bi bi-arrow-return-left"></i> Credit Rate</td>
            <td>{{ $sellerComm }}%</td>
          </tr>
          @php $credit = ($order->grandtotal * (100 - $sellerComm)) / 100; @endphp
          <tr class="credit-row">
            <td><i class="bi bi-wallet2"></i> Credit Amount</td>
            <td>₹{{ number_format($credit, 2) }}</td>
          </tr>
        </table>
      </div>
    </div>
  </div>

  {{-- ── ORDER ACTIONS / INVOICE DETAILS & TRACKING DETAILS ── --}}
  @php
    $transname = $text = $transcontact = $lrno = '';
    $sellerInvNo = $billty = $invoice = $ewayBillNo = $ewayBillFile = '';
    if (!empty($track)) {
      $transname    = $track->transname ?? '';
      $text         = $track->text ?? '';
      $transcontact = $track->transcontact ?? '';
      $lrno         = $track->lrno ?? '';
      $sellerInvNo  = $track->invoiceno ?? '';
      $billty       = $track->billty ?? '';
      $invoice      = $track->invoice ?? '';
      $ewayBillNo   = $track->ewaybillno ?? '';
      $ewayBillFile = $track->ewaybill_file ?? '';
    }
    if (!empty($fulfilment)) {
      if ($sellerInvNo === '' && !empty($fulfilment->seller_invoice_no)) $sellerInvNo = $fulfilment->seller_invoice_no;
      if ($invoice === '' && !empty($fulfilment->seller_invoice_path)) $invoice = $fulfilment->seller_invoice_path;
      if ($ewayBillNo === '' && !empty($fulfilment->ewaybill_no)) $ewayBillNo = $fulfilment->ewaybill_no;
      if ($ewayBillFile === '' && !empty($fulfilment->ewaybill_path)) $ewayBillFile = $fulfilment->ewaybill_path;
    }

    $cleanInvNo = ($sellerInvNo !== '' && strtoupper(trim($sellerInvNo)) !== 'NA') ? trim($sellerInvNo) : '';
    $cleanInvFile = ($invoice !== '' && strtoupper(trim($invoice)) !== 'NA') ? trim($invoice) : '';
    $cleanEwayNo = ($ewayBillNo !== '' && strtoupper(trim($ewayBillNo)) !== 'NA') ? trim($ewayBillNo) : '';
    $cleanEwayFile = ($ewayBillFile !== '' && strtoupper(trim($ewayBillFile)) !== 'NA') ? trim($ewayBillFile) : '';
    $hasSellerInvoiceBoth = ($cleanInvNo !== '' && $cleanInvFile !== '');

    $isRejected = in_array($stLower, ['rejected', 'cancelled', 'returned']);
    $hasTrackingDetails = (!empty($lrno) && $lrno !== 'NA') || (!empty($transname) && $transname !== 'NA');
    $isDispatched = str_contains($stLower, 'out for') || str_contains($stLower, 'deliver') || in_array($stLower, ['in transit', 'completed']) || $hasTrackingDetails;
    $isProcessed = (!$isPending && !$isRejected && !$isDispatched) || in_array($stLower, ['order processed', 'order processing', 'accepted', 'processing']);
  @endphp

  @if(session('success'))
    @php
      $succMsg = session('success');
      if (is_array($succMsg)) $succMsg = implode(' ', $succMsg);
    @endphp
    <div class="alert alert-success mb-4 border-0 shadow-sm"><i class="bi bi-check-circle-fill me-2"></i>{{ $succMsg }}</div>
  @endif

  @if($errors->any())
    <div class="alert-danger mb-4">
      @foreach($errors->all() as $error)
        <div><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $error }}</div>
      @endforeach
    </div>
  @endif

  @if(!$isRejected)
    {{-- ── SEPARATE CARD: INVOICE DETAILS & OPTIONAL E-WAY BILL ── --}}
    <div class="od-card">
      <div class="od-card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
        <div class="d-flex align-items-center gap-2">
          <span class="icon-badge" style="background:#fef3c7;color:#92400e"><i class="bi bi-file-earmark-text-fill"></i></span>
          <span>Invoice Details (Mandatory for Out For Delivery)</span>
          @if($hasSellerInvoiceBoth)
            <span class="badge bg-success ms-1">Tax Invoice Ready</span>
          @else
            <span class="badge bg-warning text-dark ms-1">Invoice Upload Pending</span>
          @endif
        </div>
        <div class="d-flex gap-2">
          <a href="{{ route('order.orderinvoice', ['order' => $order->id, 'doc' => 'invoice']) }}" target="_blank" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-file-earmark-pdf me-1"></i> {{ $cleanInvNo !== '' ? 'View Tax Invoice PDF' : 'Invoice Format (Preview)' }}
          </a>
        </div>
      </div>
      <div class="od-card-body">
        <div class="row g-3 mb-4">
          <div class="col-md-3 col-sm-6">
            <div class="p-3 bg-light rounded border">
              <span class="text-muted d-block small mb-1"><i class="bi bi-hash me-1"></i> Seller Invoice No.</span>
              <strong class="fs-6 {{ $cleanInvNo !== '' ? 'text-primary' : 'text-muted' }}">{{ $cleanInvNo !== '' ? $cleanInvNo : 'Not Entered' }}</strong>
            </div>
          </div>
          <div class="col-md-3 col-sm-6">
            <div class="p-3 bg-light rounded border">
              <span class="text-muted d-block small mb-1"><i class="bi bi-file-pdf me-1"></i> Invoice Receipt</span>
              @if($cleanInvFile !== '')
                <a href="{{ Helper::imageUrl($cleanInvFile) }}" target="_blank" class="fw-bold text-success text-decoration-none"><i class="bi bi-download me-1"></i>View / Download</a>
              @else
                <strong class="text-danger small">Not Attached</strong>
              @endif
            </div>
          </div>
          <div class="col-md-3 col-sm-6">
            <div class="p-3 bg-light rounded border">
              <span class="text-muted d-block small mb-1"><i class="bi bi-upc-scan me-1"></i> E-Way Bill No. (Optional)</span>
              <strong class="fs-6 text-dark">{{ $cleanEwayNo !== '' ? $cleanEwayNo : 'Not Provided' }}</strong>
            </div>
          </div>
          <div class="col-md-3 col-sm-6">
            <div class="p-3 bg-light rounded border">
              <span class="text-muted d-block small mb-1"><i class="bi bi-paperclip me-1"></i> E-Way Bill File (Optional)</span>
              @if($cleanEwayFile !== '')
                <a href="{{ Helper::imageUrl($cleanEwayFile) }}" target="_blank" class="fw-bold text-primary text-decoration-none"><i class="bi bi-download me-1"></i>View / Download</a>
              @else
                <span class="text-muted small">Not Attached</span>
              @endif
            </div>
          </div>
        </div>

        <form method="post" enctype="multipart/form-data" action="{{ route('order.update', $order->id) }}">
          @csrf
          <input type="hidden" value="{{ $credit }}" name="credit">
          <input type="hidden" value="save_invoice_details" name="action">
          <div class="tracking-grid mb-3">
            <div>
              <label class="od-label"><i class="bi bi-file-earmark-text me-1"></i>Seller Invoice No. <span class="text-danger">*</span></label>
              <input type="text" class="od-input" name="invoiceno" value="{{ $cleanInvNo }}" placeholder="Enter your GST invoice number" required>
            </div>
            <div>
              <label class="od-label"><i class="bi bi-file-pdf me-1"></i>Invoice Receipt (PDF / Image) @if($cleanInvFile === '')<span class="text-danger">*</span>@endif</label>
              <input type="file" name="invoice_file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="od-input" {{ $cleanInvFile === '' ? 'required' : '' }}>
            </div>
            <div>
              <label class="od-label"><i class="bi bi-upc-scan me-1"></i>E-Way Bill No. (Optional)</label>
              <input type="text" class="od-input" name="ewaybillno" value="{{ $cleanEwayNo }}" placeholder="Enter 12-digit E-Way Bill No. (optional)">
            </div>
            <div>
              <label class="od-label"><i class="bi bi-paperclip me-1"></i>E-Way Bill File (Optional)</label>
              <input type="file" name="ewaybill_file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="od-input">
            </div>
          </div>
          <button type="submit" class="btn btn-primary px-4 py-2" style="border-radius:8px;font-weight:600;">
            <i class="bi bi-save me-1"></i> Save Invoice Details
          </button>
        </form>
      </div>
    </div>
  @endif

  @if($isRejected)
    {{-- ── 1. ORDER REJECTED CARD ── --}}
    <div class="od-card">
      <div class="od-card-header" style="background:#fef2f2;border-bottom:1px solid #fecaca;">
        <span class="icon-badge" style="background:#fee2e2;color:#991b1b;"><i class="bi bi-x-circle-fill"></i></span>
        <span style="color:#991b1b;">Order Status: Rejected</span>
      </div>
      <div class="od-card-body">
        <div class="alert alert-danger mb-0" style="background:#fff5f5;border:1px solid #fecaca;color:#991b1b;">
          <h6 class="font-weight-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i> This order was rejected</h6>
          <p class="mb-0"><strong>Reason:</strong> {{ !empty($text) ? $text : ($lastStatusRecord?->msg ?? 'Order was rejected by seller.') }}</p>
        </div>
      </div>
    </div>

  @elseif($isPending)
    {{-- ── 2. ORDER CONFIRMATION / ACCEPTANCE CARD (No tracking details required yet) ── --}}
    <div class="od-card">
      <div class="od-card-header" style="display:flex;justify-content:space-between;align-items:center;">
        <div>
          <span class="icon-badge" style="background:#dbeafe;color:#1d4ed8"><i class="bi bi-shield-check"></i></span>
          Order Action: Accept or Reject Order
        </div>
        <a href="{{ route('seller.orders.dispatch', $order->id) }}" class="btn btn-sm btn-outline-secondary" style="padding:4px 12px;font-size:0.85rem;">
          <i class="bi bi-box-seam me-1"></i> Multi-Seller Dispatch Hub
        </a>
      </div>
      <div class="od-card-body">

        @foreach($errors->all() as $error)
          <div class="alert-danger mb-3" style="color: #dc3545; font-weight: bold;"><i class="bi bi-exclamation-triangle me-2"></i>{{ $error }}</div>
        @endforeach

        <form id="orderAcceptForm" method="post" enctype="multipart/form-data" action="{{ route('order.update', $order->id) }}" onsubmit="return validateOrderAcceptForm()">
          <input type="hidden" value="{{ $credit }}" name="credit">
          <input type="hidden" value="trackstatus" name="action">
          @csrf

          {{-- Radio Buttons for Status Selection --}}
          <div class="mb-3 p-3 bg-light rounded border">
            <label class="od-label d-block mb-2 font-weight-bold">Select Order Action:</label>
            <div class="d-flex gap-4">
              <label class="d-flex align-items-center cursor-pointer" style="gap: 6px;">
                <input type="radio" name="status" value="Accept" id="radioAccept" checked onchange="toggleAcceptRejectMode('Accept')">
                <span class="text-success font-weight-bold fs-6"><i class="bi bi-check-circle-fill me-1"></i>Accept Order</span>
              </label>
              
              <label class="d-flex align-items-center cursor-pointer" style="gap: 6px;">
                <input type="radio" name="status" value="Reject" id="radioReject" onchange="toggleAcceptRejectMode('Reject')">
                <span class="text-danger font-weight-bold fs-6"><i class="bi bi-x-circle-fill me-1"></i>Reject Order</span>
              </label>
            </div>
          </div>

          {{-- Accept Section --}}
          <div id="acceptSection">
            <div class="alert alert-info d-flex align-items-center mb-3" style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;font-size:0.9rem;">
              <i class="bi bi-info-circle-fill fs-5 me-2 text-primary flex-shrink-0"></i>
              <div>
                <strong>Order Confirmation:</strong> Accept this order to confirm and start processing.
                <span class="d-block text-muted" style="font-size:0.85rem;">Upload your <strong>Seller Invoice No., Transport Name &amp; Number, and L.R. No.</strong> to complete dispatch — Buyer cancellation stays open until both order acceptance and Seller Invoice upload are complete.</span>
              </div>
            </div>

            <div class="mb-3">
              <label class="od-label"><i class="bi bi-pencil-square me-1"></i>Note to Buyer (Optional)</label>
              <input type="text" class="od-input" name="anote" id="accept_note" placeholder="Any confirmation message to buyer (e.g. Order accepted, estimated processing time 2 days)...">
            </div>

            {{-- Optional "Ready to dispatch now" toggle --}}
            <div class="mb-3 pt-2 border-top">
              <label class="d-flex align-items-center gap-2 cursor-pointer text-muted" style="font-size: 0.88rem;">
                <input type="checkbox" id="check_dispatch_now" name="dispatch_now" value="1" onchange="toggleDispatchNow(this.checked)">
                <span class="font-weight-500 text-dark"><i class="bi bi-truck me-1 text-primary"></i>Ready to dispatch right now? (Provide tracking details immediately)</span>
              </label>
            </div>

            {{-- Optional tracking fields if seller chose to dispatch right now --}}
            <div id="dispatchNowFields" class="mb-3" style="display: none; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 12px; padding: 18px;">
              <h6 class="font-weight-bold text-primary mb-3"><i class="bi bi-truck me-1"></i>Enter Dispatch Tracking Details (To-Pay Freight)</h6>
              <div class="tracking-grid mb-3">
                <div>
                  <label class="od-label"><i class="bi bi-truck me-1"></i>Transport Name</label>
                  <input type="text" class="od-input" name="transname" placeholder="Enter transport name">
                </div>
                <div>
                  <label class="od-label"><i class="bi bi-telephone me-1"></i>Transport Contact</label>
                  <input type="text" class="od-input" name="transcontact" placeholder="Contact number">
                </div>
                <div>
                  <label class="od-label"><i class="bi bi-paperclip me-1"></i>Bilty / L.R. File</label>
                  <input type="file" name="builty_file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="od-input">
                </div>
              </div>
            </div>

            <button type="submit" id="btnSubmitAccept" class="btn btn-success px-4 py-2" style="background:#16a34a;border:none;font-weight:600;border-radius:8px;font-size:0.95rem;">
              <i class="bi bi-check-circle-fill me-2"></i> Confirm & Accept Order
            </button>
          </div>

          {{-- Reject Section --}}
          <div id="rejectSection" style="display: none;">
            <div class="alert alert-warning mb-3" style="background:#fffbeb;border:1px solid #fef3c7;color:#92400e;font-size:0.9rem;">
              <i class="bi bi-exclamation-triangle-fill me-2 text-warning"></i>
              Please state a clear reason for rejecting this order. The customer will be informed.
            </div>
            <div class="mb-3">
              <label class="od-label"><i class="bi bi-chat-left-text me-1"></i>Reason for Rejection <span class="text-danger">*</span></label>
              <input type="text" class="od-input" name="rnote" id="rejection_note" placeholder="Enter reason for rejection...">
              <div id="reject_error_msg" style="color: #dc3545; font-size: 13px; margin-top: 4px; font-weight: bold; display: none;">
                <i class="bi bi-exclamation-circle-fill me-1"></i>Please provide a reason for rejection.
              </div>
            </div>
            <button type="submit" id="btnSubmitReject" class="btn btn-danger px-4 py-2" style="background:#dc2626;border:none;font-weight:600;border-radius:8px;font-size:0.95rem;">
              <i class="bi bi-x-circle-fill me-2"></i> Reject Order
            </button>
          </div>

        </form>
      </div>
    </div>

  @elseif($isProcessed)
    {{-- ── 3. DISPATCH ORDER & TRACKING DETAILS CARD (Prompted at time of dispatch) ── --}}
    <div class="od-card">
      <div class="od-card-header" style="display:flex;justify-content:space-between;align-items:center;">
        <div>
          <span class="icon-badge" style="background:#fef3c7;color:#92400e"><i class="bi bi-truck"></i></span>
          Dispatch Order & Tracking Details (To-Pay Freight)
        </div>
        <div>
          <span class="badge bg-primary px-3 py-2 me-2"><i class="bi bi-gear-fill me-1"></i> Order Processed</span>
          <a href="{{ route('seller.orders.dispatch', $order->id) }}" class="btn btn-sm btn-primary" style="padding:4px 12px;font-size:0.85rem;">
            <i class="bi bi-box-seam me-1"></i> Multi-Seller Dispatch Hub
          </a>
        </div>
      </div>
      <div class="od-card-body">
        @foreach($errors->all() as $error)
          <div class="alert-danger mb-3" style="color: #dc3545; font-weight: bold;"><i class="bi bi-exclamation-triangle me-2"></i>{{ $error }}</div>
        @endforeach

        <div class="alert mb-4 d-flex align-items-center" style="background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;border-radius:10px;">
          <i class="bi bi-check-circle-fill fs-4 me-3 text-success"></i>
          <div>
            <strong class="d-block">Order is Confirmed & In Processing!</strong>
            <span style="font-size:0.9rem;">Once the goods are packed and handed over to the transporter, enter the tracking details below to mark the order as <strong>Dispatched (In Transit)</strong>.</span>
          </div>
        </div>

        <form id="dispatchForm" method="post" enctype="multipart/form-data" action="{{ route('order.update', $order->id) }}" onsubmit="return validateDispatchForm()">
          <input type="hidden" value="{{ $credit }}" name="credit">
          <input type="hidden" value="dispatch_order" name="action">
          <input type="hidden" value="Accept" name="status">
          @csrf

          <div class="tracking-grid mb-3">
            <div>
              <label class="od-label"><i class="bi bi-truck me-1"></i>Transport Name <span class="text-danger">*</span></label>
              <input type="text" class="od-input" name="transname" id="dispatch_transname" value="{{ $transname }}" placeholder="Enter transport name" required>
            </div>
            <div>
              <label class="od-label"><i class="bi bi-telephone me-1"></i>Transport Contact <span class="text-danger">*</span></label>
              <input type="text" class="od-input" name="transcontact" id="dispatch_transcontact" value="{{ $transcontact }}" placeholder="Contact number" required>
            </div>
            <div>
              <label class="od-label"><i class="bi bi-receipt me-1"></i>L.R. No. <span class="text-danger">*</span></label>
              <input type="text" class="od-input" name="lrno" id="dispatch_lrno" value="{{ $lrno }}" placeholder="Enter L.R. No." required>
            </div>
            <div>
              <label class="od-label"><i class="bi bi-paperclip me-1"></i>Bilty / L.R. File</label>
              <input type="file" name="builty_file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="od-input">
              @if(!empty($billty) && $billty !== 'NA')
                <a href="{{ Helper::imageUrl($billty) }}" target="_blank" class="file-link mt-2 d-inline-flex"><i class="bi bi-download"></i> View Uploaded Bilty</a>
              @endif
            </div>
          </div>

          <div class="mb-4">
            <label class="od-label"><i class="bi bi-pencil-square me-1"></i>Dispatch Note to Buyer</label>
            <input type="text" class="od-input" name="anote" value="{{ $text }}" placeholder="Any delivery instructions or note to buyer...">
          </div>

          <button type="submit" class="btn-submit" style="background:#2563eb;">
            <i class="bi bi-truck me-2"></i> Dispatch Order &amp; Submit Tracking
          </button>
        </form>
      </div>
    </div>

  @else
    {{-- ── 4. TRACKING DETAILS (SEPARATED LOGISTICS & FREIGHT CARD) ── --}}
    <div class="od-card">
      <div class="od-card-header" style="display:flex;justify-content:space-between;align-items:center;">
        <div class="d-flex align-items-center gap-2">
          <span class="icon-badge" style="background:#dcfce7;color:#166534"><i class="bi bi-truck"></i></span>
          <span>Tracking Details (Logistics &amp; To-Pay Freight)</span>
          <span class="badge bg-success ms-2 px-3 py-1 font-monospace"><i class="bi bi-check-circle-fill me-1"></i> {{ $currentStatusStr ?: 'Out For Delivery' }}</span>
        </div>
        <div>
          <button type="button" class="btn btn-sm btn-outline-secondary me-2" onclick="toggleEditTracking()">
            <i class="bi bi-pencil-square me-1"></i> Edit Tracking
          </button>
          <a href="{{ route('seller.orders.dispatch', $order->id) }}" class="btn btn-sm btn-outline-primary" style="padding:4px 12px;font-size:0.85rem;">
            <i class="bi bi-box-seam me-1"></i> Multi-Seller Dispatch Hub
          </a>
        </div>
      </div>
      <div class="od-card-body">
        {{-- Read-only Tracking Summary Cards --}}
        <div class="row g-3 mb-3">
          <div class="col-md-4 col-sm-6">
            <div class="p-3 bg-light rounded border">
              <span class="text-muted d-block small mb-1"><i class="bi bi-truck me-1"></i> Transporter</span>
              <strong class="fs-6 text-dark">{{ $transname ?: 'N/A' }}</strong>
            </div>
          </div>
          <div class="col-md-4 col-sm-6">
            <div class="p-3 bg-light rounded border">
              <span class="text-muted d-block small mb-1"><i class="bi bi-telephone me-1"></i> Contact</span>
              <strong class="fs-6 text-dark">{{ $transcontact ?: 'N/A' }}</strong>
            </div>
          </div>
          <div class="col-md-4 col-sm-6">
            <div class="p-3 bg-light rounded border">
              <span class="text-muted d-block small mb-1"><i class="bi bi-receipt me-1"></i> L.R. Number</span>
              <strong class="fs-6 text-primary">{{ $lrno ?: 'N/A' }}</strong>
            </div>
          </div>
        </div>

        <div class="d-flex gap-3 flex-wrap align-items-center mb-2">
          @if(!empty($billty) && $billty !== 'NA')
            <a href="{{ Helper::imageUrl($billty) }}" target="_blank" class="btn btn-sm btn-outline-success">
              <i class="bi bi-file-earmark-arrow-down me-1"></i> Download / View Bilty
            </a>
          @else
            <span class="text-muted small"><i class="bi bi-paperclip me-1"></i> Bilty: Not attached</span>
          @endif
        </div>

        @if(!empty($text))
          <div class="p-2 px-3 bg-light rounded mt-2 border">
            <span class="text-muted small d-block">Note to Buyer:</span>
            <span>{{ $text }}</span>
          </div>
        @endif

        {{-- Collapsible edit form for Tracking Details only --}}
        <div id="editTrackingSection" style="display: none;" class="mt-4 pt-3 border-top">
          <h6 class="font-weight-bold text-dark mb-3"><i class="bi bi-pencil me-1"></i> Update Tracking Information</h6>
          <form method="post" enctype="multipart/form-data" action="{{ route('order.update', $order->id) }}">
            <input type="hidden" value="{{ $credit }}" name="credit">
            <input type="hidden" value="update_tracking" name="action">
            <input type="hidden" value="Accept" name="status">
            @csrf

            <div class="tracking-grid mb-3">
              <div>
                <label class="od-label">Transport Name</label>
                <input type="text" class="od-input" name="transname" value="{{ $transname }}">
              </div>
              <div>
                <label class="od-label">Transport Contact</label>
                <input type="text" class="od-input" name="transcontact" value="{{ $transcontact }}">
              </div>
              <div>
                <label class="od-label">L.R. No.</label>
                <input type="text" class="od-input" name="lrno" value="{{ $lrno }}">
              </div>
              <div>
                <label class="od-label">Update Bilty File</label>
                <input type="file" name="builty_file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="od-input">
              </div>
            </div>
            <div class="mb-3">
              <label class="od-label">Dispatch Note to Buyer</label>
              <input type="text" class="od-input" name="anote" value="{{ $text }}">
            </div>
            <button type="submit" class="btn btn-sm btn-primary px-3 py-2">
              <i class="bi bi-save me-1"></i> Save Tracking Updates
            </button>
          </form>
        </div>
      </div>
    </div>
  @endif



  {{-- ── ORDER STATUS ── --}}
  <div class="od-card">
    <div class="od-card-header">
      <span class="icon-badge" style="background:#fce7f3;color:#9d174d"><i class="bi bi-activity"></i></span>
      Order Status
    </div>
    <div class="table-responsive">
      <table class="status-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Status</th>
            <th>Message</th>
            <th>Date &amp; Time (IST)</th>
          </tr>
        </thead>
        <tbody>
          @foreach($status as $key => $lt)
          @php
            $ltLower = strtolower(trim((string) ($lt->status ?? '')));
            $pillColor = match(true) {
              str_contains($ltLower, 'deliver') => 'background:#dcfce7;color:#166534',
              $ltLower === 'order received'     => 'background:#dbeafe;color:#1d4ed8',
              str_contains($ltLower, 'process') => 'background:#ede9fe;color:#5b21b6',
              str_contains($ltLower, 'out for') => 'background:#fce7f3;color:#9d174d',
              $ltLower === 'in transit'         => 'background:#fef3c7;color:#92400e',
              str_contains($ltLower, 'return') || str_contains($ltLower, 'reject') || str_contains($ltLower, 'cancel') => 'background:#fee2e2;color:#991b1b',
              default                           => 'background:#f1f5f9;color:#475569',
            };
            $statusTimestamp = !empty($lt->created_at) ? $lt->created_at : ($lt->updated_at ?? null);
            $formattedStatusDt = \App\Helper\Helper::formatIndianDateTime($statusTimestamp, 'd M Y, h:i A', 'Timestamp not recorded');
            $statusMsgText = trim((string) ($lt->msg ?? ''));
          @endphp
          <tr>
            <td>{{ $key + 1 }}</td>
            <td><span class="status-pill" style="{{ $pillColor }}">{{ $lt->status }}</span></td>
            <td>{{ $statusMsgText !== '' ? $statusMsgText : '—' }}</td>
            <td><i class="bi bi-clock me-1 text-muted"></i>{{ $formattedStatusDt }}</td>
          </tr>
          @endforeach

          {{-- Add Status Row --}}
          <tr class="add-status-row">
            <td colspan="4">
              <form id="statusUpdateForm" method="post" enctype="multipart/form-data" action="{{ route('order.update', $order->id) }}" onsubmit="return validateStatusUpdateForm()">
                <input type="hidden" value="{{ $order->id }}" name="orderid">
                <input type="hidden" value="{{ $order->orderno }}" name="orderno">
                <input type="hidden" value="{{ $order->user_id }}" name="userid">
                <input type="hidden" value="{{ $buyer->mobile ?? '' }}" name="buyermobile">
                <input type="hidden" value="stausupdate" name="action">
                @csrf
                <div class="d-flex gap-3 align-items-end flex-wrap">
                  <div style="min-width:200px">
                    <label class="od-label"><i class="bi bi-list-stars me-1"></i>Status</label>
                    <select class="od-select" name="status" id="statusSelectDropdown" required>
                      <option value="">— Select Status —</option>
                      @foreach(['Order Received','Order Processing','Out For Delivery'] as $opt)
                        <option value="{{ $opt }}">{{ $opt }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div style="flex:1;min-width:200px">
                    <label class="od-label"><i class="bi bi-chat-text me-1"></i>Message</label>
                    <input type="text" class="od-input" name="msg" placeholder="Enter status message">
                  </div>
                  <div>
                    <button type="submit" class="btn-add-status">
                      <i class="bi bi-plus-lg"></i> Add Status
                    </button>
                  </div>
                </div>
                <div class="mt-2 small text-muted">
                  <i class="bi bi-shield-lock me-1"></i>
                  @if($hasSellerInvoiceBoth)
                    <span class="text-success fw-semibold">Invoice Number &amp; Invoice Receipt uploaded — ready to mark Out For Delivery.</span>
                  @else
                    <span class="text-warning fw-semibold">Note: Upload both Seller Invoice No. &amp; Invoice Receipt in Invoice Details above before setting status to <strong>Out For Delivery</strong>. Order turns <strong>Successfully Delivered</strong> upon Buyer acknowledgement from Order History or after the 21-day window.</span>
                  @endif
                </div>
              </form>
            </td>
          </tr>

        </tbody>
      </table>
    </div>
  </div>

</div>{{-- end od-wrapper --}}
</div>
</div>
<script>
    function toggleAcceptRejectMode(mode) {
      const acceptSec   = document.getElementById('acceptSection');
      const rejectSec   = document.getElementById('rejectSection');
      const rejectInput = document.getElementById('rejection_note');
      const rejectErr   = document.getElementById('reject_error_msg');
      
      if (rejectErr) rejectErr.style.display = 'none';
      if (rejectInput) rejectInput.style.borderColor = '';

      if (mode === 'Accept') {
        if (acceptSec) acceptSec.style.display = 'block';
        if (rejectSec) rejectSec.style.display = 'none';
        if (rejectInput) rejectInput.required = false;
      } else {
        if (acceptSec) acceptSec.style.display = 'none';
        if (rejectSec) rejectSec.style.display = 'block';
        if (rejectInput) {
          rejectInput.required = true;
          rejectInput.focus();
        }
      }
    }

    function toggleDispatchNow(isChecked) {
      const fields = document.getElementById('dispatchNowFields');
      const btn    = document.getElementById('btnSubmitAccept');
      if (fields) fields.style.display = isChecked ? 'block' : 'none';
      if (btn) {
        if (isChecked) {
          btn.innerHTML = '<i class="bi bi-truck me-2"></i> Accept & Dispatch Order Now';
          btn.className = 'btn btn-primary px-4 py-2';
          btn.style.background = '#2563eb';
        } else {
          btn.innerHTML = '<i class="bi bi-check-circle-fill me-2"></i> Confirm & Accept Order';
          btn.className = 'btn btn-success px-4 py-2';
          btn.style.background = '#16a34a';
        }
      }
    }

    function validateOrderAcceptForm() {
      const isReject = document.getElementById('radioReject')?.checked;
      if (isReject) {
        const rejectInput = document.getElementById('rejection_note');
        const rejectErr   = document.getElementById('reject_error_msg');
        if (!rejectInput?.value.trim()) {
          if (rejectInput) rejectInput.style.borderColor = '#dc3545';
          if (rejectErr) rejectErr.style.display = 'block';
          rejectInput?.focus();
          return false;
        }
      }
      return true;
    }

    function validateDispatchForm() {
      const transname = document.getElementById('dispatch_transname');
      const lrno      = document.getElementById('dispatch_lrno');
      const invoiceno = document.getElementById('dispatch_invoiceno');

      if (transname && !transname.value.trim()) {
        alert('Please enter Transport Name.');
        transname.focus();
        return false;
      }
      if (lrno && !lrno.value.trim()) {
        alert('Please enter L.R. No.');
        lrno.focus();
        return false;
      }
      if (invoiceno && !invoiceno.value.trim()) {
        alert('Please enter Invoice No.');
        invoiceno.focus();
        return false;
      }
      return true;
    }

    function validateStatusUpdateForm() {
      const statusSel = document.getElementById('statusSelectDropdown');
      const selected = statusSel ? statusSel.value : '';
      if (!selected) {
        alert('Please select a status.');
        statusSel?.focus();
        return false;
      }
      const hasInvoiceBoth = {{ $hasSellerInvoiceBoth ? 'true' : 'false' }};
      if (selected === 'Out For Delivery' && !hasInvoiceBoth) {
        alert('Please upload both your Seller Invoice Number and Invoice Receipt in the Invoice Details section before changing status to Out For Delivery.');
        return false;
      }
      return true;
    }

    function toggleEditTracking() {
      const sec = document.getElementById('editTrackingSection');
      if (sec) {
        sec.style.display = (sec.style.display === 'none' || sec.style.display === '') ? 'block' : 'none';
      }
    }
</script>

@endsection
