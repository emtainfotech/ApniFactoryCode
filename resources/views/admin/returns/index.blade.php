@extends('layout')
@section('title', 'Admin Return & Refund CRM')
@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="page-breadcrumb d-none d-sm-flex align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center">
                <div class="breadcrumb-title pe-3">Operations CRM</div>
                <div class="ps-3">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.finance.settlements.index') }}">Payouts</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Return &amp; Refund Management</li>
                    </ol>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ url('/admin/return-requests') }}" class="btn btn-dark btn-sm">
                    <i class="bx bx-layout me-1"></i> Filament Admin View
                </a>
                <a href="{{ route('admin.returns.export', request()->query()) }}" class="btn btn-success btn-sm">
                    <i class="bx bx-download me-1"></i> Export Returns CSV / Excel
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success border-0 bg-success alert-dismissible fade show py-2 text-white">
                <i class="bx bxs-check-circle me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <!-- KPI Metrics Row -->
        <div class="row row-cols-2 row-cols-md-4 row-cols-xl-8 g-2 mb-3">
            <div class="col">
                <div class="card radius-10 border-start border-4 border-primary h-100">
                    <div class="card-body p-2">
                        <small class="text-muted d-block">Total Returns</small>
                        <h5 class="mb-0 fw-bold">{{ $metrics['total_requests'] }}</h5>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-4 border-warning h-100">
                    <div class="card-body p-2">
                        <small class="text-muted d-block">Pending Review</small>
                        <h5 class="mb-0 fw-bold text-warning">{{ $metrics['pending_verification'] }}</h5>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-4 border-info h-100">
                    <div class="card-body p-2">
                        <small class="text-muted d-block">Awaiting Seller</small>
                        <h5 class="mb-0 fw-bold text-info">{{ $metrics['awaiting_seller'] }}</h5>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-4 border-danger h-100">
                    <div class="card-body p-2">
                        <small class="text-muted d-block">Seller Disputed</small>
                        <h5 class="mb-0 fw-bold text-danger">{{ $metrics['seller_disputed'] }}</h5>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-4 border-primary h-100">
                    <div class="card-body p-2">
                        <small class="text-muted d-block">In Transit / QC</small>
                        <h5 class="mb-0 fw-bold">{{ $metrics['approved_in_transit'] }}</h5>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-4 border-warning h-100">
                    <div class="card-body p-2">
                        <small class="text-muted d-block">Refunds Pending</small>
                        <h5 class="mb-0 fw-bold text-warning">{{ $metrics['refunds_pending'] }}</h5>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-4 border-success h-100">
                    <div class="card-body p-2">
                        <small class="text-muted d-block">Completed</small>
                        <h5 class="mb-0 fw-bold text-success">{{ $metrics['completed_count'] }}</h5>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-4 border-dark h-100">
                    <div class="card-body p-2">
                        <small class="text-muted d-block">Return Value</small>
                        <h5 class="mb-0 fw-bold">₹{{ number_format($metrics['total_return_value'], 0) }}</h5>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-3">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.returns.index') }}" class="row g-2">
                    <div class="col-md-3">
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="RMA ID or Order #..." value="{{ request('search') }}">
                    </div>
                    <div class="col-md-2">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All Statuses</option>
                            @foreach($statuses as $st)
                                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ \App\Models\ReturnRequest::statusLabel($st) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="reason_code" class="form-select form-select-sm">
                            <option value="">All Reasons</option>
                            @foreach($reasons as $code => $meta)
                                <option value="{{ $code }}" {{ request('reason_code') === $code ? 'selected' : '' }}>{{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="return_type" class="form-select form-select-sm">
                            <option value="">Refund &amp; Replacement</option>
                            <option value="refund" {{ request('return_type') === 'refund' ? 'selected' : '' }}>Refund</option>
                            <option value="replacement" {{ request('return_type') === 'replacement' ? 'selected' : '' }}>Replacement</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm px-3">Filter</button>
                        <a href="{{ route('admin.returns.index') }}" class="btn btn-outline-secondary btn-sm px-3">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Returns Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>RMA / Order</th>
                                <th>Buyer</th>
                                <th>Seller / Factory</th>
                                <th>Items / Size / Qty</th>
                                <th>Reason &amp; Responsibility</th>
                                <th>Return Value</th>
                                <th>Status</th>
                                <th>Requested / SLA</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($returns as $rma)
                                <tr>
                                    <td>
                                        <div class="fw-bold font-monospace text-danger">{{ $rma->rma_number }}</div>
                                        <small class="text-muted">#{{ $rma->orderno }} • {{ strtoupper($rma->return_type) }}</small>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $rma->customer?->name ?? 'Customer #' . $rma->customer_id }}</div>
                                        <small class="text-muted">{{ $rma->customer?->mobile ?? '' }}</small>
                                    </td>
                                    <td>{{ $rma->company?->name ?? $rma->seller?->name ?? ('Seller #' . $rma->seller_user_id) }}</td>
                                    <td>
                                        @foreach($rma->items->take(2) as $it)
                                            <div class="small">
                                                <strong>{{ $it->product_name }}</strong>
                                                <span class="badge bg-light text-dark">{{ $it->pack_size }}</span>
                                                × <strong>{{ $it->return_qty }}</strong>/{{ $it->ordered_qty }}
                                            </div>
                                        @endforeach
                                        @if($rma->items->count() > 2)
                                            <small class="text-primary">+{{ $rma->items->count() - 2 }} more items</small>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="small fw-semibold">{{ $rma->reason_label }}</div>
                                        <span class="badge bg-light text-secondary">{{ ucfirst($rma->responsibility_type) }} | Freight: {{ ucfirst($rma->freight_payer) }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-bold">₹{{ number_format($rma->total_return_amount, 2) }}</div>
                                        <small class="text-muted">{{ $rma->total_return_qty }} unit(s)</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $rma->status_badge_color }}">{{ \App\Models\ReturnRequest::statusLabel($rma->status) }}</span>
                                    </td>
                                    <td>
                                        <div class="small">{{ $rma->requested_at?->format('d M Y, H:i') }}</div>
                                        @if($rma->seller_response_deadline && !$rma->isTerminal())
                                            <small class="text-muted">SLA: {{ $rma->seller_response_deadline->format('d M H:i') }}</small>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.returns.show', $rma->id) }}" class="btn btn-sm btn-primary">
                                            Inspect &amp; Act
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">No return requests found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $returns->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
