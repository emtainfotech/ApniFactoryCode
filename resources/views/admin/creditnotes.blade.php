@extends('layout')
@section('title', $title)
@section('content')
<div class="page-wrapper">
    <div class="page-content">

        <!-- Breadcrumb -->
        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="breadcrumb-title pe-3">Admin</div>
            <div class="ps-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item"><a href="{{ url('seller/dashboard') }}"><i class="bx bx-home-alt"></i> Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
                    </ol>
                </nav>
            </div>
            <div class="ms-auto d-flex gap-2">
                <form action="{{ route('admin.creditnotes.generate') }}" method="POST" onsubmit="return confirm('Issue Commission Tax Invoices & Settlements for all delivered orders awaiting settlement?');">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="fa-solid fa-bolt me-1"></i> ⚡ Issue Commission Invoices &amp; Settlements
                    </button>
                </form>
                <a href="{{ url('/admin/wallets') }}" class="btn btn-outline-primary" target="_blank">
                    <i class="fa-solid fa-sliders me-1"></i> Filament Panel
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success border-0 bg-success alert-dismissible fade show py-2">
                <div class="d-flex align-items-center">
                    <div class="font-35 text-white"><i class="bx bxs-check-circle"></i></div>
                    <div class="ms-3">
                        <h6 class="mb-0 text-white">Success</h6>
                        <div class="text-white">{{ session('success') }}</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('info'))
            <div class="alert alert-info border-0 bg-info alert-dismissible fade show py-2">
                <div class="d-flex align-items-center">
                    <div class="font-35 text-white"><i class="bx bxs-info-circle"></i></div>
                    <div class="ms-3">
                        <h6 class="mb-0 text-white">Notice</h6>
                        <div class="text-white">{{ session('info') }}</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Summary Metric Cards -->
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-4">
            <div class="col">
                <div class="card radius-10 border-start border-0 border-3 border-success mb-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-0 text-secondary">Total Credit Notes</p>
                                <h4 class="my-1 text-success">{{ $totalCreditsCount }}</h4>
                                <p class="mb-0 font-13 text-muted">Issued Settlements</p>
                            </div>
                            <div class="widgets-icons-2 rounded-circle bg-gradient-ohhappiness text-white ms-auto">
                                <i class="fa-solid fa-receipt"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-0 border-3 border-info mb-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-0 text-secondary">Total Credited Value</p>
                                <h4 class="my-1 text-info">₹{{ number_format($totalCreditedAmount, 2) }}</h4>
                                <p class="mb-0 font-13 text-muted">Net Seller Payouts</p>
                            </div>
                            <div class="widgets-icons-2 rounded-circle bg-gradient-scooter text-white ms-auto">
                                <i class="fa-solid fa-wallet"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-0 border-3 border-primary mb-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-0 text-secondary">Platform Commissions</p>
                                <h4 class="my-1 text-primary">₹{{ number_format($totalCommissionDeducted, 2) }}</h4>
                                <p class="mb-0 font-13 text-muted">Retained Fee</p>
                            </div>
                            <div class="widgets-icons-2 rounded-circle bg-gradient-deepblue text-white ms-auto">
                                <i class="fa-solid fa-percent"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card radius-10 border-start border-0 border-3 border-warning mb-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-0 text-secondary">Pending Delivered Orders</p>
                                <h4 class="my-1 text-warning">{{ $pendingEligibleCount }}</h4>
                                <p class="mb-0 font-13 text-muted">Awaiting Settlement</p>
                            </div>
                            <div class="widgets-icons-2 rounded-circle bg-gradient-blooker text-white ms-auto">
                                <i class="fa-solid fa-clock"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Table Card -->
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <h5 class="card-title mb-0 fw-bold">All Commission Tax Invoices &amp; Seller Settlements</h5>
                    <form method="GET" action="{{ route('admin.creditnotes.index') }}" class="d-flex gap-2">
                        <input type="text" name="seller" class="form-control form-control-sm" placeholder="Search Order No / Seller..." value="{{ request('seller') }}" style="min-width: 220px;">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
                        @if(request('seller'))
                            <a href="{{ route('admin.creditnotes.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-xmark"></i></a>
                        @endif
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Order No</th>
                                <th>Seller / Company</th>
                                <th>Order Value</th>
                                <th>Commission</th>
                                <th>Credited</th>
                                <th>Balance</th>
                                <th>Note</th>
                                <th>Source</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($list as $key => $item)
                                <tr>
                                    <td>{{ $list->firstItem() + $key }}</td>
                                    <td>
                                        <span class="small text-muted">{{ date("d-m-Y H:i", strtotime($item->created_at)) }}</span>
                                    </td>
                                    <td>
                                        <span class="fw-bold font-monospace">#{{ $item->orderno }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-bold">{{ $item->seller_name ?? 'N/A' }}</div>
                                        @if(!empty($item->company_name))
                                            <div class="small text-muted">{{ $item->company_name }}</div>
                                        @endif
                                    </td>
                                    <td>₹{{ number_format((float)$item->value, 2) }}</td>
                                    <td class="text-danger">-₹{{ number_format((float)$item->commission, 2) }}</td>
                                    <td>
                                        <span class="badge bg-success font-monospace px-2 py-1">
                                            ₹{{ number_format((float)$item->credit, 2) }}
                                        </span>
                                    </td>
                                    <td class="fw-bold text-primary">₹{{ number_format((float)$item->balance, 2) }}</td>
                                    <td style="max-width: 180px;">
                                        <span class="d-inline-block text-truncate small" style="max-width: 160px;" title="{{ $item->msg }}">
                                            {{ $item->msg ?: '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">{{ strtoupper($item->addby ?? 'SYSTEM') }}</span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editNoteModal{{ $item->id }}" title="Edit Note">
                                                <i class="fa-solid fa-pencil"></i>
                                            </button>
                                            <a class="btn btn-outline-primary" href="{{ route('creditnotes.detail', $item->id) }}" title="View Details">
                                                <i class="fa-regular fa-eye"></i>
                                            </a>
                                            <a class="btn btn-outline-success" href="{{ route('invoice.pdf', $item->id) }}" target="_blank" title="Download PDF">
                                                <i class="fa-solid fa-file-pdf"></i>
                                            </a>
                                        </div>

                                        <!-- Edit Note Modal -->
                                        <div class="modal fade text-start" id="editNoteModal{{ $item->id }}" tabindex="-1" aria-labelledby="editNoteModalLabel{{ $item->id }}" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <form method="POST" action="{{ route('admin.creditnotes.update-note', $item->id) }}">
                                                    @csrf
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title" id="editNoteModalLabel{{ $item->id }}">Edit Transaction Note (#{{ $item->orderno }})</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">Transaction Note</label>
                                                                <textarea name="msg" class="form-control" rows="5" required>{{ $item->msg }}</textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-primary">Save Note</button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center py-4 text-muted">
                                        <i class="fa-solid fa-receipt fa-2x mb-2 d-block text-secondary"></i>
                                        No credit notes found. Click <strong>"⚡ Generate Credit Notes Now"</strong> above to settle delivered orders.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $list->links() }}
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
