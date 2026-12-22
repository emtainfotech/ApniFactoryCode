<!--sidebar wrapper -->
	<div class="sidebar-wrapper">
    <div class="sidebar-header">
        <div>
            <img src="{{ asset('public/img/Apni-Factory-3.png')}}" class="logo-icon" alt="logo icon">
        </div>
        <div class="toggle-icon ms-auto">
            <i class="fa-solid fa-angle-right"></i>
        </div>
    </div>
    
    <!-- Navigation Tree Links Hierarchy -->
    @php
        $isAdminUser = auth()->check() && auth()->user()->isAdmin();
        $isAdminPortalRoute = request()->is('admin') || request()->is('admin/*');
    @endphp
    <ul class="metismenu" id="menu">
        @if(!($isAdminUser && $isAdminPortalRoute) && (!auth()->check() || auth()->user()->isSeller() || auth()->user()->isAdmin()))
        <!-- Core Dashboard Anchor -->
        <li>
            <a href="{{url('seller/dashboard')}}">
                <div class="parent-icon i-dashboard"><i class="fa-solid fa-chart-pie"></i></div>
                <div class="menu-title">Dashboard</div>
            </a>
        </li>
        
        <!-- Category Structures -->
        <li>
            <a href="{{url('seller/brand')}}">
                <div class="parent-icon i-brand"><i class="fa-solid fa-copyright"></i></div>
                <div class="menu-title">Brand</div>
            </a>
        </li>
        <li>
            <a href="{{url('seller/category')}}">
                <div class="parent-icon i-category"><i class="fa-solid fa-layer-group"></i></div>
                <div class="menu-title">Category</div>
            </a>
        </li>
        
        <!-- Dropdown: Products Tree Layout -->
        <li>
            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon i-products"><i class="fa-solid fa-box-open"></i></div>
                <div class="menu-title">Products</div>
            </a>
            <ul>
                <li><a href="{{url('seller/product/add')}}"><i class="fa-solid fa-plus-circle me-2"></i>Create New</a></li>
                <li><a href="{{url('seller/product')}}"><i class="fa-solid fa-list-ul me-2"></i>List All</a></li>
                <li><a href="{{route('seller.product.bulk-upload')}}"><i class="fa-solid fa-file-excel me-2 text-success"></i>Bulk Upload (Excel/CSV)</a></li>
                <li><a href="{{route('seller.catalogue.bulk')}}"><i class="fa-solid fa-list-check me-2 text-info"></i>Bulk Catalogue Manager</a></li>
                <li><a href="{{route('seller.catalogue.export')}}"><i class="fa-solid fa-file-arrow-down me-2 text-primary"></i>Export Catalogue (Excel)</a></li>
                <li><a href="{{route('seller.catalogue.import')}}"><i class="fa-solid fa-file-arrow-up me-2 text-warning"></i>Import Catalogue (Excel)</a></li>
                <li><a href="{{route('seller.paint-pricing.index')}}"><i class="fa-solid fa-paint-roller me-2" style="color: #6f42c1;"></i>Paint Pricing Manager</a></li>
                <li><a href="{{route('seller.category-pricing.index')}}"><i class="fa-solid fa-tags me-2 text-warning"></i>Category Pricing / Offers</a></li>
                <li><a href="{{route('seller.pricing.revisions.index')}}"><i class="fa-solid fa-tags me-2 text-danger"></i>Price Revisions</a></li>
                <li><a href="{{route('seller.catalogue.submissions')}}"><i class="fa-solid fa-clipboard-check me-2" style="color: #6f42c1;"></i>Approval Submissions</a></li>
                <li><a href="{{route('seller.catalogue.analytics')}}"><i class="fa-solid fa-chart-line me-2 text-primary"></i>Catalogue Analytics</a></li>
            </ul>
        </li>
        
        <!-- Dropdown: Comprehensive Order Tracking Actions -->
        @php
            $pendingOrdersCount = 0;
            if (Auth::check()) {
                $authUser = Auth::user();
                $sellerUserId = method_exists($authUser, 'resolveSellerUserId')
                    ? $authUser->resolveSellerUserId()
                    : $authUser->id;
                $pendingOrdersCount = \Illuminate\Support\Facades\Cache::remember("seller_pending_orders_{$sellerUserId}", 30, function() use ($sellerUserId) {
                    return \DB::table('orders')
                        ->where('orders.user_id', $sellerUserId)
                        ->join('order_status', 'orders.orderno', '=', 'order_status.order_no')
                        ->whereIn('order_status.status', ['pending', 'Wait For Confirmation', 'Order Received'])
                        ->whereIn('order_status.id', function($q) {
                            $q->selectRaw('MAX(id)')->from('order_status')->groupBy('order_no');
                        })
                        ->count();
                });
            }
        @endphp
        <li>
            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon i-orders"><i class="fa-solid fa-cart-shopping"></i></div>
                <div class="menu-title">Orders @if($pendingOrdersCount > 0)<span class="badge bg-danger rounded-pill ms-1 font-monospace" style="font-size: 0.75rem;">{{ $pendingOrdersCount }}</span>@endif</div>
            </a>
            <ul>
                <li><a href="{{route('order.list')}}"><i class="fa-solid fa-boxes-stacked me-2"></i>All Orders</a></li>
                <li><a href="{{route('order.list', ['status' => 'Order Received'])}}"><i class="fa-solid fa-bell me-2" style="color: #ffc107;"></i>Order Received</a></li>
                <li><a href="{{route('order.list', ['status' => 'Order Processing'])}}"><i class="fa-solid fa-gears me-2" style="color: #0dcaf0;"></i>Order Processing</a></li>
                <li><a href="{{route('order.list', ['status' => 'Out For Delivery'])}}"><i class="fa-solid fa-truck-ramp-box me-2" style="color: #6f42c1;"></i>Out For Delivery</a></li>
                <li><a href="{{route('order.list', ['status' => 'Successfully Delivered'])}}"><i class="fa-solid fa-circle-check me-2" style="color: #198754;"></i>Delivered</a></li>
                <li><a href="{{route('seller.returns.index')}}"><i class="fa-solid fa-box-archive me-2 text-danger"></i>Return Management</a></li>
            </ul>
        </li>
        
        <!-- Marketing Items -->
        <li>
            <a href="{{url('seller/coupon')}}">
                <div class="parent-icon i-coupon"><i class="fa-solid fa-ticket-simple"></i></div>
                <div class="menu-title">Coupon</div>
            </a>
        </li>
        <li>
            <a href="{{url('seller/advertisement')}}">
                <div class="parent-icon i-ad"><i class="fa-solid fa-rectangle-ad"></i></div>
                <div class="menu-title">Advertisement</div>
            </a>
        </li>
        <li>
            <a href="{{url('seller/managecolor')}}">
                <div class="parent-icon i-color"><i class="fa-solid fa-palette"></i></div>
                <div class="menu-title">Manage Color</div>
            </a>
        </li>
        
        <!-- Financial Structures -->
        <li>
            <a href="{{ route('seller.invoices.index') }}">
                <div class="parent-icon i-credit"><i class="fa-solid fa-file-invoice-dollar text-warning"></i></div>
                <div class="menu-title">Invoices &amp; Statements</div>
            </a>
        </li>
        <li>
            <a href="{{ route('seller.invoices.index', ['tab' => 'commission']) }}">
                <div class="parent-icon i-credit"><i class="fa-solid fa-receipt"></i></div>
                <div class="menu-title">Settlements &amp; Statements</div>
            </a>
        </li>
        <li>
            <a href="{{url('seller/bank-detail')}}">
                <div class="parent-icon i-bank"><i class="fa-solid fa-building-columns"></i></div>
                <div class="menu-title">Bank Detail</div>
            </a>
        </li>
        <li>
            <a href="{{url('seller/transection')}}">
                <div class="parent-icon i-payment"><i class="fa-solid fa-credit-card"></i></div>
                <div class="menu-title">Payment</div>
            </a>
        </li>
        <li>
            <a href="{{route('seller.finance.settlements')}}">
                <div class="parent-icon i-payment"><i class="fa-solid fa-calendar-check text-success"></i></div>
                <div class="menu-title">Payouts (21-Day)</div>
            </a>
        </li>
        
        <!-- Logistics Restrictions & Help -->
        <li>
            <a href="{{url('seller/citynotallow')}}">
                <div class="parent-icon i-restrict"><i class="fa-solid fa-city"></i></div>
                <div class="menu-title">Restricted City</div>
            </a>
        </li>
        <li>
            <a href="{{url('seller/ticketsupport')}}">
                <div class="parent-icon i-support"><i class="fa-solid fa-headset"></i></div>
                <div class="menu-title">Ticket Support</div>
            </a>
        </li>
        <li>
            <a href="{{url('seller/help')}}">
                <div class="parent-icon i-help"><i class="fa-solid fa-circle-question"></i></div>
                <div class="menu-title">Help</div>
            </a>
        </li>
        @if(auth()->check() && (auth()->user()->isSellerOwner() || auth()->user()->hasSellerPermission('staff.view')))
        <li>
            <a href="{{ route('seller.staff.index') }}">
                <div class="parent-icon i-users"><i class="fa-solid fa-users-gear text-primary"></i></div>
                <div class="menu-title">Staff Management</div>
            </a>
        </li>
        @endif
        @endif

        @if(auth()->check() && auth()->user()->isFieldAgent())
        <li>
            <a href="{{ route('agent.dashboard') }}">
                <div class="parent-icon"><i class="fa-solid fa-id-badge text-primary"></i></div>
                <div class="menu-title">Agent Dashboard</div>
            </a>
        </li>
        <li>
            <a href="{{ route('agent.incentives.index') }}">
                <div class="parent-icon"><i class="fa-solid fa-award text-success"></i></div>
                <div class="menu-title">Eligible Orders & Incentives</div>
            </a>
        </li>
        @endif

        @if(auth()->check() && auth()->user()->isAdmin())
        <li class="px-3 pt-2 pb-1">
            <div class="d-flex align-items-center justify-content-between rounded px-2 py-1" style="background: #fef2f2; border: 1px solid #fecaca;">
                <span class="small fw-bold text-danger text-uppercase" style="font-size: 10.5px; letter-spacing: .04em;">Finance Management</span>
                <span class="badge bg-danger" style="font-size: 9.5px;">Admin</span>
            </div>
        </li>
        <li>
            <a href="{{ url('/admin') }}">
                <div class="parent-icon"><i class="fa-solid fa-gauge-high text-danger"></i></div>
                <div class="menu-title">Admin Home (Filament)</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.finance.settlements.index') }}">
                <div class="parent-icon"><i class="fa-solid fa-money-bill-transfer text-success"></i></div>
                <div class="menu-title">Seller Payouts (21-Day)</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.returns.index') }}">
                <div class="parent-icon"><i class="fa-solid fa-rotate-left text-danger"></i></div>
                <div class="menu-title">Return &amp; Refund CRM</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.finance.payments.index') }}">
                <div class="parent-icon"><i class="fa-solid fa-credit-card text-primary"></i></div>
                <div class="menu-title">Payment Reconciliation</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.finance.ledger.index') }}">
                <div class="parent-icon"><i class="fa-solid fa-book-open text-info"></i></div>
                <div class="menu-title">Financial Ledger</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.finance.tax-master.index') }}">
                <div class="parent-icon"><i class="fa-solid fa-percent text-warning"></i></div>
                <div class="menu-title">GST / HSN Tax Master</div>
            </a>
        </li>
        <li class="menu-label text-uppercase small fw-bold text-secondary px-3 pt-2 pb-1" style="font-size: 10px;">Operations &amp; CRM</li>
        <li>
            <a href="{{ route('admin.claims.index') }}">
                <div class="parent-icon"><i class="fa-solid fa-gavel text-warning"></i></div>
                <div class="menu-title">Consignment Claims</div>
            </a>
        </li>
        <li>
            <a href="{{ url('/admin/orders') }}">
                <div class="parent-icon"><i class="fa-solid fa-cart-shopping text-primary"></i></div>
                <div class="menu-title">All Orders (CRM)</div>
            </a>
        </li>
        <li>
            <a href="{{ url('/admin/companies') }}">
                <div class="parent-icon"><i class="fa-solid fa-industry text-dark"></i></div>
                <div class="menu-title">Sellers / Factories</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.catalogue.reviews') }}">
                <div class="parent-icon"><i class="fa-solid fa-stamp text-danger"></i></div>
                <div class="menu-title">Review Queue</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.pricing.revisions.queue') }}">
                <div class="parent-icon"><i class="fa-solid fa-scale-balanced text-warning"></i></div>
                <div class="menu-title">Price Revisions Queue</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.commissions.rules.index') }}">
                <div class="parent-icon"><i class="fa-solid fa-hand-holding-dollar text-info"></i></div>
                <div class="menu-title">Commission Rules</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.commissions.categories') }}">
                <div class="parent-icon"><i class="fa-solid fa-sitemap text-primary"></i></div>
                <div class="menu-title">Category Commission Tree</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.agents.index') }}">
                <div class="parent-icon"><i class="fa-solid fa-user-tie text-success"></i></div>
                <div class="menu-title">Field Sales Agents</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.attributions.index') }}">
                <div class="parent-icon"><i class="fa-solid fa-link text-primary"></i></div>
                <div class="menu-title">Buyer Attributions</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.incentives.eligible-orders') }}">
                <div class="parent-icon"><i class="fa-solid fa-list-check text-primary"></i></div>
                <div class="menu-title">Eligible Orders (0/3..3/3)</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.incentives.rules.index') }}">
                <div class="parent-icon"><i class="fa-solid fa-sliders text-warning"></i></div>
                <div class="menu-title">Agent Incentive Rules</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.incentives.ledger.index') }}">
                <div class="parent-icon"><i class="fa-solid fa-book text-success"></i></div>
                <div class="menu-title">Agent Incentive Ledger</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.incentives.reports') }}">
                <div class="parent-icon"><i class="fa-solid fa-chart-pie text-info"></i></div>
                <div class="menu-title">Incentive Reports</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.incentives.payouts.index') }}">
                <div class="parent-icon"><i class="fa-solid fa-money-check-dollar text-success"></i></div>
                <div class="menu-title">Agent Payouts</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.incentives.exceptions.index') }}">
                <div class="parent-icon"><i class="fa-solid fa-triangle-exclamation text-danger"></i></div>
                <div class="menu-title">Payout Exceptions</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.integrations.sync') }}">
                <div class="parent-icon"><i class="fa-solid fa-arrows-rotate text-primary"></i></div>
                <div class="menu-title">Integration Sync Monitor</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.integrations.reconciliation') }}">
                <div class="parent-icon"><i class="fa-solid fa-code-compare text-warning"></i></div>
                <div class="menu-title">Sync Reconciliation Diffs</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.creditnotes.index') }}">
                <div class="parent-icon"><i class="fa-solid fa-receipt text-success"></i></div>
                <div class="menu-title">Generate Credit Notes</div>
            </a>
        </li>
        @endif
        
    </ul>
</div>
	<!--end sidebar wrapper -->
		 <header>
			<div class="topbar d-flex align-items-center">
				<nav class="navbar navbar-expand gap-3">
					<div class="mobile-toggle-menu"><i class="fa-solid fa-bars"></i>
					</div>
					@if($isAdminUser && $isAdminPortalRoute)
					<div class="d-flex align-items-center gap-2 flex-grow-1">
						<span class="badge bg-danger px-2 py-1" style="font-size: 11px;">
							<i class="fa-solid fa-coins me-1"></i> Finance Management Portal
						</span>
						<span class="text-muted small d-none d-md-inline">Admin Control &amp; 21-Day Payout Suite</span>
					</div>
					@else
					<div class="search-bar flex-grow-1">
						<div class="position-relative search-bar-box">
							<form action="{{ url('seller/product') }}" method="GET">
							  <input type="text" name="product" class="form-control search-control" placeholder="Search products..." value="{{ request('product') }}"> <span class="position-absolute top-50 search-show translate-middle-y"><i class="fa-solid fa-magnifying-glass"></i></span>
							   <span class="position-absolute top-50 search-close translate-middle-y"><i class="fa-solid fa-xmark"></i></span>
						    </form>
						</div>
					</div>
					@endif
					<div class="top-menu ms-auto">
						<ul class="navbar-nav align-items-center gap-1">
							<li class="nav-item mobile-search-icon">
								<a class="nav-link" href="javascript:;"><i class="fa-solid fa-magnifying-glass"></i>
								</a>
							</li>
							
						
							<!-- Real-Time Seller Notifications Dropdown -->
							<li class="nav-item dropdown dropdown-large" id="sellerNotificationDropdownWrap">
								<a class="nav-link dropdown-toggle dropdown-toggle-nocaret position-relative" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" id="notificationBellBtn">
									<span class="alert-count bg-danger text-white rounded-pill font-monospace" id="sellerAlertCount" style="display: none; font-size: 0.72rem; min-width: 18px; text-align: center;">0</span>
									<i class="fa-solid fa-bell"></i>
								</a>
								<div class="dropdown-menu dropdown-menu-end shadow-lg border-0" style="width: 380px; max-width: 95vw; border-radius: 12px;">
									<div class="msg-header d-flex align-items-center py-2 px-3 border-bottom bg-light">
										<h6 class="msg-header-title mb-0 font-weight-bold text-dark"><i class="fa-solid fa-bell me-1 text-warning"></i> Notifications</h6>
										<a href="javascript:void(0);" class="msg-header-clear ms-auto text-primary small text-decoration-none font-weight-bold" id="btnMarkAllRead" onclick="markAllNotificationsRead(event)">
											<i class="fa-solid fa-check-double me-1"></i>Mark all as read
										</a>
									</div>
									<div class="header-notifications-list py-1" id="sellerNotificationsList" style="max-height: 380px; overflow-y: auto;">
										<div class="text-center py-4 text-muted small" id="notificationsLoadingState">
											<i class="fa-solid fa-spinner fa-spin me-1"></i> Loading notifications...
										</div>
									</div>
									<a href="{{ route('seller.notifications.index') }}" class="text-decoration-none">
										<div class="text-center msg-footer py-2 bg-light border-top font-weight-bold text-primary small">
											View All Notifications <i class="fa-solid fa-arrow-right ms-1"></i>
										</div>
									</a>
								</div>
							</li>

<script>
let lastNotificationCount = null;

function fetchLiveNotifications() {
    fetch("{{ route('seller.notifications.live') }}", {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        const countBadge = document.getElementById('sellerAlertCount');
        const listContainer = document.getElementById('sellerNotificationsList');
        
        if (!countBadge || !listContainer) return;

        // Update badge count
        if (data.count > 0) {
            countBadge.textContent = data.count > 99 ? '99+' : data.count;
            countBadge.style.display = 'inline-block';
        } else {
            countBadge.style.display = 'none';
        }

        // Check if new incoming notification arrived to trigger sound/alert
        if (lastNotificationCount !== null && data.count > lastNotificationCount) {
            showNotificationToast("New Order/Notification Received! Check your notifications.");
        }
        lastNotificationCount = data.count;

        // Render notifications list
        if (!data.notifications || data.notifications.length === 0) {
            listContainer.innerHTML = `
                <div class="text-center py-4 text-muted">
                    <i class="fa-regular fa-bell-slash fs-3 d-block mb-2 text-secondary"></i>
                    <p class="mb-0 small">No notifications found</p>
                </div>
            `;
            return;
        }

        let html = '';
        data.notifications.forEach(item => {
            const unreadStyle = item.msgread === 0 ? 'background-color: #f0f7ff; border-left: 3px solid #0d6efd;' : '';
            const unreadDot = item.msgread === 0 ? '<span class="badge bg-primary rounded-circle p-1 ms-1" style="width:7px;height:7px;display:inline-block;" title="Unread"></span>' : '';
            
            html += `
                <a class="dropdown-item py-2 px-3 border-bottom" href="javascript:void(0);" onclick="handleNotificationClick(${item.id}, '${item.target_url}')" style="${unreadStyle} transition: background 0.2s;">
                    <div class="d-flex align-items-start gap-2">
                        <div class="notify ${item.bg_class} rounded-circle d-flex align-items-center justify-content-center mt-1" style="width: 36px; height: 36px; font-size: 1.1rem; flex-shrink: 0;">
                            <i class="${item.icon}"></i>
                        </div>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <h6 class="msg-name mb-0 text-truncate font-weight-bold" style="font-size: 0.85rem;">
                                    ${item.title} ${unreadDot}
                                </h6>
                                <span class="msg-time text-muted ms-2" style="font-size: 0.72rem; white-space: nowrap;">${item.time_ago}</span>
                            </div>
                            <p class="msg-info mb-0 text-muted small text-truncate" style="font-size: 0.78rem;">${item.msg}</p>
                        </div>
                    </div>
                </a>
            `;
        });

        listContainer.innerHTML = html;
    })
    .catch(err => {
        console.error("Live notifications fetch error:", err);
    });
}

function handleNotificationClick(id, targetUrl) {
    // Mark as read via AJAX then navigate
    fetch(`/seller/notifications/mark-read/${id}`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .finally(() => {
        window.location.href = targetUrl;
    });
}

function markAllNotificationsRead(event) {
    if (event) event.stopPropagation();
    
    fetch("{{ route('seller.notifications.mark-all-read') }}", {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(res => {
        fetchLiveNotifications();
    })
    .catch(err => console.error("Error marking all read:", err));
}

function showNotificationToast(msg) {
    const toast = document.createElement('div');
    toast.className = 'position-fixed top-0 end-0 p-3';
    toast.style.zIndex = '99999';
    toast.innerHTML = `
        <div class="toast show align-items-center text-white bg-primary border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body font-weight-bold">
                    <i class="fa-solid fa-bell me-2"></i> ${msg}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close" onclick="this.closest('.position-fixed').remove()"></button>
            </div>
        </div>
    `;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 6000);
}

// Initial fetch on DOM load and recurring 10-second polling
document.addEventListener('DOMContentLoaded', function() {
    fetchLiveNotifications();
    setInterval(fetchLiveNotifications, 10000);
});
</script>
							<!-- Support & Help Tickets Dropdown -->
							<li class="nav-item dropdown dropdown-large drop-down-cmt">
								<a class="nav-link dropdown-toggle dropdown-toggle-nocaret position-relative" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Support & Help Tickets">
									@php
										$sellerTickets = \Illuminate\Support\Facades\Auth::check() 
											? \Illuminate\Support\Facades\DB::table('tickets')->where('user_id', \Illuminate\Support\Facades\Auth::id())->latest('id')->limit(5)->get()
											: collect();
										$pendingTicketsCount = \Illuminate\Support\Facades\Auth::check()
											? \Illuminate\Support\Facades\DB::table('tickets')->where('user_id', \Illuminate\Support\Facades\Auth::id())->where('status', 'Pending')->count()
											: 0;
									@endphp
									@if($pendingTicketsCount > 0)
										<span class="alert-count bg-warning text-dark font-monospace" style="font-size: 0.72rem; min-width: 18px; text-align: center;">{{ $pendingTicketsCount }}</span>
									@endif
									<i class='fa-solid fa-headset'></i>
								</a>
								<div class="dropdown-menu dropdown-menu-end shadow-lg border-0" style="width: 340px; max-width: 95vw; border-radius: 12px;">
									<div class="msg-header d-flex align-items-center py-2 px-3 border-bottom bg-light">
										<h6 class="msg-header-title mb-0 font-weight-bold text-dark"><i class="fa-solid fa-headset me-1 text-primary"></i> Support Tickets</h6>
										<a href="{{ url('seller/ticketsupport') }}" class="msg-header-clear ms-auto text-primary small text-decoration-none font-weight-bold">
											<i class="fa-solid fa-plus me-1"></i>New Ticket
										</a>
									</div>
									<div class="header-message-list py-1" style="max-height: 320px; overflow-y: auto;">
										@forelse($sellerTickets as $ticket)
											<a class="dropdown-item py-2 px-3 border-bottom" href="{{ url('seller/ticketsupport') }}">
												<div class="d-flex align-items-center gap-2">
													<div class="rounded-circle bg-light-primary text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; font-size: 1rem; flex-shrink: 0;">
														<i class="fa-solid fa-ticket"></i>
													</div>
													<div class="flex-grow-1 overflow-hidden">
														<div class="d-flex justify-content-between align-items-center mb-1">
															<h6 class="msg-name mb-0 text-truncate font-weight-bold" style="font-size: 0.84rem;">
																#{{ $ticket->id }} {{ $ticket->topic }}
															</h6>
															<span class="badge {{ $ticket->status == 'Completed' ? 'bg-success' : ($ticket->status == 'Reject' ? 'bg-danger' : 'bg-warning text-dark') }}" style="font-size: 0.65rem;">
																{{ $ticket->status }}
															</span>
														</div>
														<p class="msg-info mb-0 text-muted small text-truncate" style="font-size: 0.78rem;">{{ $ticket->msg }}</p>
													</div>
												</div>
											</a>
										@empty
											<div class="text-center py-4 text-muted">
												<i class="fa-solid fa-circle-check fs-3 d-block mb-2 text-success"></i>
												<p class="mb-0 small">No active support tickets</p>
											</div>
										@endforelse
									</div>
									<a href="{{ url('seller/ticketsupport') }}" class="text-decoration-none">
										<div class="text-center msg-footer py-2 bg-light border-top font-weight-bold text-primary small">
											View All Tickets <i class="fa-solid fa-arrow-right ms-1"></i>
										</div>
									</a>
								</div>
							</li>
						</ul>
					</div>
					
					<div class="user-box dropdown px-3">
					    @php
					        $headerAuthUser = auth()->user();
					        $headerCompany = ($headerAuthUser && method_exists($headerAuthUser, 'resolveSellerCompany'))
					            ? $headerAuthUser->resolveSellerCompany()
					            : null;
					        $headerLogoPath = $headerCompany?->logo ?: $headerCompany?->photo ?: ($headerCompany?->user?->profilephoto ?? $headerAuthUser?->profilephoto);
					        $headerIsStaff = $headerAuthUser && method_exists($headerAuthUser, 'isSellerStaff') && $headerAuthUser->isSellerStaff();
					        $headerStaffRole = $headerIsStaff
					            ? ($headerAuthUser->sellerStaff()->with('role')->first()?->role?->display_name ?? $headerAuthUser->sellerStaff()->with('role')->first()?->role?->name ?? 'Staff')
					            : null;
					    @endphp
					    	<div class="profile-image-upload-container" style="cursor: pointer; position: relative;">
            <img src="{{ $headerLogoPath ? \App\Helper\Helper::imageUrl($headerLogoPath) : asset('public/img/Apni-Factory-3.png') }}" 
                 class="logo-icon" 
                 id="sidebarProfileImage" 
                 alt="Company Logo" 
                 title="Company Logo (500×500 px) — Click to update" style="width:44px;height:44px;object-fit:contain;border-radius:10px;border:1px solid #e2e8f0;background:#ffffff;padding:2px;">
            
            <input type="file" id="profileImageInput" accept="image/jpeg,image/png,image/webp" style="display: none;">
        </div>
						<a class="d-flex align-items-center nav-link dropdown-toggle dropdown-toggle-nocaret" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
							<!--<img src="{{asset('public/img/avatar-2.png')}}" class="user-img" alt="user avatar">-->
							<div class="user-info ps-3">
								<p class="user-name mb-0">
								    {{ Auth::user()->name }}
								    @if($headerIsStaff)
								        <span class="badge bg-warning text-dark ms-1" style="font-size: 0.65rem;">{{ $headerStaffRole }}</span>
								    @endif
								</p>
								<p class="designattion mb-0">{{ $headerCompany ? $headerCompany->name . ' • ' : '' }}{{ Auth::user()->email }}</p>
							</div>
						</a>
						<ul class="dropdown-menu dropdown-menu-end">
							<li><a class="dropdown-item" href="{{ url('seller/profile') }}"><i class="bx bx-user"></i><span>Profile</span></a>
							</li>
							
							<li>
								<div class="dropdown-divider mb-0"></div>
							</li>
							<li>
							     <a class="dropdown-item" href="{{ route('logout') }}"
                                       onclick="event.preventDefault();
                                                     document.getElementById('logout-form').submit();">
                                        {{ __('Logout') }}
                                    </a>

                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
							</li>
						</ul>
					</div>
				</nav>
			</div>
		</header>
	
		<!--end header -->
		<script>
document.getElementById('sidebarProfileImage').addEventListener('click', function() {
    // 1. Trigger the hidden file browser
    document.getElementById('profileImageInput').click();
});

document.getElementById('profileImageInput').addEventListener('change', function() {
    if (this.files && this.files[0]) {
        const file = this.files[0];
        if (file.size > 2 * 1024 * 1024) {
            alert('Company Logo must be under 2 MB.');
            this.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = new Image();
            img.onload = () => {
                if (img.naturalWidth !== 500 || img.naturalHeight !== 500) {
                    alert('Company Logo must be strictly 500 × 500 px (uploaded: ' + img.naturalWidth + ' × ' + img.naturalHeight + ' px) without phone number, email, or address.');
                    document.getElementById('profileImageInput').value = '';
                    return;
                }
                const formData = new FormData();
                formData.append('profile_picture', file);
                formData.append('_token', '{{ csrf_token() }}');

                fetch("{{ route('profile.update.image') }}", {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        document.getElementById('sidebarProfileImage').src = data.image_url;
                        alert('Company logo updated successfully!');
                    } else {
                        alert('Upload rejected: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Something went wrong during the upload.');
                });
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    }
});
</script>