<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Card;
use App\Models\Customer;
use App\Models\User;
use App\Models\Company;
use App\Models\Category;
use App\Models\Brand; 
use App\Models\Order; 
use App\Models\Ticket; 
use App\Models\Product;
use DB;
class MyCounterWidget extends BaseWidget
{
    //  protected static string $view = 'filament.widgets.admin-dashboard';

    // // Sets widget width to take up the full screen width
    // protected int | string | array $columnSpan = 'full';
    //  protected function getViewData(): array
    // {
    //     return [
    //         // Section 1: Sales & Orders
    //         'sales_volume'   => 34,
    //         'active_orders'  => 45,
    //         'pending_orders' => 7,
    //         'returns'        => 9,

    //         // Section 2: Sellers & Catalog
    //         'total_sellers'  => 56,
    //         'total_brands'   => Brand::count(),
    //         'total_category' => Category::count(),
    //     ];
    // }
    protected function getCards(): array
    {
        $pendingord = DB::table('order_status as os1')
                ->select('os1.order_no', 'os1.status')
                ->join(DB::raw('(SELECT order_no, MAX(created_at) AS last_status_time 
                                 FROM order_status 
                                 GROUP BY order_no) as os2'), function($join) {
                    $join->on('os1.order_no', '=', 'os2.order_no')
                    ->where('os1.status', '=', 'pending')
                         ->on('os1.created_at', '=', 'os2.last_status_time');
                });
         $processingord = DB::table('order_status as os1')
                ->select('os1.order_no', 'os1.status')
                ->join(DB::raw('(SELECT order_no, MAX(created_at) AS last_status_time 
                                 FROM order_status 
                                 GROUP BY order_no) as os2'), function($join) {
                    $join->on('os1.order_no', '=', 'os2.order_no')
                    ->where('os1.status', '=', 'Order Processed')
                         ->on('os1.created_at', '=', 'os2.last_status_time');
                });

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

        $paidOrderCount = Order::paidOrders()->count();
        $paidRevenue = (float) Order::paidOrders()->sum('grandtotal');
        $unpaidAttemptQuery = Order::unpaidAttempts();
        $unpaidAttemptCount = (clone $unpaidAttemptQuery)->count();
        $unpaidAttemptAmount = (float) (clone $unpaidAttemptQuery)->sum('grandtotal');

        return [
                Card::make('Total App Customer', Customer::count())
                ->color('primary'),
                Card::make('Total Web Sellers', User::count()),
                Card::make('Total Category', Category::count()),
                Card::make('Active Company', Company::whereIn('status', ['1', 'Active', 'active'])->count()),
                Card::make('Total Brand', Brand::count()),
                Card::make('Active Ticket', Ticket::whereIn('status', ['1', 'Active', 'active', 'Pending', 'pending'])->count()),
                Card::make('Total Product', Product::count()),
                Card::make('Total Paid Orders', $paidOrderCount)
                    ->color('success'),
                Card::make('Processing Orders', $processingord->count()),
                Card::make('Pending Orders', $pendingord->count()),
                Card::make('Failed / Cancelled Payments', $unpaidAttemptCount)
                    ->description('₹' . number_format($unpaidAttemptAmount, 2) . ' unpaid checkout(s)')
                    ->descriptionIcon('heroicon-s-exclamation-circle')
                    ->color($unpaidAttemptCount > 0 ? 'danger' : 'success'),
                Card::make('Total Revenue', '₹' . number_format($paidRevenue, 2)),
                Card::make('Generated Credit Notes', $totalCreditNotes)
                    ->description('₹' . number_format($totalCreditAmount, 2) . ' Total Credited')
                    ->descriptionIcon('heroicon-s-receipt-refund')
                    ->color('success'),
                Card::make('Pending Credit Notes', $pendingEligibleCreditOrders)
                    ->description($pendingEligibleCreditOrders > 0 ? "{$pendingEligibleCreditOrders} orders awaiting generation" : 'All delivered orders settled')
                    ->descriptionIcon('heroicon-s-clock')
                    ->color($pendingEligibleCreditOrders > 0 ? 'warning' : 'success'),
        ];
    }
}
