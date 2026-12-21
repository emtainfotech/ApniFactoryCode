@extends('layout')
@section('title', 'Seller Settlements & 21-Day Payouts')
@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="page-breadcrumb d-none d-sm-flex align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center">
                <div class="breadcrumb-title pe-3">Finance &amp; Payouts</div>
                <div class="ps-3">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 p-0">
                            <li class="breadcrumb-item"><a href="{{ route('admin.finance.payments.index') }}"><i class="bx bx-home-alt"></i></a></li>
                            <li class="breadcrumb-item active" aria-current="page">Seller Settlements &amp; 21-Day Payouts</li>
                        </ol>
                    </nav>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ url('/admin/seller-settlements') }}" class="btn btn-dark btn-sm">
                    <i class="bx bx-layout me-1"></i> Filament Admin View
                </a>
                <form method="POST" action="{{ route('admin.finance.settlements.sync') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bx bx-refresh me-1"></i> Sync 21-Day Eligibility
                    </button>
                </form>
                <a href="{{ route('admin.finance.settlements.export', request()->query()) }}" class="btn btn-success btn-sm">
                    <i class="bx bx-download me-1"></i> Export CSV
                </a>
                <a href="{{ route('admin.returns.index') }}" class="btn btn-outline-danger btn-sm">
                    <i class="bx bx-undo me-1"></i> Return CRM
                </a>
            </div>
        </div>

        <div class="alert alert-info border-0 shadow-sm mb-3">
            <strong>21-Day Dispatch-Anchored Seller Settlement Policy:</strong>
            The 21-day settlement countdown starts automatically when an order is dispatched from the seller or factory
            (<code>Dispatched At + 21 Days = Expected Payout Date</code>). Active or approved returns only hold/deduct the affected return value, without blocking unrelated orders.
        </div>

        @if(session('success'))
            <div class="alert alert-success border-0 bg-success alert-dismissible fade show py-2 text-white">
                <i class="bx bxs-check-circle me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger border-0 alert-dismissible fade show py-2">
                {{ $errors->first() }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <!-- KPI Row -->
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-3 mb-3">
            <div class="col">
                <div class="card radius-10 border-start border-0 border-4 border-secondary h-100">
                    <div class="card-body">
                        <p class="mb-1 text-secondary small">Awaiting Dispatch</p>
                        <h4 class="my-1">₹{{ number_format($metrics['awaiting_dispatch_amount'] ?? 0, 2) }}</h4>
                        <small class="text-muted">Timer starts on dispatch</small>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-0 border-4 border-warning h-100">
                    <div class="card-body">
                        <p class="mb-1 text-secondary small">In 21-Day Window</p>
                        <h4 class="my-1 text-warning">₹{{ number_format($metrics['in_21_day_window_amount'] ?? 0, 2) }}</h4>
                        <small class="text-muted">Active post-dispatch cycle</small>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-0 border-4 border-info h-100">
                    <div class="card-body">
                        <p class="mb-1 text-secondary small">Ready for Payout (Day 21+)</p>
                        <h4 class="my-1 text-info">₹{{ number_format($metrics['ready_for_payout_amount'] ?? 0, 2) }}</h4>
                        <small class="text-muted">{{ $metrics['ready_for_payout_count'] ?? 0 }} settlement(s) eligible</small>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-0 border-4 border-danger h-100">
                    <div class="card-body">
                        <p class="mb-1 text-secondary small">Held on Open Returns</p>
                        <h4 class="my-1 text-danger">₹{{ number_format($metrics['return_hold_amount'] ?? 0, 2) }}</h4>
                        <small class="text-muted">Isolated return exposure</small>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-0 border-4 border-success h-100">
                    <div class="card-body">
                        <p class="mb-1 text-secondary small">Total Disbursed</p>
                        <h4 class="my-1 text-success">₹{{ number_format($metrics['completed_disbursed'] ?? 0, 2) }}</h4>
                        <small class="text-muted">{{ $metrics['completed_count'] ?? 0 }} paid (Comm: ₹{{ number_format($metrics['total_commissions'] ?? 0, 2) }})</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-3">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.finance.settlements.index') }}" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Search Ref / UTR</label>
                        <input type="text" name="search" class="form-control" placeholder="SETTLE-..., UTR..." value="{{ request('search') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">21-Day Window Stage</label>
                        <select name="window_stage" class="form-select">
                            <option value="">All Stages</option>
                            <option value="awaiting_dispatch" {{ request('window_stage') == 'awaiting_dispatch' ? 'selected' : '' }}>Awaiting Dispatch</option>
                            <option value="in_window" {{ request('window_stage') == 'in_window' ? 'selected' : '' }}>In 21-Day Window</option>
                            <option value="ready_21" {{ request('window_stage') == 'ready_21' ? 'selected' : '' }}>Matured / Ready for Payout</option>
                            <option value="return_hold" {{ request('window_stage') == 'return_hold' ? 'selected' : '' }}>Active Return Hold</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Status</label>
                        <select name="settlement_status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="on_hold" {{ request('settlement_status') == 'on_hold' ? 'selected' : '' }}>On Hold</option>
                            <option value="eligible" {{ request('settlement_status') == 'eligible' ? 'selected' : '' }}>Eligible</option>
                            <option value="processing" {{ request('settlement_status') == 'processing' ? 'selected' : '' }}>Processing</option>
                            <option value="completed" {{ request('settlement_status') == 'completed' ? 'selected' : '' }}>Completed</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary px-3"><i class="bx bx-search me-1"></i> Filter</button>
                        <a href="{{ route('admin.finance.settlements.index') }}" class="btn btn-outline-secondary px-3">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Payout Queue Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Settlement / Order</th>
                                <th>Seller &amp; Bank</th>
                                <th>Dispatch Date &amp; 21-Day Progress</th>
                                <th>Expected Payout</th>
                                <th>Gross / Fees</th>
                                <th>Return Hold / Debit</th>
                                <th>Payable After Returns</th>
                                <th>Status &amp; UTR</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($settlements as $st)
                                @php
                                    $m = $st->payout_window_metrics;
                                    $bank = $st->bank_snapshot_json;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-bold font-monospace text-primary">{{ $st->settlement_ref }}</div>
                                        <small class="text-muted d-block">Order #{{ $st->order?->orderno ?? $st->order_id }}</small>
                                        @if(!empty($st->seller_invoice_no))
                                            <small class="text-info d-block">Seller Inv: {{ $st->seller_invoice_no }}</small>
                                        @endif
                                        @if(!empty($st->commission_invoice_no))
                                            <small class="text-success d-block">Comm Inv: {{ $st->commission_invoice_no }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $st->company?->name ?? $st->seller?->name ?? ('Seller #' . $st->seller_user_id) }}</div>
                                        @if(!empty($bank))
                                            <small class="text-muted d-block">{{ $bank['bankname'] ?? 'Bank' }} • {{ $bank['account_mask'] ?? '' }} ({{ $bank['ifsc'] ?? '' }})</small>
                                        @else
                                            <small class="text-warning">Bank details not linked</small>
                                        @endif
                                    </td>
                                    <td style="min-width: 210px;">
                                        @if($m['is_dispatched'])
                                            <div class="small fw-semibold">Dispatched: {{ $st->dispatched_at->format('d M Y') }}</div>
                                            <div class="progress my-1" style="height: 6px;">
                                                <div class="progress-bar {{ $st->isCompleted() ? 'bg-success' : ($m['is_matured'] ? 'bg-info' : 'bg-warning') }}"
                                                     style="width: {{ $m['progress_percent'] }}%"></div>
                                            </div>
                                            <small class="text-muted">{{ $m['status_label'] }}</small>
                                        @else
                                            <span class="badge bg-secondary">Awaiting Dispatch</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($st->payout_due_at)
                                            <div class="fw-bold">{{ $st->payout_due_at->format('d M Y') }}</div>
                                            <small class="text-muted">{{ $m['days_remaining'] > 0 ? "{$m['days_remaining']} days left" : 'Due reached' }}</small>
                                        @else
                                            <small class="text-muted">Dispatch + 21d</small>
                                        @endif
                                    </td>
                                    <td>
                                        <div>Gross: <strong>₹{{ number_format($st->gross_order_amount, 2) }}</strong></div>
                                        <small class="text-danger">-₹{{ number_format($st->total_platform_deduction, 2) }} (Comm+GST)</small>
                                    </td>
                                    <td>
                                        @if(($st->disputed_hold_amount ?? 0) > 0 || ($st->approved_return_deduction ?? 0) > 0)
                                            @if(($st->disputed_hold_amount ?? 0) > 0)
                                                <span class="badge bg-warning text-dark d-block mb-1">Hold: ₹{{ number_format($st->disputed_hold_amount, 2) }}</span>
                                            @endif
                                            @if(($st->approved_return_deduction ?? 0) > 0)
                                                <span class="badge bg-danger d-block">Deducted: ₹{{ number_format($st->approved_return_deduction, 2) }}</span>
                                            @endif
                                        @else
                                            <span class="text-muted small">None</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-bold text-success fs-6">₹{{ number_format($st->effectivePayable(), 2) }}</div>
                                    </td>
                                    <td>
                                        @if($st->settlement_status === 'completed')
                                            <span class="badge bg-success">Paid Out</span>
                                            <small class="d-block font-monospace text-muted">{{ $st->payout_mode }}: {{ $st->payout_reference }}</small>
                                        @elseif($st->settlement_status === 'eligible')
                                            <span class="badge bg-info text-dark">Eligible (Day 21+)</span>
                                        @elseif($st->settlement_status === 'on_hold')
                                            <span class="badge bg-warning text-dark">{{ $st->has_active_return ? 'Return Hold' : '21-Day Hold' }}</span>
                                        @else
                                            <span class="badge bg-secondary">{{ ucfirst($st->settlement_status) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1 align-items-center">
                                            <a href="{{ route('settlement.statement.pdf', $st->id) }}" target="_blank" class="btn btn-sm btn-outline-danger" title="View Commission Tax Invoice & Settlement Statement PDF">
                                                <i class="bx bxs-file-pdf"></i> PDF
                                            </a>
                                            <form method="POST" action="{{ route('admin.settlements.issue-commission-invoice', $st->id) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Generate & Send Commission Invoice + Settlement Statement to Seller">
                                                    <i class="bx bx-envelope"></i>
                                                </button>
                                            </form>
                                            <button type="button" class="btn btn-sm {{ $st->settlement_status === 'eligible' ? 'btn-success' : 'btn-outline-primary' }}"
                                                    data-bs-toggle="modal" data-bs-target="#updateModal-{{ $st->id }}">
                                                <i class="bx bx-send me-1"></i> {{ $st->isCompleted() ? 'Details' : ($st->settlement_status === 'eligible' ? 'Pay Now' : 'Manage') }}
                                            </button>
                                        </div>

                                        <div class="modal fade" id="updateModal-{{ $st->id }}" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered text-start">
                                                <div class="modal-content">
                                                    <form method="POST" action="{{ route('admin.finance.settlements.update-status', $st->id) }}">
                                                        @csrf
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Manage Payout: {{ $st->settlement_ref }}</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="p-2 rounded bg-light mb-3">
                                                                <div class="d-flex justify-content-between">
                                                                    <span>Net Seller Payable (After Returns):</span>
                                                                    <strong class="text-success">₹{{ number_format($st->effectivePayable(), 2) }}</strong>
                                                                </div>
                                                                <div class="small text-muted mt-1">
                                                                    Dispatch: {{ $st->dispatched_at?->format('d M Y H:i') ?? 'Pending' }} |
                                                                    Due: {{ $st->payout_due_at?->format('d M Y') ?? 'Dispatch + 21d' }}
                                                                </div>
                                                                @if(!empty($bank))
                                                                    <div class="small text-dark mt-1">
                                                                        A/C: <strong>{{ $bank['accountholder'] ?? '' }}</strong> • {{ $bank['bankname'] ?? '' }} • {{ $bank['accountno'] ?? ($bank['account_mask'] ?? '') }} (IFSC: {{ $bank['ifsc'] ?? '' }})
                                                                    </div>
                                                                @endif
                                                            </div>

                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">Payout Status <span class="text-danger">*</span></label>
                                                                <select name="status" class="form-select" required>
                                                                    <option value="on_hold" {{ $st->settlement_status == 'on_hold' ? 'selected' : '' }}>On Hold (Waiting 21-Day Window / Return)</option>
                                                                    <option value="eligible" {{ $st->settlement_status == 'eligible' ? 'selected' : '' }}>Eligible (Ready for Payout)</option>
                                                                    <option value="processing" {{ $st->settlement_status == 'processing' ? 'selected' : '' }}>Processing</option>
                                                                    <option value="completed" {{ $st->settlement_status == 'completed' ? 'selected' : '' }}>Completed (Disbursed to Seller Bank)</option>
                                                                    <option value="cancelled" {{ $st->settlement_status == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                                                </select>
                                                            </div>
                                                            <div class="row g-2 mb-3">
                                                                <div class="col-md-5">
                                                                    <label class="form-label fw-bold">Payout Mode</label>
                                                                    <select name="payout_mode" class="form-select">
                                                                        <option value="NEFT" {{ ($st->payout_mode ?? '') == 'NEFT' ? 'selected' : '' }}>NEFT</option>
                                                                        <option value="IMPS" {{ ($st->payout_mode ?? '') == 'IMPS' ? 'selected' : '' }}>IMPS</option>
                                                                        <option value="RTGS" {{ ($st->payout_mode ?? '') == 'RTGS' ? 'selected' : '' }}>RTGS</option>
                                                                        <option value="UPI" {{ ($st->payout_mode ?? '') == 'UPI' ? 'selected' : '' }}>UPI</option>
                                                                    </select>
                                                                </div>
                                                                <div class="col-md-7">
                                                                    <label class="form-label fw-bold">Bank UTR / Reference</label>
                                                                    <input type="text" name="payout_reference" class="form-control font-monospace" placeholder="UTR-HDFC-99887766" value="{{ $st->payout_reference }}">
                                                                </div>
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="form-label fw-bold">Notes (Appended to Audit Log)</label>
                                                                <textarea name="notes" class="form-control no-nicedit" rows="3" placeholder="Optional remittance note or UTR remark..."></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                            <button type="submit" class="btn btn-success">Update / Disburse Payout</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        No seller payouts found matching your filter criteria.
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
