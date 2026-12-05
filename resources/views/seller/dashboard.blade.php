@extends('layout')
@section('title', 'Home Page')
@section('content')
		<!--start page wrapper -->
		<div class="page-wrapper">
			<div class="page-content">

				<!--breadcrumb-->
				<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
					<div class="breadcrumb-title pe-3">Product</div>
					<div class="ps-3">
						<nav aria-label="breadcrumb">
							<ol class="breadcrumb mb-0 p-0">
								<li class="breadcrumb-item"><a href="javascript:;">Home</a>
								</li>
								<li class="breadcrumb-item active" aria-current="page">Dashboard</li>
							</ol>
						</nav>
					</div>
					<div class="ms-auto">
						 @foreach($errors->all() as $error)
						             <div class="alert alert-danger">{{ $error ?? ''  }}</div>
                                @endforeach
                          
					</div>
				</div>
				<!--end breadcrumb-->

                   
{{-- Custom CSS for this page (Add in your CSS file or in <style> tags if needed) --}}
<style>
    .dashboard-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 40px 0;
        border-bottom-left-radius: 50% 20%;
        border-bottom-right-radius: 50% 20%;
    }
    .thought-card {
        background: #fff;
        border-left: 5px solid #667eea;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    .stat-card {
        transition: transform 0.3s ease;
    }
    .stat-card:hover {
        transform: translateY(-5px);
    }
    .welcome-icon {
        font-size: 4rem;
        opacity: 0.2;
        position: absolute;
        right: 20px;
        top: 20px;
    }
</style>

<div class="dashboard-wrapper">
    <!-- Header Welcome Section -->
    <div class="dashboard-header position-relative overflow-hidden">
        <div class="container position-relative">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1 class="display-4 fw-bold mb-2" style="
    color: #dc3545;
    font-size: calc(1.475rem + 1.7vw);
">
                        Welcome, {{ Auth::user()->name }}! 🎉
                    </h1>
                    <p class="lead mb-0">
                        Successfully registered to <strong>Apni Factory</strong>. We're glad to have you on board.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end d-none d-lg-block">
                    <i class="fas fa-school welcome-icon text-white"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-5">

        @php
            $sellerPayoutStats = null;
            $openSellerReturns = 0;
            try {
                if (Auth::check() && \Illuminate\Support\Facades\Schema::hasTable('seller_settlements')) {
                    $payoutSvc = app(\App\Services\SellerPayoutService::class);
                    $payoutSvc->syncOverdueSettlements((int) Auth::id());
                    $sellerPayoutStats = $payoutSvc->getSellerSummary((int) Auth::id());
                }
                if (Auth::check() && \Illuminate\Support\Facades\Schema::hasTable('return_requests')) {
                    $openSellerReturns = \App\Models\ReturnRequest::where('seller_user_id', (int) Auth::id())
                        ->whereIn('status', [\App\Models\ReturnRequest::STATUS_REQUESTED, \App\Models\ReturnRequest::STATUS_SELLER_RESPONSE_PENDING])
                        ->count();
                }
            } catch (\Throwable $e) {}
        @endphp

        @if($sellerPayoutStats)
        <div class="card border-0 shadow-sm mb-4" style="border-left: 5px solid #198754 !important;">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div>
                        <h5 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-money-bill-trend-up text-success me-2"></i>21-Day Payout &amp; Return Overview</h5>
                        <small class="text-muted">Payouts mature 21 days from your factory/seller dispatch date.</small>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('seller.finance.settlements') }}" class="btn btn-success btn-sm">View Payout Schedule</a>
                        <a href="{{ route('seller.returns.index') }}" class="btn btn-outline-danger btn-sm">
                            Return Requests @if($openSellerReturns > 0)<span class="badge bg-danger ms-1">{{ $openSellerReturns }}</span>@endif
                        </a>
                    </div>
                </div>
                <div class="row g-3 text-center">
                    <div class="col-6 col-md-3">
                        <div class="p-2 rounded bg-light">
                            <small class="text-muted d-block">In 21-Day Window</small>
                            <strong class="fs-5 text-warning">₹{{ number_format($sellerPayoutStats['in_21_day_window'] ?? 0, 2) }}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 rounded bg-light">
                            <small class="text-muted d-block">Ready for Payout</small>
                            <strong class="fs-5 text-info">₹{{ number_format($sellerPayoutStats['ready_for_payout'] ?? 0, 2) }}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 rounded bg-light">
                            <small class="text-muted d-block">Total Paid Out</small>
                            <strong class="fs-5 text-success">₹{{ number_format($sellerPayoutStats['total_disbursed'] ?? 0, 2) }}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 rounded bg-light">
                            <small class="text-muted d-block">Next Payout Date</small>
                            <strong class="fs-6 text-dark">{{ $sellerPayoutStats['next_payout_date'] ?? 'Dispatch to start' }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Thought of the Day -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="card thought-card rounded-3 p-4">
                    <div class="d-flex align-items-start">
                        <div class="bg-light rounded-circle p-3 me-3">
                            <i class="fas fa-quote-left text-primary fs-4"></i>
                        </div>
                        <div>
                            <h4 class="text-primary fw-bold mb-2">Thought of the Day</h4>
                            <p class="fs-5 fst-italic text-dark">
                                "Success is not the key to happiness. Happiness is the key to success. 
                                If you love what you are doing, you will be successful."
                            </p>
                            <p class="text-muted mb-0 text-end">- Albert Schweitzer</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats / Actions -->
        <div class="row g-4 mb-5">
            <!-- Profile Completion -->
            <div class="col-md-3">
                <div class="card border-0 shadow-sm stat-card h-100">
                    <div class="card-body text-center py-4">
                        <div class=" rounded-circle bg-success bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-id-card text-primary fs-4"></i>
                        </div>
                        <h5 class="card-title">Complete Profile</h5>
                        <p class="card-text text-muted small">Add more details to your company profile.</p>
                        <a href="{{url('seller/profile')}}" class="btn btn-outline-primary btn-sm">Update Now</a>
                    </div>
                </div>
            </div>
 <!-- View Orders -->
            <div class="col-md-3">
                <div class="card border-0 shadow-sm stat-card h-100">
                    <div class="card-body text-center py-4">
                        <div class=" rounded-circle bg-warning bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-user text-warning fs-4"></i>
                        </div>
                        <h5 class="card-title">Update Banner</h5>
                        <p class="card-text text-muted small">Update Your Copmpany Banner.</p>
                        <a href="{{url('seller/profile')}}" class="btn btn-outline-warning btn-sm">Change Now</a>
                    </div>
                </div>
            </div>
            <!-- Add Products -->
            <div class="col-md-3">
                <div class="card border-0 shadow-sm stat-card h-100">
                    <div class="card-body text-center py-4">
                        <div class=" rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-box text-success fs-4"></i>
                        </div>
                        <h5 class="card-title">Add Products</h5>
                        <p class="card-text text-muted small">Start listing your products for sale.</p>
                        <a href="{{url('seller/product/add')}}" class="btn btn-outline-success btn-sm">Add Product</a>
                    </div>
                </div>
            </div>

            <!-- View Orders -->
            <div class="col-md-3">
                <div class="card border-0 shadow-sm stat-card h-100">
                    <div class="card-body text-center py-4">
                        <div class=" rounded-circle bg-warning bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-shopping-cart text-warning fs-4"></i>
                        </div>
                        <h5 class="card-title">Orders</h5>
                        <p class="card-text text-muted small">Check your recent orders and requests.</p>
                        <a href="{{url('seller/product/order')}}" class="btn btn-outline-warning btn-sm">View Orders</a>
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
        <!-- Admin Operations Row -->
        <div class="row g-4 mb-5">
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm stat-card h-100 border-start border-success border-4">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                                <i class="fas fa-receipt text-success fs-4"></i>
                            </div>
                            <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-2 rounded-pill">
                                ₹{{ number_format($dashCreditSum, 2) }}
                            </span>
                        </div>
                        <h5 class="card-title fw-bold">Generate Credit Notes</h5>
                        <p class="card-text text-muted small mb-3">
                            {{ $dashCreditCount }} credit notes issued.
                            @if($dashPendingEligible > 0)
                                <span class="text-danger fw-bold"><i class="fas fa-exclamation-circle"></i> {{ $dashPendingEligible }} delivered order(s) awaiting settlement.</span>
                            @else
                                <span class="text-success"><i class="fas fa-check-circle"></i> All delivered orders settled.</span>
                            @endif
                        </p>
                        <div class="d-flex gap-2">
                            <a href="{{ route('admin.creditnotes.index') }}" class="btn btn-success btn-sm flex-fill">
                                <i class="fas fa-bolt me-1"></i> Generate & View
                            </a>
                            <a href="{{ url('/admin/wallets') }}" class="btn btn-outline-secondary btn-sm" title="Filament Admin">
                                <i class="fas fa-sliders-h"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm stat-card h-100 border-start border-primary border-4">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                                <i class="fas fa-shield-halved text-primary fs-4"></i>
                            </div>
                            <span class="badge bg-primary bg-opacity-10 text-primary fw-bold px-3 py-2 rounded-pill">Admin Console</span>
                        </div>
                        <h5 class="card-title fw-bold">Filament Admin Panel</h5>
                        <p class="card-text text-muted small mb-3">Manage products, categories, reviews, commission trees, and full database resources.</p>
                        <a href="{{ url('/admin') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-arrow-up-right-from-square me-1"></i> Open Admin Panel
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Getting Started Guide -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0"><i class="fas fa-rocket me-2 text-primary"></i>Getting Started with Apni Factory</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 text-center mb-3">
                                <div class="display-6 fw-bold text-primary">01</div>
                                <h6>Verify Email</h6>
                                <p class="small text-muted mb-0">Check your inbox for verification link.</p>
                            </div>
                            <div class="col-md-3 text-center mb-3">
                                <div class="display-6 fw-bold text-primary">02</div>
                                <h6>Add Products</h6>
                                <p class="small text-muted mb-0">Upload your inventory items.</p>
                            </div>
                            <div class="col-md-3 text-center mb-3">
                                <div class="display-6 fw-bold text-primary">03</div>
                                <h6>Set Prices</h6>
                                <p class="small text-muted mb-0">Configure pricing for your buyers.</p>
                            </div>
                            <div class="col-md-3 text-center mb-3">
                                <div class="display-6 fw-bold text-primary">04</div>
                                <h6>Start Selling</h6>
                                <p class="small text-muted mb-0">Go live and get orders.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

@php
    $sellerPendingOrdersQuery = \DB::table('orders')
        ->where('orders.user_id', Auth::user()->id)
        ->join('order_status', 'orders.orderno', '=', 'order_status.order_no')
        ->whereIn('order_status.status', ['pending', 'Wait For Confirmation', 'Order Received'])
        ->whereIn('order_status.id', function($q) {
            $q->selectRaw('MAX(id)')->from('order_status')->groupBy('order_no');
        })
        ->select('orders.*')
        ->orderBy('orders.id', 'desc');
    \App\Models\Order::applyPaidFilter($sellerPendingOrdersQuery, 'orders');
    $sellerPendingOrders = $sellerPendingOrdersQuery->get();
@endphp

@if($sellerPendingOrders->count() > 0)
    <!-- Modal: Unread Pending Orders Popup on Login -->
    <div class="modal fade" id="unreadOrdersModal" tabindex="-1" aria-labelledby="unreadOrdersModalLabel" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content shadow-lg border-0">
                <div class="modal-header bg-warning text-dark py-3">
                    <h5 class="modal-title font-weight-bold" id="unreadOrdersModalLabel">
                        <i class="fas fa-bell me-2 animate__animated animate__ring"></i>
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
                                        <td>{{ $created->format('d M, h:i A') }}</td>
                                        <td><strong class="text-success">₹{{ number_format($pOrder->grandtotal, 2) }}</strong></td>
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
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Acknowledge & Close</button>
                    <a href="{{ route('order.list') }}" class="btn btn-warning">View All Orders</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto trigger modal on login / page load
            const unreadModal = new bootstrap.Modal(document.getElementById('unreadOrdersModal'));
            unreadModal.show();
        });
    </script>
@endif

    </div>
</div>
			</div>
		</div>
		<!--end page wrapper -->
 
@endsection