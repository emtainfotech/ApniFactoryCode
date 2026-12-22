@extends('layout')
@section('title', 'Seller Dashboard')
@section('content')
@php
    $dash = $dashboard ?? [];
    $companyInfo = $dash['company'] ?? [
        'name'           => 'Your Factory',
        'logo_url'       => null,
        'city'           => '',
        'state'          => '',
        'gst'            => '',
        'gst_verified'   => false,
        'min_order'      => 0,
        'allow_purchase' => true,
        'status'         => 'Active',
    ];
    $ord = $dash['orders'] ?? [
        'total_orders'             => 0,
        'active_orders'            => 0,
        'total_revenue'            => 0.0,
        'month_revenue'            => 0.0,
        'today_revenue'            => 0.0,
        'today_orders'             => 0,
        'month_orders'             => 0,
        'avg_order_value'          => 0.0,
        'order_received'           => 0,
        'order_processing'         => 0,
        'out_for_delivery'         => 0,
        'delivered'                => 0,
        'cancelled_rejected'       => 0,
        'pending_dispatch_docs'    => 0,
        'recent_orders'            => [],
        'top_products'             => [],
        'pending_orders_for_modal' => collect(),
    ];
    $cat = $dash['catalogue'] ?? [
        'products_total'     => 0,
        'products_approved'  => 0,
        'products_pending'   => 0,
        'products_needs_fix' => 0,
        'sku_count'          => 0,
        'brands_total'       => 0,
        'brands_approved'    => 0,
        'brands_pending'     => 0,
    ];
    $mkt = $dash['marketing'] ?? [
        'active_coupons' => 0,
        'active_ads'     => 0,
        'has_bank'       => false,
        'bank_label'     => null,
    ];
    $payoutStats = $dash['payout'] ?? null;
    $openReturns = (int) ($dash['open_returns'] ?? 0);
    $sellerPendingOrders = $ord['pending_orders_for_modal'] ?? collect();
    $locText = trim(implode(', ', array_filter([$companyInfo['city'] ?? '', $companyInfo['state'] ?? ''])));
@endphp

<div class="page-wrapper">
    <div class="page-content">
        <!-- Breadcrumb -->
        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="breadcrumb-title pe-3">Seller Portal</div>
            <div class="ps-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item"><a href="{{ url('seller/dashboard') }}"><i class="bx bx-home-alt"></i></a></li>
                        <li class="breadcrumb-item active" aria-current="page">Business Dashboard</li>
                    </ol>
                </nav>
            </div>
            <div class="ms-auto d-flex align-items-center gap-2">
                @foreach($errors->all() as $error)
                    <div class="alert alert-danger py-1 px-2 mb-0 small">{{ $error ?? '' }}</div>
                @endforeach
                <span class="badge bg-light text-secondary border px-2 py-1">
                    <i class="fa-regular fa-clock me-1"></i>{{ $dash['generated_at_ist'] ?? now('Asia/Kolkata')->format('d M Y, h:i A') . ' IST' }}
                </span>
            </div>
        </div>

        <style>
            .sd-hero {
                background: linear-gradient(120deg, #0f172a 0%, #1e293b 55%, #334155 100%);
                border-radius: 16px;
                color: #fff;
                padding: 22px 24px;
                box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14);
            }
            .sd-logo-box {
                width: 62px;
                height: 62px;
                border-radius: 14px;
                background: #fff;
                padding: 4px;
                display: flex;
                align-items: center;
                justify-content: center;
                overflow: hidden;
                flex-shrink: 0;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            }
            .sd-logo-box img {
                width: 100%;
                height: 100%;
                object-fit: contain;
            }
            .sd-kpi-card {
                border: 0;
                border-radius: 14px;
                box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
                transition: transform 0.2s ease, box-shadow 0.2s ease;
                background: #fff;
            }
            .sd-kpi-card:hover {
                transform: translateY(-3px);
                box-shadow: 0 8px 22px rgba(15, 23, 42, 0.1);
            }
            .sd-kpi-icon {
                width: 46px;
                height: 46px;
                border-radius: 12px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 1.15rem;
            }
            .sd-pipeline-tile {
                border-radius: 12px;
                border: 1px solid #e2e8f0;
                padding: 14px 16px;
                background: #fff;
                display: block;
                text-decoration: none;
                transition: all 0.2s ease;
            }
            .sd-pipeline-tile:hover {
                border-color: #94a3b8;
                background: #f8fafc;
                transform: translateY(-2px);
            }
            .sd-shortcut-item {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 10px 12px;
                border-radius: 10px;
                border: 1px solid #f1f5f9;
                background: #f8fafc;
                color: #0f172a;
                text-decoration: none;
                transition: all 0.18s ease;
                margin-bottom: 8px;
            }
            .sd-shortcut-item:hover {
                background: #eef2ff;
                border-color: #c7d2fe;
                color: #1e40af;
            }
        </style>

        <!-- 1. Executive Seller Summary Banner -->
        <div class="sd-hero mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="sd-logo-box">
                        @if(!empty($companyInfo['logo_url']))
                            <img src="{{ $companyInfo['logo_url'] }}" alt="{{ $companyInfo['name'] }}">
                        @else
                            <i class="fa-solid fa-industry text-primary fs-3"></i>
                        @endif
                    </div>
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h4 class="mb-0 fw-bold text-white">{{ $companyInfo['name'] }}</h4>
                            @if(!empty($companyInfo['gst_verified']))
                                <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>GST Verified</span>
                            @endif
                            <span class="badge {{ ($companyInfo['allow_purchase'] ?? true) ? 'bg-info text-dark' : 'bg-warning text-dark' }}">
                                {{ ($companyInfo['allow_purchase'] ?? true) ? 'Live Storefront' : 'Demo / Preview Mode' }}
                            </span>
                        </div>
                        <div class="small text-white-50 d-flex flex-wrap gap-3">
                            <span>
                                <i class="fa-solid fa-user-tie me-1"></i>{{ Auth::user()->name }}
                                @if(method_exists(Auth::user(), 'isSellerStaff') && Auth::user()->isSellerStaff())
                                    <span class="badge bg-warning text-dark ms-1">Staff Account</span>
                                @endif
                            </span>
                            @if($locText !== '')
                                <span><i class="fa-solid fa-location-dot me-1"></i>{{ $locText }}</span>
                            @endif
                            @if(!empty($companyInfo['gst']))
                                <span><i class="fa-solid fa-file-invoice me-1"></i>GSTIN: {{ $companyInfo['gst'] }}</span>
                            @endif
                            <span><i class="fa-solid fa-indian-rupee-sign me-1"></i>Min Order: ₹{{ number_format((float) ($companyInfo['min_order'] ?? 0), 0) }}</span>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ url('seller/product/add') }}" class="btn btn-light btn-sm fw-semibold px-3">
                        <i class="fa-solid fa-plus me-1 text-primary"></i>Add Product
                    </a>
                    <a href="{{ route('order.list') }}" class="btn btn-outline-light btn-sm fw-semibold px-3">
                        <i class="fa-solid fa-boxes-stacked me-1"></i>Manage Orders
                    </a>
                    <a href="{{ url('seller/profile') }}" class="btn btn-outline-light btn-sm fw-semibold px-3">
                        <i class="fa-solid fa-building me-1"></i>Profile
                    </a>
                </div>
            </div>
        </div>

        <!-- 2. Urgent Action Alert (If pending acceptance or dispatch docs) -->
        @if(($ord['order_received'] ?? 0) > 0 || ($ord['pending_dispatch_docs'] ?? 0) > 0 || $openReturns > 0)
            <div class="alert alert-warning border-0 shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4" style="border-left: 4px solid #f59e0b !important;">
                <div class="small text-dark">
                    <i class="fa-solid fa-triangle-exclamation text-warning me-2"></i>
                    <strong>Attention Needed:</strong>
                    @if(($ord['order_received'] ?? 0) > 0)
                        <span class="me-3"><strong>{{ $ord['order_received'] }}</strong> order(s) awaiting confirmation</span>
                    @endif
                    @if(($ord['pending_dispatch_docs'] ?? 0) > 0)
                        <span class="me-3"><strong>{{ $ord['pending_dispatch_docs'] }}</strong> processing/dispatch order(s) missing Invoice/LR</span>
                    @endif
                    @if($openReturns > 0)
                        <span><strong>{{ $openReturns }}</strong> open return request(s)</span>
                    @endif
                </div>
                <a href="{{ route('order.list', ['status' => ($ord['order_received'] ?? 0) > 0 ? 'Order Received' : 'Order Processing']) }}" class="btn btn-warning btn-sm fw-semibold">
                    Take Action
                </a>
            </div>
        @endif

        <!-- 3. Primary KPI Row (Sales, Orders, Catalogue, Payouts) -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card sd-kpi-card h-100 border-start border-4 border-success">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase">Total Paid Revenue</div>
                                <h3 class="mb-0 fw-bold text-dark mt-1">₹{{ number_format((float) ($ord['total_revenue'] ?? 0), 2) }}</h3>
                            </div>
                            <div class="sd-kpi-icon bg-success bg-opacity-10 text-success">
                                <i class="fa-solid fa-indian-rupee-sign"></i>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between small text-muted pt-2 border-top">
                            <span>This Month: <strong class="text-success">₹{{ number_format((float) ($ord['month_revenue'] ?? 0), 0) }}</strong></span>
                            <span>Today: <strong>₹{{ number_format((float) ($ord['today_revenue'] ?? 0), 0) }}</strong></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card sd-kpi-card h-100 border-start border-4 border-primary">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase">Total Paid Orders</div>
                                <h3 class="mb-0 fw-bold text-dark mt-1">{{ number_format((int) ($ord['total_orders'] ?? 0)) }}</h3>
                            </div>
                            <div class="sd-kpi-icon bg-primary bg-opacity-10 text-primary">
                                <i class="fa-solid fa-cart-shopping"></i>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between small text-muted pt-2 border-top">
                            <span>Avg Order: <strong class="text-primary">₹{{ number_format((float) ($ord['avg_order_value'] ?? 0), 0) }}</strong></span>
                            <span>This Month: <strong>{{ (int) ($ord['month_orders'] ?? 0) }}</strong></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card sd-kpi-card h-100 border-start border-4 border-warning">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase">Pending Dispatch / Action</div>
                                <h3 class="mb-0 fw-bold text-dark mt-1">{{ (int) ($ord['order_received'] ?? 0) + (int) ($ord['order_processing'] ?? 0) }}</h3>
                            </div>
                            <div class="sd-kpi-icon bg-warning bg-opacity-10 text-warning">
                                <i class="fa-solid fa-truck-fast"></i>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between small text-muted pt-2 border-top">
                            <span>New: <strong class="text-danger">{{ (int) ($ord['order_received'] ?? 0) }}</strong></span>
                            <span>Processing: <strong class="text-info">{{ (int) ($ord['order_processing'] ?? 0) }}</strong></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card sd-kpi-card h-100 border-start border-4 border-info">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase">Catalogue &amp; SKUs</div>
                                <h3 class="mb-0 fw-bold text-dark mt-1">{{ number_format((int) ($cat['products_total'] ?? 0)) }} <small class="fs-6 fw-normal text-muted">Products</small></h3>
                            </div>
                            <div class="sd-kpi-icon bg-info bg-opacity-10 text-info">
                                <i class="fa-solid fa-boxes-packing"></i>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between small text-muted pt-2 border-top">
                            <span>Live: <strong class="text-success">{{ (int) ($cat['products_approved'] ?? 0) }}</strong></span>
                            <span>SKUs: <strong>{{ number_format((int) ($cat['sku_count'] ?? 0)) }}</strong></span>
                            <span>Brands: <strong>{{ (int) ($cat['brands_total'] ?? 0) }}</strong></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Order Pipeline Breakdown (Matches Streamlined Seller Statuses) -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-diagram-project text-primary me-2"></i>Order Fulfilment Pipeline</h6>
                <div class="d-flex gap-2 small">
                    @if(($ord['cancelled_rejected'] ?? 0) > 0)
                        <span class="badge bg-light text-secondary border">Cancelled/Rejected: {{ $ord['cancelled_rejected'] }}</span>
                    @endif
                    <a href="{{ route('order.list') }}" class="text-decoration-none fw-semibold">View All Orders <i class="fa-solid fa-arrow-right ms-1"></i></a>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6 col-lg-3">
                        <a href="{{ route('order.list', ['status' => 'Order Received']) }}" class="sd-pipeline-tile">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-semibold text-secondary">Order Received</span>
                                <i class="fa-solid fa-bell text-warning"></i>
                            </div>
                            <div class="fs-3 fw-bold text-dark">{{ (int) ($ord['order_received'] ?? 0) }}</div>
                            <small class="text-muted">Awaiting confirmation</small>
                        </a>
                    </div>
                    <div class="col-6 col-lg-3">
                        <a href="{{ route('order.list', ['status' => 'Order Processing']) }}" class="sd-pipeline-tile">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-semibold text-secondary">Order Processing</span>
                                <i class="fa-solid fa-gears text-info"></i>
                            </div>
                            <div class="fs-3 fw-bold text-dark">{{ (int) ($ord['order_processing'] ?? 0) }}</div>
                            <small class="text-muted">Preparing for dispatch</small>
                        </a>
                    </div>
                    <div class="col-6 col-lg-3">
                        <a href="{{ route('order.list', ['status' => 'Out For Delivery']) }}" class="sd-pipeline-tile">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-semibold text-secondary">Out For Delivery</span>
                                <i class="fa-solid fa-truck-ramp-box" style="color: #6f42c1;"></i>
                            </div>
                            <div class="fs-3 fw-bold text-dark">{{ (int) ($ord['out_for_delivery'] ?? 0) }}</div>
                            <small class="text-muted">Dispatched via transport</small>
                        </a>
                    </div>
                    <div class="col-6 col-lg-3">
                        <a href="{{ route('order.list', ['status' => 'Successfully Delivered']) }}" class="sd-pipeline-tile">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-semibold text-secondary">Successfully Delivered</span>
                                <i class="fa-solid fa-circle-check text-success"></i>
                            </div>
                            <div class="fs-3 fw-bold text-dark">{{ (int) ($ord['delivered'] ?? 0) }}</div>
                            <small class="text-muted">Completed &amp; settled</small>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. 21-Day Payout & Return Overview -->
        @if($payoutStats)
        <div class="card border-0 shadow-sm mb-4" style="border-left: 5px solid #198754 !important;">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div>
                        <h6 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-money-bill-trend-up text-success me-2"></i>21-Day Payout &amp; Return Overview</h6>
                        <small class="text-muted">Payouts mature 21 days from factory dispatch. Bank: <strong>{{ !empty($mkt['has_bank']) ? $mkt['bank_label'] : 'Not linked yet' }}</strong></small>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('seller.invoices.index') }}" class="btn btn-outline-primary btn-sm">Invoices Hub</a>
                        <a href="{{ route('seller.finance.settlements') }}" class="btn btn-success btn-sm">View Payout Schedule</a>
                        <a href="{{ route('seller.returns.index') }}" class="btn btn-outline-danger btn-sm">
                            Return Requests @if($openReturns > 0)<span class="badge bg-danger ms-1">{{ $openReturns }}</span>@endif
                        </a>
                    </div>
                </div>
                <div class="row g-3 text-center">
                    <div class="col-6 col-md">
                        <div class="p-2 rounded bg-light h-100">
                            <small class="text-muted d-block">Awaiting Dispatch</small>
                            <strong class="fs-5 text-secondary">₹{{ number_format($payoutStats['awaiting_dispatch'] ?? 0, 2) }}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-md">
                        <div class="p-2 rounded bg-light h-100">
                            <small class="text-muted d-block">In 21-Day Window</small>
                            <strong class="fs-5 text-warning">₹{{ number_format($payoutStats['in_21_day_window'] ?? 0, 2) }}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-md">
                        <div class="p-2 rounded bg-light h-100">
                            <small class="text-muted d-block">Ready for Payout</small>
                            <strong class="fs-5 text-info">₹{{ number_format($payoutStats['ready_for_payout'] ?? 0, 2) }}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-md">
                        <div class="p-2 rounded bg-light h-100">
                            <small class="text-muted d-block">Total Paid Out</small>
                            <strong class="fs-5 text-success">₹{{ number_format($payoutStats['total_disbursed'] ?? 0, 2) }}</strong>
                        </div>
                    </div>
                    <div class="col-12 col-md">
                        <div class="p-2 rounded bg-light h-100">
                            <small class="text-muted d-block">Next Payout Date</small>
                            <strong class="fs-6 text-dark">{{ $payoutStats['next_payout_date'] ?? 'Dispatch to start' }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- 6. Operational Workspace: Recent Orders + Catalogue/Top Products/Shortcuts -->
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-receipt text-primary me-2"></i>Recent Paid Orders</h6>
                        <a href="{{ route('order.list') }}" class="btn btn-sm btn-outline-primary">All Orders</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Order # &amp; Date</th>
                                        <th>Buyer</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Invoice / LR</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse(($ord['recent_orders'] ?? []) as $rOrd)
                                        @php
                                            $bBadge = match ($rOrd['bucket']) {
                                                'order_received'   => 'bg-warning text-dark',
                                                'order_processing' => 'bg-info text-dark',
                                                'out_for_delivery' => 'bg-primary',
                                                'delivered'        => 'bg-success',
                                                'cancelled'        => 'bg-danger',
                                                default            => 'bg-secondary',
                                            };
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-dark">#{{ $rOrd['orderno'] }}</div>
                                                <small class="text-muted">{{ $rOrd['created_ist'] }}</small>
                                            </td>
                                            <td>
                                                <div class="fw-semibold">{{ $rOrd['buyer_name'] }}</div>
                                                @if(!empty($rOrd['buyer_city']))
                                                    <small class="text-muted">{{ $rOrd['buyer_city'] }}</small>
                                                @endif
                                            </td>
                                            <td class="fw-bold">₹{{ number_format((float) $rOrd['grandtotal'], 2) }}</td>
                                            <td><span class="badge {{ $bBadge }}">{{ $rOrd['status_label'] }}</span></td>
                                            <td>
                                                @if(!empty($rOrd['has_invoice']))
                                                    <span class="badge bg-success-subtle text-success border border-success">Inv: {{ $rOrd['invoice_no'] }}</span>
                                                @else
                                                    <span class="badge bg-light text-muted border">No Inv yet</span>
                                                @endif
                                                @if(!empty($rOrd['lr_no']))
                                                    <small class="d-block text-muted">LR: {{ $rOrd['lr_no'] }}</small>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route('order.detail', $rOrd['orderno']) }}" class="btn btn-sm btn-primary">
                                                    <i class="fa-regular fa-eye me-1"></i>View
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center py-5 text-muted">
                                                No paid orders recorded yet. New buyer orders will appear here in real time.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Top Selling Products -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-fire text-danger me-2"></i>Top Ordered Products</h6>
                        <a href="{{ url('seller/product') }}" class="small text-decoration-none">Catalogue</a>
                    </div>
                    <div class="card-body">
                        @forelse(($ord['top_products'] ?? []) as $tp)
                            <div class="d-flex justify-content-between align-items-center py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                                <div class="me-2 text-truncate">
                                    <div class="fw-semibold text-dark text-truncate">{{ $tp['name'] }}</div>
                                    <small class="text-muted">{{ $tp['units'] }} pack(s) &bull; {{ $tp['order_count'] }} order(s)</small>
                                </div>
                                <strong class="text-success text-nowrap">₹{{ number_format((float) $tp['value'], 0) }}</strong>
                            </div>
                        @empty
                            <div class="text-muted small text-center py-3">Top product insights appear once orders are placed.</div>
                        @endforelse
                    </div>
                </div>

                <!-- Store Health & Marketing Figures -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-shield-halved text-success me-2"></i>Catalogue &amp; Account Health</h6>
                    </div>
                    <div class="card-body small">
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Approved Products</span>
                            <strong class="text-success">{{ (int) ($cat['products_approved'] ?? 0) }} / {{ (int) ($cat['products_total'] ?? 0) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Pending Approval / Fixes</span>
                            <strong class="{{ ((int) ($cat['products_needs_fix'] ?? 0)) > 0 ? 'text-danger' : 'text-dark' }}">
                                {{ (int) ($cat['products_pending'] ?? 0) }} pending &bull; {{ (int) ($cat['products_needs_fix'] ?? 0) }} fix
                            </strong>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Brands (Approved / Total)</span>
                            <strong>{{ (int) ($cat['brands_approved'] ?? 0) }} / {{ (int) ($cat['brands_total'] ?? 0) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Active Coupons / Ads</span>
                            <strong>{{ (int) ($mkt['active_coupons'] ?? 0) }} coupon(s) &bull; {{ (int) ($mkt['active_ads'] ?? 0) }} ad(s)</strong>
                        </div>
                        <div class="d-flex justify-content-between pt-2">
                            <span class="text-muted">Payout Bank Account</span>
                            @if(!empty($mkt['has_bank']))
                                <span class="badge bg-success">{{ $mkt['bank_label'] }}</span>
                            @else
                                <a href="{{ url('seller/bank-detail') }}" class="badge bg-danger text-decoration-none">Add Bank Account</a>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Seller Quick Shortcuts -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-bolt text-warning me-2"></i>Seller Shortcuts</h6>
                    </div>
                    <div class="card-body">
                        <a href="{{ url('seller/product/add') }}" class="sd-shortcut-item">
                            <span><i class="fa-solid fa-plus-circle text-primary me-2"></i>Create New Product</span>
                            <i class="fa-solid fa-chevron-right small text-muted"></i>
                        </a>
                        <a href="{{ route('seller.category-pricing.index') }}" class="sd-shortcut-item">
                            <span><i class="fa-solid fa-tags text-warning me-2"></i>Category Pricing &amp; Offers</span>
                            <i class="fa-solid fa-chevron-right small text-muted"></i>
                        </a>
                        <a href="{{ route('seller.invoices.index') }}" class="sd-shortcut-item">
                            <span><i class="fa-solid fa-file-invoice text-info me-2"></i>Invoices &amp; Statements Hub</span>
                            <i class="fa-solid fa-chevron-right small text-muted"></i>
                        </a>
                        <a href="{{ url('seller/coupon') }}" class="sd-shortcut-item mb-0">
                            <span><i class="fa-solid fa-ticket-simple text-success me-2"></i>Manage Seller Coupons</span>
                            <i class="fa-solid fa-chevron-right small text-muted"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        @if(auth()->check() && auth()->user()->isAdmin())
        @php
            $dashCreditCount = \DB::table('wallet')->where('credit', '>', 0)->count();
            $dashCreditSum = (float) \DB::table('wallet')->where('credit', '>', 0)->sum('credit');
            $dashPendingEligible = \DB::table('order_status as os')
                ->join('transections as t', 'os.order_no', '=', 't.order_no')
                ->join('order_tracks as ot', 'os.order_no', '=', 'ot.orderno')
                ->join('orders as o', 'os.order_no', '=', 'o.orderno')
                ->where('os.status', 'delivered')
                ->where('t.status', 'success')
                ->where('ot.status', '1')
                ->whereNotExists(function ($query) {
                    $query->select(\DB::raw(1))
                          ->from('wallet')
                          ->whereColumn('wallet.orderno', 'os.order_no');
                })
                ->count();
        @endphp
        <!-- Admin Operations Row (Admin Users Only) -->
        <div class="row g-4 mb-4">
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm h-100 border-start border-success border-4">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                <i class="fas fa-receipt text-success fs-5"></i>
                            </div>
                            <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-2 rounded-pill">
                                ₹{{ number_format($dashCreditSum, 2) }}
                            </span>
                        </div>
                        <h6 class="card-title fw-bold">Generate Credit Notes</h6>
                        <p class="card-text text-muted small mb-3">
                            {{ $dashCreditCount }} credit notes issued.
                            @if($dashPendingEligible > 0)
                                <span class="text-danger fw-bold">{{ $dashPendingEligible }} delivered order(s) awaiting settlement.</span>
                            @else
                                <span class="text-success">All delivered orders settled.</span>
                            @endif
                        </p>
                        <div class="d-flex gap-2">
                            <a href="{{ route('admin.creditnotes.index') }}" class="btn btn-success btn-sm flex-fill">Generate &amp; View</a>
                            <a href="{{ url('/admin/wallets') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-sliders-h"></i></a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm h-100 border-start border-primary border-4">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                <i class="fas fa-shield-halved text-primary fs-5"></i>
                            </div>
                            <span class="badge bg-primary bg-opacity-10 text-primary fw-bold px-3 py-2 rounded-pill">Admin Console</span>
                        </div>
                        <h6 class="card-title fw-bold">Filament Admin Panel</h6>
                        <p class="card-text text-muted small mb-3">Manage products, categories, reviews, commission trees, and full database resources.</p>
                        <a href="{{ url('/admin') }}" class="btn btn-primary btn-sm">Open Admin Panel</a>
                    </div>
                </div>
            </div>
        </div>
        @endif

        @if($sellerPendingOrders->count() > 0)
            <!-- Modal: Unread Pending Orders Popup on Login -->
            <div class="modal fade" id="unreadOrdersModal" tabindex="-1" aria-labelledby="unreadOrdersModalLabel" aria-hidden="true" data-bs-backdrop="static">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content shadow-lg border-0">
                        <div class="modal-header bg-warning text-dark py-3">
                            <h5 class="modal-title fw-bold" id="unreadOrdersModalLabel">
                                <i class="fas fa-bell me-2"></i>
                                Action Required: {{ $sellerPendingOrders->count() }} Unread Pending Order(s)
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="alert alert-warning mb-3">
                                <strong><i class="fas fa-clock me-1"></i> 72-Hour Response Policy:</strong> You have 3 days from order placement to <strong>Accept</strong> or <strong>Reject</strong> incoming orders. Expired orders are automatically cancelled.
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Order #</th>
                                            <th>Placed On</th>
                                            <th>Amount</th>
                                            <th>Time Remaining</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($sellerPendingOrders as $pOrder)
                                            @php
                                                $created = \Carbon\Carbon::parse($pOrder->created_at);
                                                $deadline = $created->copy()->addHours(72);
                                                $hoursLeft = max(0, round(now()->diffInHours($deadline, false)));
                                            @endphp
                                            <tr>
                                                <td><strong>#{{ $pOrder->orderno }}</strong></td>
                                                <td>{{ \App\Helper\Helper::formatIndianDateTime($pOrder->created_at, 'd M, h:i A') }}</td>
                                                <td><strong class="text-success">₹{{ number_format((float) $pOrder->grandtotal, 2) }}</strong></td>
                                                <td>
                                                    @if(now()->greaterThan($deadline))
                                                        <span class="badge bg-danger">Expired</span>
                                                    @else
                                                        <span class="badge bg-warning text-dark font-monospace">⏱️ ~{{ $hoursLeft }}h left</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <a href="{{ route('order.detail', $pOrder->orderno) }}" class="btn btn-sm btn-primary">
                                                        Review Order
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="modal-footer bg-light py-2">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Acknowledge &amp; Close</button>
                            <a href="{{ route('order.list', ['status' => 'Order Received']) }}" class="btn btn-warning">View Pending Orders</a>
                        </div>
                    </div>
                </div>
            </div>

            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const unreadModal = new bootstrap.Modal(document.getElementById('unreadOrdersModal'));
                    unreadModal.show();
                });
            </script>
        @endif

    </div>
</div>
@endsection
