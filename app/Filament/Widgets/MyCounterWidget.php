<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\IntegrationSettings;
use App\Filament\Pages\ProductReviewBucket;
use App\Filament\Resources\CompanyResource;
use App\Filament\Resources\CustomerResource;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\ProductReviewResource;
use App\Filament\Resources\ReturnRequestResource;
use App\Filament\Resources\SellerSettlementResource;
use App\Filament\Resources\TicketResource;
use App\Filament\Resources\TransectionResource;
use App\Filament\Resources\UnpaidOrderCustomerResource;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\WalletResource;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductReviews;
use App\Models\ReturnRequest;
use App\Models\SellerSettlement;
use App\Models\Ticket;
use App\Models\User;
use App\Services\SellerPayoutService;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MyCounterWidget extends Widget
{
    protected static ?int $sort = 1;
    protected int | string | array $columnSpan = 'full';
    protected static string $view = 'filament.widgets.admin-dashboard';

    protected function getViewData(): array
    {
        $pendingOrdersCount = DB::table('order_status as os1')
            ->join(DB::raw('(SELECT order_no, MAX(id) AS max_id FROM order_status GROUP BY order_no) as os2'), 'os1.id', '=', 'os2.max_id')
            ->where('os1.status', 'pending')
            ->count();

        $processingOrdersCount = DB::table('order_status as os1')
            ->join(DB::raw('(SELECT order_no, MAX(id) AS max_id FROM order_status GROUP BY order_no) as os2'), 'os1.id', '=', 'os2.max_id')
            ->where('os1.status', 'Order Processed')
            ->count();

        $paidOrderCount = Order::paidOrders()->count();
        $paidRevenue = (float) Order::paidOrders()->sum('grandtotal');
        $unpaidAttemptQuery = Order::unpaidAttempts();
        $unpaidAttemptCount = (clone $unpaidAttemptQuery)->count();
        $unpaidAttemptAmount = (float) (clone $unpaidAttemptQuery)->sum('grandtotal');

        $totalCreditNotes = DB::table('wallet')->where('credit', '>', 0)->count();
        $totalCreditAmount = (float) DB::table('wallet')->where('credit', '>', 0)->sum('credit');

        $pendingEligibleCreditOrders = DB::table('order_status as os')
            ->join('transections as t', 'os.order_no', '=', 't.order_no')
            ->join('order_tracks as ot', 'os.order_no', '=', 'ot.orderno')
            ->join('orders as o', 'os.order_no', '=', 'o.orderno')
            ->where('os.status', 'delivered')
            ->where('t.status', 'success')
            ->where('ot.status', '1')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('wallet')
                    ->whereColumn('wallet.orderno', 'os.order_no');
            })
            ->count();

        $payoutReadyCount = 0;
        $payoutPendingAmount = 0.0;
        if (Schema::hasTable('seller_settlements')) {
            $payoutSummary = app(SellerPayoutService::class)->getAdminSummary();
            $payoutReadyCount = (int) ($payoutSummary['ready_for_payout_count'] ?? 0);
            $payoutPendingAmount = (float) ($payoutSummary['total_payable'] ?? 0);
        }

        $openReturnsCount = 0;
        $totalReturnsCount = 0;
        if (Schema::hasTable('return_requests')) {
            $totalReturnsCount = ReturnRequest::count();
            $openReturnsCount = ReturnRequest::whereNotIn('status', ReturnRequest::TERMINAL_STATUSES)->count();
        }

        return [
            'quickLinks' => [
                ['label' => 'Seller Payouts (21-Day)', 'url' => SellerSettlementResource::getUrl('index'), 'badge' => $payoutReadyCount > 0 ? "{$payoutReadyCount} Ready" : null, 'tone' => 'emerald'],
                ['label' => 'Return & Refund CRM', 'url' => ReturnRequestResource::getUrl('index'), 'badge' => $openReturnsCount > 0 ? "{$openReturnsCount} Open" : null, 'tone' => 'rose'],
                ['label' => 'Orders & Tracking', 'url' => OrderResource::getUrl('index'), 'badge' => $pendingOrdersCount > 0 ? "{$pendingOrdersCount} Pending" : null, 'tone' => 'amber'],
                ['label' => 'Product Review Bucket', 'url' => ProductReviewBucket::getUrl(), 'badge' => null, 'tone' => 'indigo'],
                ['label' => 'Integrations & PayU', 'url' => IntegrationSettings::getUrl(), 'badge' => null, 'tone' => 'slate'],
            ],
            'salesCards' => [
                [
                    'title' => 'Total Revenue (Paid)',
                    'value' => '₹' . number_format($paidRevenue, 2),
                    'sub'   => "{$paidOrderCount} verified paid orders",
                    'url'   => TransectionResource::getUrl('index'),
                    'accent'=> 'border-emerald-500 text-emerald-600 bg-emerald-50',
                ],
                [
                    'title' => 'Total Paid Orders',
                    'value' => number_format($paidOrderCount),
                    'sub'   => 'View all active orders',
                    'url'   => OrderResource::getUrl('index'),
                    'accent'=> 'border-blue-500 text-blue-600 bg-blue-50',
                ],
                [
                    'title' => 'Pending Confirmation',
                    'value' => number_format($pendingOrdersCount),
                    'sub'   => "{$processingOrdersCount} currently processing",
                    'url'   => OrderResource::getUrl('index'),
                    'accent'=> 'border-amber-500 text-amber-600 bg-amber-50',
                ],
                [
                    'title' => 'Seller Payouts (21-Day)',
                    'value' => '₹' . number_format($payoutPendingAmount, 2),
                    'sub'   => "{$payoutReadyCount} matured & ready for payout",
                    'url'   => SellerSettlementResource::getUrl('index'),
                    'accent'=> 'border-teal-500 text-teal-600 bg-teal-50',
                ],
                [
                    'title' => 'Return & Refund RMA',
                    'value' => number_format($openReturnsCount) . ' Open',
                    'sub'   => "{$totalReturnsCount} total return requests",
                    'url'   => ReturnRequestResource::getUrl('index'),
                    'accent'=> 'border-rose-500 text-rose-600 bg-rose-50',
                ],
                [
                    'title' => 'Failed / Cancelled Pay',
                    'value' => number_format($unpaidAttemptCount),
                    'sub'   => '₹' . number_format($unpaidAttemptAmount, 2) . ' unpaid checkouts',
                    'url'   => UnpaidOrderCustomerResource::getUrl('index'),
                    'accent'=> 'border-red-500 text-red-600 bg-red-50',
                ],
                [
                    'title' => 'Generated Credit Notes',
                    'value' => number_format($totalCreditNotes),
                    'sub'   => '₹' . number_format($totalCreditAmount, 2) . ' credited',
                    'url'   => WalletResource::getUrl('index'),
                    'accent'=> 'border-indigo-500 text-indigo-600 bg-indigo-50',
                ],
                [
                    'title' => 'Pending Credit Notes',
                    'value' => number_format($pendingEligibleCreditOrders),
                    'sub'   => $pendingEligibleCreditOrders > 0 ? 'Delivered awaiting notes' : 'All delivered settled',
                    'url'   => WalletResource::getUrl('index'),
                    'accent'=> 'border-purple-500 text-purple-600 bg-purple-50',
                ],
            ],
            'operationsCards' => [
                [
                    'title' => 'Total App Customers',
                    'value' => number_format(Customer::count()),
                    'sub'   => 'Registered B2B buyers',
                    'url'   => CustomerResource::getUrl('index'),
                    'accent'=> 'border-sky-500 text-sky-600 bg-sky-50',
                ],
                [
                    'title' => 'Total Web Users',
                    'value' => number_format(User::count()),
                    'sub'   => 'Admins, sellers & staff',
                    'url'   => UserResource::getUrl('index'),
                    'accent'=> 'border-violet-500 text-violet-600 bg-violet-50',
                ],
                [
                    'title' => 'Active Companies',
                    'value' => number_format(Company::whereIn('status', ['1', 'Active', 'active'])->count()),
                    'sub'   => Company::count() . ' total factories/brands',
                    'url'   => CompanyResource::getUrl('index'),
                    'accent'=> 'border-emerald-500 text-emerald-600 bg-emerald-50',
                ],
                [
                    'title' => 'Active Support Tickets',
                    'value' => number_format(Ticket::whereIn('status', ['1', 'Active', 'active', 'Pending', 'pending'])->count()),
                    'sub'   => ProductReviews::count() . ' product reviews',
                    'url'   => TicketResource::getUrl('index'),
                    'accent'=> 'border-orange-500 text-orange-600 bg-orange-50',
                ],
            ],
        ];
    }
}
