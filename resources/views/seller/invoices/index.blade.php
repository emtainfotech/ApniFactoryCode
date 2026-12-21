@extends('layout')
@section('title', $title ?? 'Invoices & Settlement Statements')
@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <!-- Breadcrumb -->
        <div class="page-breadcrumb d-none d-sm-flex align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center">
                <div class="breadcrumb-title pe-3">Seller Finance &amp; Documents</div>
                <div class="ps-3">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 p-0">
                            <li class="breadcrumb-item"><a href="{{ url('seller/dashboard') }}"><i class="bx bx-home-alt"></i></a></li>
                            <li class="breadcrumb-item active" aria-current="page">Invoices &amp; Settlement Statements</li>
                        </ol>
                    </nav>
                </div>
            </div>
            <a href="{{ route('seller.finance.settlements') }}" class="btn btn-sm btn-outline-success">
                <i class="fa-solid fa-calendar-check me-1"></i> 21-Day Payout Schedule
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3">
                <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3">
                <ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <!-- Top Policy Overview -->
        <div class="card border-0 shadow-sm mb-3" style="border-left: 4px solid #e27d24 !important;">
            <div class="card-body py-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="fw-bold mb-1 text-dark"><i class="fa-solid fa-file-invoice me-2 text-warning"></i>Unified Order Invoice, Seller Invoice, Commission &amp; Settlement Hub</h6>
                        <p class="text-muted small mb-0">
                            All linked documents in one place: <strong>Apni Factory Order Invoice</strong> (sent with order) &harr; <strong>Seller Invoice + Transport &amp; LR</strong> &harr; <strong>Commission Tax Invoice &amp; Settlement Statement</strong> (issued by Admin on payout).
                        </p>
                    </div>
                    <span class="badge bg-light text-dark border px-3 py-2">
                        Orders: <strong>{{ count($orderRows) }}</strong> &bull; Statements: <strong>{{ count($settlementStatements) + count($legacyWallets) }}</strong>
                    </span>
                </div>
            </div>
        </div>

        <!-- Single-Page Navigation Tabs -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white pt-3 pb-0 border-bottom-0">
                <ul class="nav nav-tabs card-header-tabs" id="sellerInvoiceHubTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold {{ $activeTab === 'order-invoices' ? 'active' : '' }}"
                                id="tab-order-invoices" data-bs-toggle="tab" data-bs-target="#pane-order-invoices" type="button" role="tab">
                            <i class="fa-solid fa-file-lines me-1 text-primary"></i> Order Details Receipts
                            <span class="badge bg-primary rounded-pill ms-1">{{ count($orderRows) }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold {{ $activeTab === 'commission' ? 'active' : '' }}"
                                id="tab-commission" data-bs-toggle="tab" data-bs-target="#pane-commission" type="button" role="tab">
                            <i class="fa-solid fa-file-invoice-dollar me-1 text-success"></i> Commission &amp; Settlement
                            <span class="badge bg-success rounded-pill ms-1">{{ count($settlementStatements) + count($legacyWallets) }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold {{ $activeTab === 'seller-invoices' ? 'active' : '' }}"
                                id="tab-seller-invoices" data-bs-toggle="tab" data-bs-target="#pane-seller-invoices" type="button" role="tab">
                            <i class="fa-solid fa-truck-fast me-1 text-warning"></i> Seller Invoices &amp; LR
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold {{ $activeTab === 'marketing' ? 'active' : '' }}"
                                id="tab-marketing" data-bs-toggle="tab" data-bs-target="#pane-marketing" type="button" role="tab">
                            <i class="fa-solid fa-bullhorn me-1 text-info"></i> Marketing Invoices
                        </button>
                    </li>
                </ul>
            </div>

            <div class="card-body p-4">
                <div class="tab-content" id="sellerInvoiceHubTabContent">

                    {{-- TAB 1: ORDER DETAILS RECEIPTS (PERMANENT ORDER DETAILS + INVOICE FORMAT PREVIEW) --}}
                    <div class="tab-pane fade {{ $activeTab === 'order-invoices' ? 'show active' : '' }}" id="pane-order-invoices" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h6 class="fw-bold mb-0">Order Details Receipts</h6>
                                <small class="text-muted">Order Details Receipts stay permanently as Order Details (without an invoice number). Enter your Seller Invoice Number to convert Invoice Format into your Tax Invoice.</small>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>Order # &amp; Date (IST)</th>
                                        <th>Seller Invoice No.</th>
                                        <th>Buyer &amp; Destination</th>
                                        <th>Items &amp; Total</th>
                                        <th>Linked LR / E-Way</th>
                                        <th>Order Status</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($orderRows as $row)
                                        @php $ord = $row['order']; @endphp
                                        <tr>
                                            <td>
                                                <div class="fw-bold font-monospace">#{{ $ord->orderno }}</div>
                                                <small class="text-muted">{{ \App\Helper\Helper::formatIndianDateTime($ord->created_at ?? null, 'd M Y, h:i A', '-') }}</small>
                                            </td>
                                            <td>
                                                @if(!empty($row['seller_invoice_no']))
                                                    <span class="badge bg-success font-monospace">{{ $row['seller_invoice_no'] }}</span>
                                                @else
                                                    <span class="badge bg-light text-muted border">Pending Invoice No.</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="fw-semibold">{{ $row['buyer_name'] }}</div>
                                                <small class="text-muted">{{ $row['buyer_city'] ?: 'N/A' }}</small>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark">₹{{ number_format((float) $ord->grandtotal, 2) }}</div>
                                                <small class="text-muted">{{ $row['items_count'] }} item(s) (Taxable: ₹{{ number_format((float) $ord->netamount, 2) }})</small>
                                            </td>
                                            <td>
                                                @if($row['lr_number'])
                                                    <small class="d-block text-muted">LR: <strong>{{ $row['lr_number'] }}</strong></small>
                                                @else
                                                    <small class="d-block text-muted">LR: —</small>
                                                @endif
                                                @if(!empty($row['ewaybill_no']))
                                                    <small class="d-block text-muted">E-Way: {{ $row['ewaybill_no'] }}</small>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary">{{ $row['latest_status'] }}</span>
                                                @if($row['cancel_open'])
                                                    <small class="d-block text-warning">Buyer cancel open until accepted + invoice uploaded</small>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <div class="btn-group btn-group-sm">
                                                    <a href="{{ $row['order_details_pdf_url'] }}" target="_blank" class="btn btn-outline-danger" title="Download Order Details Receipt PDF">
                                                        <i class="fa-solid fa-file-pdf me-1"></i> Order Details
                                                    </a>
                                                    <a href="{{ $row['order_invoice_pdf_url'] }}" target="_blank" class="btn btn-outline-warning text-dark" title="Preview Invoice Format / Tax Invoice">
                                                        <i class="fa-solid fa-file-invoice me-1"></i> Invoice Format
                                                    </a>
                                                    <a href="{{ $row['order_detail_url'] }}" class="btn btn-outline-primary" title="Open Full Order Details">
                                                        <i class="fa-regular fa-eye me-1"></i> Manage
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">No paid orders received yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- TAB 2: COMMISSION TAX INVOICES & SELLER SETTLEMENT STATEMENTS (ADMIN GENERATED ONLY) --}}
                    <div class="tab-pane fade {{ $activeTab === 'commission' ? 'show active' : '' }}" id="pane-commission" role="tabpanel">
                        <div class="alert alert-info border-0 mb-3 py-2 small">
                            <i class="fa-solid fa-shield-halved me-1"></i>
                            <strong>Admin-Issued Statements:</strong> Commission Tax Invoices &amp; Seller Settlement Statements are generated exclusively by Apni Factory Admin when your order payout is sent. Sellers cannot generate these documents manually.
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>Commission Inv. / Ref</th>
                                        <th>Order # &amp; Seller Invoice</th>
                                        <th>Collected Value</th>
                                        <th>Comm. + 18% GST</th>
                                        <th>GST TCS (0.5%)</th>
                                        <th>Net Payable</th>
                                        <th>Payout Date &amp; UTR</th>
                                        <th class="text-end">Statement PDF</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($settlementStatements as $entry)
                                        @php
                                            $st = $entry['settlement'];
                                            $p = $entry['payload'];
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="fw-bold font-monospace text-primary">{{ $p['invoice_no'] }}</div>
                                                <small class="text-muted">{{ $p['settlement_ref'] }}</small>
                                            </td>
                                            <td>
                                                <div class="fw-semibold">#{{ $p['order_id'] }}</div>
                                                <small class="text-muted">Seller Inv: <strong>{{ $p['linked_invoice'] }}</strong></small>
                                            </td>
                                            <td class="fw-bold">₹{{ number_format($p['gross_order_amount'], 2) }}</td>
                                            <td class="text-danger">
                                                -₹{{ number_format($p['total_value'], 2) }}
                                                <small class="d-block text-muted">Comm ₹{{ number_format($p['subtotal'], 2) }} + GST ₹{{ number_format($p['commission_gst_total'], 2) }}</small>
                                            </td>
                                            <td class="text-danger">-₹{{ number_format($p['tcs_amount'], 2) }}</td>
                                            <td class="fw-bold text-success fs-6">₹{{ number_format($p['net_payable'], 2) }}</td>
                                            <td>
                                                @if($st->isCompleted())
                                                    <span class="badge bg-success">Paid ({{ $p['settlement_date'] }})</span>
                                                    <small class="d-block font-monospace text-muted">UTR: {{ $p['bank_utr'] }}</small>
                                                @else
                                                    <span class="badge bg-warning text-dark">{{ ucwords(str_replace('_', ' ', $st->settlement_status)) }}</span>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ $entry['pdf_url'] }}" target="_blank" class="btn btn-sm btn-outline-danger">
                                                    <i class="fa-solid fa-file-pdf me-1"></i> Invoice &amp; Statement PDF
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        @if(count($legacyWallets) === 0)
                                            <tr>
                                                <td colspan="8" class="text-center py-4 text-muted">
                                                    No Commission Invoices or Settlement Statements issued yet. Statements appear here once Admin disburses payment for your orders.
                                                </td>
                                            </tr>
                                        @endif
                                    @endforelse

                                    @foreach($legacyWallets as $w)
                                        <tr>
                                            <td>
                                                <div class="fw-bold font-monospace text-primary">AF/COM/{{ $w->id }}</div>
                                                <small class="text-muted">Settlement Record</small>
                                            </td>
                                            <td><div class="fw-semibold">#{{ $w->orderno }}</div></td>
                                            <td class="fw-bold">₹{{ number_format((float) $w->value, 2) }}</td>
                                            <td class="text-danger">-₹{{ number_format((float) $w->commission, 2) }}</td>
                                            <td class="text-muted">—</td>
                                            <td class="fw-bold text-success">₹{{ number_format((float) $w->credit, 2) }}</td>
                                            <td>
                                                <span class="badge bg-success">{{ date('d M Y', strtotime($w->created_at)) }}</span>
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route('invoice.pdf', $w->id) }}" target="_blank" class="btn btn-sm btn-outline-danger">
                                                    <i class="fa-solid fa-file-pdf me-1"></i> Invoice &amp; Statement PDF
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- TAB 3: SELLER UPLOADED INVOICES, TRANSPORT & L.R. DETAILS --}}
                    <div class="tab-pane fade {{ $activeTab === 'seller-invoices' ? 'show active' : '' }}" id="pane-seller-invoices" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h6 class="fw-bold mb-0">Your Uploaded Seller Tax Invoices, Transport &amp; L.R. Numbers</h6>
                                <small class="text-muted">Upload your GST Invoice No., Invoice PDF/Image, Transport Name &amp; Number, and L.R. Number. Uploaded invoices are linked across your Order, Buyer post-delivery view, and Settlement Statement.</small>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>Order # (Our Invoice)</th>
                                        <th>Seller Invoice No. &amp; File</th>
                                        <th>Transport Name &amp; Number</th>
                                        <th>L.R. Number &amp; Bilty</th>
                                        <th>Delivery &amp; Buyer Visibility</th>
                                        <th class="text-end">Upload / Edit</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($orderRows as $row)
                                        @php $ord = $row['order']; @endphp
                                        <tr>
                                            <td>
                                                <div class="fw-bold font-monospace">#{{ $ord->orderno }}</div>
                                                <small class="text-muted">{{ $row['apni_order_invoice_no'] }} &bull; ₹{{ number_format((float) $ord->grandtotal, 2) }}</small>
                                            </td>
                                            <td>
                                                @if($row['seller_invoice_no'])
                                                    <span class="badge bg-primary font-monospace">{{ $row['seller_invoice_no'] }}</span>
                                                @else
                                                    <span class="badge bg-warning text-dark">Not Uploaded</span>
                                                @endif
                                                @if($row['seller_invoice_url'])
                                                    <div class="mt-1">
                                                        <a href="{{ $row['seller_invoice_url'] }}" target="_blank" class="small fw-semibold text-success">
                                                            <i class="fa-solid fa-download me-1"></i>View Uploaded Invoice
                                                        </a>
                                                    </div>
                                                @endif
                                            </td>
                                            <td>
                                                <div><strong>{{ $row['transporter_name'] ?? '—' }}</strong></div>
                                                <small class="text-muted">{{ $row['transporter_contact'] ?? '—' }}</small>
                                            </td>
                                            <td>
                                                <div class="fw-semibold font-monospace">{{ $row['lr_number'] ?? '—' }}</div>
                                                @if($row['bilty_url'])
                                                    <a href="{{ $row['bilty_url'] }}" target="_blank" class="small text-primary">View Bilty</a>
                                                @endif
                                            </td>
                                            <td>
                                                @if($row['is_delivered'])
                                                    <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Delivered (Invoice Live)</span>
                                                @else
                                                    <span class="badge bg-light text-dark border">{{ $row['latest_status'] }} (Visible to Buyer on Delivery)</span>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-primary"
                                                        data-bs-toggle="modal" data-bs-target="#uploadSellerInvModal{{ $ord->id }}">
                                                    <i class="fa-solid fa-upload me-1"></i> {{ $row['seller_invoice_no'] ? 'Update' : 'Upload Invoice & LR' }}
                                                </button>

                                                <!-- Upload Seller Invoice Modal -->
                                                <div class="modal fade text-start" id="uploadSellerInvModal{{ $ord->id }}" tabindex="-1" aria-hidden="true">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <form method="POST" action="{{ route('seller.invoices.upload', $ord->id) }}" enctype="multipart/form-data">
                                                            @csrf
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Upload Seller Invoice &amp; LR (#{{ $ord->orderno }})</h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <div class="row g-3">
                                                                        <div class="col-md-6">
                                                                            <label class="form-label fw-semibold small">Seller Invoice Number <span class="text-danger">*</span></label>
                                                                            <input type="text" name="invoiceno" class="form-control form-control-sm" value="{{ $row['seller_invoice_no'] ?? '' }}" placeholder="e.g. INV/2026/001" required>
                                                                        </div>
                                                                        <div class="col-md-6">
                                                                            <label class="form-label fw-semibold small">L.R. Number <span class="text-danger">*</span></label>
                                                                            <input type="text" name="lrno" class="form-control form-control-sm" value="{{ $row['lr_number'] ?? '' }}" placeholder="Enter L.R. No." required>
                                                                        </div>
                                                                        <div class="col-md-6">
                                                                            <label class="form-label fw-semibold small">Transport Name <span class="text-danger">*</span></label>
                                                                            <input type="text" name="transname" class="form-control form-control-sm" value="{{ $row['transporter_name'] ?? '' }}" placeholder="Transport company" required>
                                                                        </div>
                                                                        <div class="col-md-6">
                                                                            <label class="form-label fw-semibold small">Transport Number <span class="text-danger">*</span></label>
                                                                            <input type="text" name="transcontact" class="form-control form-control-sm" value="{{ $row['transporter_contact'] ?? '' }}" placeholder="Driver / office phone" required>
                                                                        </div>
                                                                        <div class="col-md-6">
                                                                            <label class="form-label fw-semibold small">Seller Invoice File (PDF/Image)</label>
                                                                            <input type="file" name="invoice_file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="form-control form-control-sm">
                                                                        </div>
                                                                        <div class="col-md-6">
                                                                            <label class="form-label fw-semibold small">Bilty / L.R. File (Optional)</label>
                                                                            <input type="file" name="builty_file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="form-control form-control-sm">
                                                                        </div>
                                                                        <div class="col-md-6">
                                                                            <label class="form-label fw-semibold small">E-Way Bill No. (Optional)</label>
                                                                            <input type="text" name="ewaybillno" class="form-control form-control-sm" value="{{ $row['ewaybill_no'] ?? '' }}" placeholder="12-digit E-Way Bill No.">
                                                                        </div>
                                                                        <div class="col-md-6">
                                                                            <label class="form-label fw-semibold small">E-Way Bill File (Optional)</label>
                                                                            <input type="file" name="ewaybill_file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="form-control form-control-sm">
                                                                        </div>
                                                                        <div class="col-12">
                                                                            <label class="form-label fw-semibold small">Dispatch / Invoice Note (Optional)</label>
                                                                            <input type="text" name="anote" class="form-control form-control-sm" placeholder="Optional note">
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                    <button type="submit" class="btn btn-sm btn-success">
                                                                        <i class="fa-solid fa-check me-1"></i> Save Seller Invoice &amp; LR
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">No orders available for Seller Invoice upload yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- TAB 4: MARKETING INVOICES (CRM PLACEHOLDER - INTENTIONALLY EMPTY) --}}
                    <div class="tab-pane fade {{ $activeTab === 'marketing' ? 'show active' : '' }}" id="pane-marketing" role="tabpanel">
                        <div class="text-center py-5 text-muted">
                            <div class="mb-2" style="font-size: 2rem; color: #94a3b8;">
                                <i class="fa-solid fa-bullhorn"></i>
                            </div>
                            <h6 class="fw-bold text-dark">No Marketing Invoices Available</h6>
                            <p class="small mb-0">Marketing invoices issued by Apni Factory CRM will appear here once enabled.</p>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
