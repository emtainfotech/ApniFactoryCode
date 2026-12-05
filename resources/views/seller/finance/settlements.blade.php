@extends('layout')
@section('title', 'My Settlements & Payouts — 21-Day Payout Schedule')
@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="page-breadcrumb d-none d-sm-flex align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center">
                <div class="breadcrumb-title pe-3">Seller Finance</div>
                <div class="ps-3">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 p-0">
                            <li class="breadcrumb-item"><a href="{{ url('seller/dashboard') }}"><i class="bx bx-home-alt"></i></a></li>
                            <li class="breadcrumb-item active" aria-current="page">My Settlements &amp; Payouts (21-Day Schedule)</li>
                        </ol>
                    </nav>
                </div>
            </div>
            @if(!empty($summary['next_payout_date']))
                <span class="badge bg-info text-dark fs-6 px-3 py-2">
                    <i class="bx bx-calendar me-1"></i> Next Upcoming Payout: {{ $summary['next_payout_date'] }}
                </span>
            @endif
        </div>

        <!-- Policy Explainer Banner -->
        <div class="card border-0 shadow-sm mb-3" style="background: linear-gradient(90deg, #fff5f5 0%, #ffffff 100%); border-left: 4px solid #c62828 !important;">
            <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <h6 class="mb-1 text-danger fw-bold"><i class="bx bx-time-five me-1"></i> Apni Factory 21-Day Dispatch-to-Payout Cycle</h6>
                    <p class="mb-0 text-muted small">
                        Your <strong>21-day payout countdown begins on the exact date you dispatch the order</strong> from your factory/warehouse.
                        Payments mature on <strong>Day 21 (Dispatch Date + 21 Days)</strong> unless an open return holds the disputed item amount.
                    </p>
                </div>
                <div class="text-end">
                    @if(!empty($bankSnapshot))
                        <div class="small fw-bold text-dark"><i class="bx bx-building-house me-1"></i> Payout Bank: {{ $bankSnapshot['bankname'] }}</div>
                        <small class="text-muted">{{ $bankSnapshot['account_mask'] }} • IFSC {{ $bankSnapshot['ifsc'] }}</small>
                    @else
                        <a href="{{ url('seller/bank-detail') }}" class="btn btn-sm btn-outline-danger">Add Bank Details for Payout</a>
                    @endif
                </div>
            </div>
        </div>

        <!-- KPI Metric Cards -->
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-3 mb-3">
            <div class="col">
                <div class="card radius-10 border-start border-0 border-4 border-secondary h-100">
                    <div class="card-body">
                        <p class="mb-1 text-secondary small">Awaiting Dispatch</p>
                        <h4 class="my-1">₹{{ number_format($summary['awaiting_dispatch'] ?? 0, 2) }}</h4>
                        <small class="text-muted">Dispatch order to start 21d</small>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-0 border-4 border-warning h-100">
                    <div class="card-body">
                        <p class="mb-1 text-secondary small">In 21-Day Window</p>
                        <h4 class="my-1 text-warning">₹{{ number_format($summary['in_21_day_window'] ?? 0, 2) }}</h4>
                        <small class="text-muted">Dispatched &amp; counting down</small>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-0 border-4 border-info h-100">
                    <div class="card-body">
                        <p class="mb-1 text-secondary small">Ready for Payout</p>
                        <h4 class="my-1 text-info">₹{{ number_format($summary['ready_for_payout'] ?? 0, 2) }}</h4>
                        <small class="text-muted">Completed 21 days</small>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-0 border-4 border-danger h-100">
                    <div class="card-body">
                        <p class="mb-1 text-secondary small">Return Hold / Deducted</p>
                        <h4 class="my-1 text-danger">₹{{ number_format($summary['return_held_or_deducted'] ?? 0, 2) }}</h4>
                        <small class="text-muted">Affected return adjustments</small>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-0 border-4 border-success h-100">
                    <div class="card-body">
                        <p class="mb-1 text-secondary small">Total Paid Out</p>
                        <h4 class="my-1 text-success">₹{{ number_format($summary['total_disbursed'] ?? 0, 2) }}</h4>
                        <small class="text-muted">Credited to your bank</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Settlements Table -->
        <div class="card">
            <div class="card-header bg-transparent d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="mb-0"><i class="bx bx-money me-1"></i> Order-Wise Payment Release Schedule</h6>
                <div class="btn-group btn-group-sm">
                    <a href="{{ route('seller.finance.settlements') }}" class="btn {{ !request('status') ? 'btn-dark' : 'btn-outline-secondary' }}">All</a>
                    <a href="{{ route('seller.finance.settlements', ['status' => 'on_hold']) }}" class="btn {{ request('status') === 'on_hold' ? 'btn-warning' : 'btn-outline-secondary' }}">In 21-Day Window</a>
                    <a href="{{ route('seller.finance.settlements', ['status' => 'eligible']) }}" class="btn {{ request('status') === 'eligible' ? 'btn-info' : 'btn-outline-secondary' }}">Ready</a>
                    <a href="{{ route('seller.finance.settlements', ['status' => 'completed']) }}" class="btn {{ request('status') === 'completed' ? 'btn-success' : 'btn-outline-secondary' }}">Paid</a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle mb-0 table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Order # / Ref</th>
                                <th>Dispatch Date</th>
                                <th>21-Day Countdown</th>
                                <th>Expected Payment Date</th>
                                <th>Order Value / Fees</th>
                                <th>Return Impact</th>
                                <th>Net Payable</th>
                                <th>Status &amp; UTR</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($settlements as $st)
                                @php $m = $st->payout_window_metrics; @endphp
                                <tr>
                                    <td>
                                        <div class="fw-bold">#{{ $st->order?->orderno ?? $st->order_id }}</div>
                                        <small class="font-monospace text-primary">{{ $st->settlement_ref }}</small>
                                    </td>
                                    <td>
                                        @if($st->dispatched_at)
                                            <div class="fw-semibold">{{ $st->dispatched_at->format('d M Y') }}</div>
                                            <small class="text-muted">{{ $st->dispatched_at->format('h:i A') }}</small>
                                        @else
                                            <span class="badge bg-secondary">Not Dispatched</span>
                                        @endif
                                    </td>
                                    <td style="min-width: 210px;">
                                        @if($st->isCompleted())
                                            <span class="badge bg-success"><i class="bx bx-check-double"></i> Paid on {{ $st->processed_at?->format('d M Y') ?? '-' }}</span>
                                        @elseif($m['is_dispatched'])
                                            <div class="d-flex justify-content-between small fw-semibold mb-1">
                                                <span>Day {{ $m['days_elapsed'] }} of 21</span>
                                                <span class="{{ $m['is_matured'] ? 'text-success' : 'text-primary' }}">
                                                    {{ $m['days_remaining'] > 0 ? "{$m['days_remaining']} days left" : 'Window Complete' }}
                                                </span>
                                            </div>
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar {{ $st->has_active_return ? 'bg-danger' : ($m['is_matured'] ? 'bg-info' : 'bg-success') }}"
                                                     style="width: {{ $m['progress_percent'] }}%"></div>
                                            </div>
                                        @else
                                            <small class="text-muted">21-day timer starts once dispatched</small>
                                        @endif
                                    </td>
                                    <td>
                                        @if($st->payout_due_at)
                                            <div class="fw-bold text-dark fs-6">{{ $st->payout_due_at->format('d M Y') }}</div>
                                            <small class="text-muted">21 days from dispatch</small>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div>Gross: <strong>₹{{ number_format($st->gross_order_amount, 2) }}</strong></div>
                                        <small class="text-danger">-₹{{ number_format($st->total_platform_deduction, 2) }} fees</small>
                                    </td>
                                    <td>
                                        @if(($st->disputed_hold_amount ?? 0) > 0)
                                            <span class="badge bg-warning text-dark d-block mb-1">Hold: ₹{{ number_format($st->disputed_hold_amount, 2) }}</span>
                                        @endif
                                        @if(($st->approved_return_deduction ?? 0) > 0)
                                            <span class="badge bg-danger d-block">Adjusted: -₹{{ number_format($st->approved_return_deduction, 2) }}</span>
                                        @endif
                                        @if(($st->disputed_hold_amount ?? 0) <= 0 && ($st->approved_return_deduction ?? 0) <= 0)
                                            <span class="text-muted small">Clear</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-bold text-success fs-6">₹{{ number_format($st->effectivePayable(), 2) }}</div>
                                    </td>
                                    <td>
                                        @if($st->settlement_status === 'completed')
                                            <span class="badge bg-success">Paid Out</span>
                                            <small class="d-block font-monospace text-muted">{{ $st->payout_mode }} {{ $st->payout_reference }}</small>
                                        @elseif($st->settlement_status === 'eligible')
                                            <span class="badge bg-info text-dark">Ready for Payout</span>
                                        @elseif($st->has_active_return)
                                            <span class="badge bg-danger">Return Hold</span>
                                        @elseif($st->settlement_status === 'on_hold')
                                            <span class="badge bg-warning text-dark">In 21-Day Hold</span>
                                        @else
                                            <span class="badge bg-secondary">{{ ucfirst($st->settlement_status) }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">
                                        No settlement records available yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $settlements->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
