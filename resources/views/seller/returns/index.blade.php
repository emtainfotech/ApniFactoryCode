@extends('layout')
@section('title', 'Seller Return Management')
@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="page-breadcrumb d-none d-sm-flex align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center">
                <div class="breadcrumb-title pe-3">Orders &amp; Returns</div>
                <div class="ps-3">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item"><a href="{{ url('seller/dashboard') }}"><i class="bx bx-home-alt"></i></a></li>
                        <li class="breadcrumb-item active" aria-current="page">Return Management</li>
                    </ol>
                </div>
            </div>
            <a href="{{ route('seller.finance.settlements') }}" class="btn btn-outline-primary btn-sm">
                <i class="bx bx-calendar-check me-1"></i> View 21-Day Payout Impact
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success border-0 bg-success text-white py-2">{{ session('success') }}</div>
        @endif

        <!-- Seller KPI Row -->
        <div class="row row-cols-1 row-cols-md-4 g-3 mb-3">
            <div class="col">
                <div class="card radius-10 border-start border-4 border-primary h-100">
                    <div class="card-body">
                        <small class="text-muted">Total Return Requests</small>
                        <h4 class="my-1">{{ $summary['total'] ?? 0 }}</h4>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-4 border-warning h-100">
                    <div class="card-body">
                        <small class="text-muted">Action Required (48h SLA)</small>
                        <h4 class="my-1 text-warning">{{ $summary['action_required'] ?? 0 }}</h4>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-4 border-danger h-100">
                    <div class="card-body">
                        <small class="text-muted">Disputed by You</small>
                        <h4 class="my-1 text-danger">{{ $summary['disputed'] ?? 0 }}</h4>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-4 border-info h-100">
                    <div class="card-body">
                        <small class="text-muted">Active Return Hold Value</small>
                        <h4 class="my-1 text-info">₹{{ number_format($summary['active_hold_amt'] ?? 0, 2) }}</h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Return ID</th>
                                <th>Order #</th>
                                <th>Buyer</th>
                                <th>Products / Size / Qty</th>
                                <th>Reason &amp; Evidence</th>
                                <th>Return Amount</th>
                                <th>Response Deadline</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($returns as $rma)
                                <tr>
                                    <td>
                                        <div class="fw-bold font-monospace text-danger">{{ $rma->rma_number }}</div>
                                        <small class="text-muted">{{ strtoupper($rma->return_type) }}</small>
                                    </td>
                                    <td>#{{ $rma->orderno }}</td>
                                    <td>{{ $rma->customer?->name ?? ('Customer #' . $rma->customer_id) }}</td>
                                    <td>
                                        @foreach($rma->items->take(2) as $item)
                                            <div class="small">
                                                <strong>{{ $item->product_name }}</strong>
                                                <span class="badge bg-light text-dark">{{ $item->pack_size }}</span>
                                                × <strong>{{ $item->return_qty }}</strong>
                                            </div>
                                        @endforeach
                                        @if($rma->items->count() > 2)
                                            <small class="text-muted">+{{ $rma->items->count() - 2 }} more</small>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="small fw-semibold">{{ $rma->reason_label }}</div>
                                        <small class="text-muted">{{ $rma->evidence->count() }} attachment(s)</small>
                                    </td>
                                    <td class="fw-bold">₹{{ number_format($rma->total_return_amount, 2) }}</td>
                                    <td>
                                        @if($rma->seller_response_deadline && !$rma->isTerminal())
                                            <span class="small {{ now()->gt($rma->seller_response_deadline) ? 'text-danger fw-bold' : 'text-dark' }}">
                                                {{ $rma->seller_response_deadline->format('d M Y, H:i') }}
                                            </span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $rma->status_badge_color }}">{{ \App\Models\ReturnRequest::statusLabel($rma->status) }}</span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('seller.returns.show', $rma->id) }}" class="btn btn-sm btn-outline-primary">
                                            Review &amp; Respond
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">No return requests for your orders.</td>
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
