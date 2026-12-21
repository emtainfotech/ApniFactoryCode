<?php

namespace App\Services;

use App\Helper\Helper;
use App\Models\Advertisement;
use App\Models\BankDetails;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductAttributes;
use App\Models\ReturnRequest;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SellerDashboardService
{
    public function __construct(
        protected SellerPayoutService $payoutService
    ) {}

    /**
     * Build comprehensive, commission-free metrics for the Seller Portal dashboard.
     */
    public function buildForSeller(int $sellerUserId): array
    {
        $nowIst = Carbon::now('Asia/Kolkata');
        $todayDate = $nowIst->toDateString();
        $monthStart = $nowIst->copy()->startOfMonth()->toDateString();

        $company = null;
        try {
            if (Schema::hasTable('companies')) {
                $company = Company::where('user_id', $sellerUserId)->first();
            }
        } catch (\Throwable $e) {}

        $orderStats = $this->buildOrderMetrics($sellerUserId, $todayDate, $monthStart);
        $catalogueStats = $this->buildCatalogueMetrics($sellerUserId);
        $marketingStats = $this->buildMarketingAndBankMetrics($sellerUserId);
        $payoutStats = $this->buildPayoutMetrics($sellerUserId);
        $openReturns = $this->countOpenReturns($sellerUserId);

        return [
            'generated_at_ist' => $nowIst->format('d M Y, h:i A') . ' IST',
            'company'          => [
                'name'           => $company?->name ?? 'Your Factory',
                'logo_url'       => $this->resolveCompanyLogoUrl($company),
                'city'           => trim((string) ($company?->city ?? '')),
                'state'          => trim((string) ($company?->state ?? '')),
                'gst'            => trim((string) ($company?->gst ?? '')),
                'gst_verified'   => !empty($company?->gst_verified_at) || !empty($company?->gst_legal_name),
                'min_order'      => (float) ($company?->minordervalue ?? 0),
                'allow_purchase' => (bool) ($company?->allow_purchase ?? true),
                'status'         => (string) ($company?->status ?? 'Active'),
            ],
            'orders'           => $orderStats,
            'catalogue'        => $catalogueStats,
            'marketing'        => $marketingStats,
            'payout'           => $payoutStats,
            'open_returns'     => $openReturns,
        ];
    }

    /**
     * Normalize any order status string into one of the streamlined seller buckets.
     */
    public static function normalizePipelineBucket(?string $rawStatus): string
    {
        $s = strtolower(trim((string) $rawStatus));
        if ($s === '' || in_array($s, ['order received', 'pending', 'wait for confirmation', 'confirmed', 'placed'], true)) {
            return 'order_received';
        }
        if (in_array($s, ['order processing', 'order processed', 'processing', 'packed'], true)) {
            return 'order_processing';
        }
        if (in_array($s, ['out for delivery', 'in transit', 'dispatched', 'shipped'], true)) {
            return 'out_for_delivery';
        }
        if (in_array($s, ['successfully delivered', 'delivered', 'completed'], true)) {
            return 'delivered';
        }
        if (str_contains($s, 'cancel') || str_contains($s, 'reject')) {
            return 'cancelled';
        }
        if (str_contains($s, 'return')) {
            return 'returned';
        }
        return 'other';
    }

    protected function buildOrderMetrics(int $sellerUserId, string $todayDate, string $monthStart): array
    {
        $default = [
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

        try {
            if (!Schema::hasTable('orders')) {
                return $default;
            }

            $paidQuery = DB::table('orders')->where('orders.user_id', $sellerUserId);
            Order::applyPaidFilter($paidQuery, 'orders');
            $paidOrders = $paidQuery
                ->orderByDesc('orders.id')
                ->get(['orders.id', 'orders.orderno', 'orders.customer_id', 'orders.grandtotal', 'orders.netamount', 'orders.shippingaddress', 'orders.created_at']);

            if ($paidOrders->isEmpty()) {
                return $default;
            }

            $orderNos = $paidOrders->pluck('orderno')->filter()->values()->all();

            $latestStatuses = collect();
            if (Schema::hasTable('order_status') && !empty($orderNos)) {
                $latestStatuses = DB::table('order_status as os1')
                    ->whereIn('os1.id', function ($sub) use ($orderNos) {
                        $sub->selectRaw('MAX(id)')
                            ->from('order_status')
                            ->whereIn('order_no', $orderNos)
                            ->groupBy('order_no');
                    })
                    ->get()
                    ->keyBy('order_no');
            }

            $tracksByOrderNo = collect();
            if (Schema::hasTable('order_tracks') && !empty($orderNos)) {
                $tracksByOrderNo = DB::table('order_tracks')
                    ->whereIn('orderno', $orderNos)
                    ->get()
                    ->keyBy('orderno');
            }

            $customerNames = collect();
            $customerIds = $paidOrders->pluck('customer_id')->filter()->unique()->values()->all();
            if (!empty($customerIds) && Schema::hasTable('customers')) {
                $customerNames = DB::table('customers')
                    ->whereIn('id', $customerIds)
                    ->pluck('name', 'id');
            }

            $buckets = [
                'order_received'   => 0,
                'order_processing' => 0,
                'out_for_delivery' => 0,
                'delivered'        => 0,
                'cancelled'        => 0,
            ];

            $totalRevenue = 0.0;
            $monthRevenue = 0.0;
            $todayRevenue = 0.0;
            $todayOrders = 0;
            $monthOrders = 0;
            $activeOrders = 0;
            $pendingDispatchDocs = 0;
            $pendingForModal = collect();
            $recentOrders = [];

            foreach ($paidOrders as $idx => $ord) {
                $statusRow = $latestStatuses->get($ord->orderno);
                $rawStatus = trim((string) ($statusRow?->status ?? 'Order Received'));
                $bucket = static::normalizePipelineBucket($rawStatus);

                if (isset($buckets[$bucket])) {
                    $buckets[$bucket]++;
                }

                $grand = (float) ($ord->grandtotal ?? 0);
                $createdIst = null;
                $createdDateIst = null;
                try {
                    if (!empty($ord->created_at)) {
                        $createdIst = Carbon::parse($ord->created_at)->setTimezone('Asia/Kolkata');
                        $createdDateIst = $createdIst->toDateString();
                    }
                } catch (\Throwable $e) {}

                if ($bucket !== 'cancelled' && $bucket !== 'returned') {
                    $activeOrders++;
                    $totalRevenue += $grand;
                    if ($createdDateIst && $createdDateIst >= $monthStart) {
                        $monthRevenue += $grand;
                        $monthOrders++;
                    }
                    if ($createdDateIst && $createdDateIst === $todayDate) {
                        $todayRevenue += $grand;
                        $todayOrders++;
                    }
                }

                $track = $tracksByOrderNo->get($ord->orderno);
                $hasInvoiceNo = !empty($track?->invoiceno) && strtoupper(trim((string) $track->invoiceno)) !== 'NA';
                $hasLr = !empty($track?->lrno) && strtoupper(trim((string) $track->lrno)) !== 'NA';

                if (in_array($bucket, ['order_processing', 'out_for_delivery'], true) && (!$hasInvoiceNo || !$hasLr)) {
                    $pendingDispatchDocs++;
                }

                if ($bucket === 'order_received') {
                    $pendingForModal->push($ord);
                }

                if (count($recentOrders) < 8) {
                    $buyerName = (string) ($customerNames->get($ord->customer_id) ?? '');
                    $buyerCity = '';
                    $addr = json_decode((string) ($ord->shippingaddress ?? ''), true);
                    if (is_array($addr)) {
                        if ($buyerName === '' && !empty($addr['name'])) {
                            $buyerName = trim((string) $addr['name']);
                        }
                        $buyerCity = trim(implode(', ', array_filter([
                            $addr['city'] ?? '',
                            $addr['state'] ?? '',
                        ])));
                    }

                    $recentOrders[] = [
                        'orderno'       => $ord->orderno,
                        'created_ist'   => Helper::formatIndianDateTime($ord->created_at, 'd M Y, h:i A'),
                        'buyer_name'    => $buyerName !== '' ? $buyerName : 'Registered Buyer',
                        'buyer_city'    => $buyerCity,
                        'grandtotal'    => $grand,
                        'status_label'  => $this->displayLabelForBucket($bucket, $rawStatus),
                        'bucket'        => $bucket,
                        'has_invoice'   => $hasInvoiceNo,
                        'invoice_no'    => $hasInvoiceNo ? (string) $track->invoiceno : null,
                        'lr_no'         => $hasLr ? (string) $track->lrno : null,
                    ];
                }
            }

            $topProducts = $this->buildTopProducts($paidOrders, $latestStatuses);

            return [
                'total_orders'             => $paidOrders->count(),
                'active_orders'            => $activeOrders,
                'total_revenue'            => round($totalRevenue, 2),
                'month_revenue'            => round($monthRevenue, 2),
                'today_revenue'            => round($todayRevenue, 2),
                'today_orders'             => $todayOrders,
                'month_orders'             => $monthOrders,
                'avg_order_value'          => $activeOrders > 0 ? round($totalRevenue / $activeOrders, 2) : 0.0,
                'order_received'           => $buckets['order_received'],
                'order_processing'         => $buckets['order_processing'],
                'out_for_delivery'         => $buckets['out_for_delivery'],
                'delivered'                => $buckets['delivered'],
                'cancelled_rejected'       => $buckets['cancelled'],
                'pending_dispatch_docs'    => $pendingDispatchDocs,
                'recent_orders'            => $recentOrders,
                'top_products'             => $topProducts,
                'pending_orders_for_modal' => $pendingForModal,
            ];
        } catch (\Throwable $e) {
            return $default;
        }
    }

    protected function displayLabelForBucket(string $bucket, string $rawStatus): string
    {
        return match ($bucket) {
            'order_received'   => 'Order Received',
            'order_processing' => 'Order Processing',
            'out_for_delivery' => 'Out For Delivery',
            'delivered'        => 'Successfully Delivered',
            'cancelled'        => ucwords(strtolower($rawStatus)),
            'returned'         => 'Returned',
            default            => $rawStatus !== '' ? $rawStatus : 'Order Received',
        };
    }

    protected function buildTopProducts($paidOrders, $latestStatuses): array
    {
        if (!Schema::hasTable('orderdetail')) {
            return [];
        }

        $activeOrderNos = $paidOrders
            ->filter(function ($ord) use ($latestStatuses) {
                $st = $latestStatuses->get($ord->orderno)?->status ?? 'Order Received';
                $b = static::normalizePipelineBucket($st);
                return $b !== 'cancelled' && $b !== 'returned';
            })
            ->pluck('orderno')
            ->filter()
            ->values()
            ->all();

        if (empty($activeOrderNos)) {
            return [];
        }

        $rows = DB::table('orderdetail')
            ->whereIn('orderno', $activeOrderNos)
            ->get(['product_id', 'productname', 'attribute']);

        $aggregated = [];
        foreach ($rows as $row) {
            $key = (string) ($row->product_id ?: $row->productname ?: 'Item');
            if (!isset($aggregated[$key])) {
                $aggregated[$key] = [
                    'name'        => (string) ($row->productname ?: 'Factory Product'),
                    'units'       => 0,
                    'order_count' => 0,
                    'value'       => 0.0,
                ];
            }
            $aggregated[$key]['order_count']++;

            $attrs = json_decode((string) ($row->attribute ?? ''), true);
            if (is_array($attrs)) {
                $list = array_is_list($attrs) ? $attrs : [$attrs];
                foreach ($list as $attr) {
                    if (!is_array($attr)) {
                        continue;
                    }
                    $qty = (int) ($attr['qty'] ?? 1);
                    $lineTotal = (float) ($attr['totalprice'] ?? $attr['amntaftrcoupn'] ?? ((float) ($attr['prprice'] ?? 0) * max(1, $qty)));
                    $aggregated[$key]['units'] += max(1, $qty);
                    $aggregated[$key]['value'] += $lineTotal;
                }
            }
        }

        usort($aggregated, fn ($a, $b) => $b['value'] <=> $a['value']);
        return array_slice($aggregated, 0, 5);
    }

    protected function buildCatalogueMetrics(int $sellerUserId): array
    {
        $productsTotal = 0;
        $productsApproved = 0;
        $productsPending = 0;
        $productsNeedsFix = 0;
        $skuCount = 0;
        $brandsTotal = 0;
        $brandsApproved = 0;
        $brandsPending = 0;

        try {
            $productTable = (new Product())->getTable();
            if (Schema::hasTable($productTable)) {
                $products = Product::where('user_id', $sellerUserId)->get(['id', 'status', 'approval_status']);
                $productsTotal = $products->count();
                foreach ($products as $p) {
                    $app = strtolower(trim((string) ($p->approval_status ?? '')));
                    $st = strtolower(trim((string) ($p->status ?? '')));
                    if ($app === 'approved' || ($app === '' && in_array($st, ['active', '1'], true))) {
                        $productsApproved++;
                    } elseif (in_array($app, ['corrections_requested', 'rejected'], true)) {
                        $productsNeedsFix++;
                    } else {
                        $productsPending++;
                    }
                }

                $attrTable = (new ProductAttributes())->getTable();
                if (Schema::hasTable($attrTable) && $productsTotal > 0) {
                    $skuCount = ProductAttributes::whereIn('product_id', $products->pluck('id'))->count();
                }
            }
        } catch (\Throwable $e) {}

        try {
            $brandTable = (new Brand())->getTable();
            if (Schema::hasTable($brandTable)) {
                $brands = Brand::where('user_id', $sellerUserId)->get(['id', 'status']);
                $brandsTotal = $brands->count();
                foreach ($brands as $b) {
                    if (in_array(strtolower(trim((string) $b->status)), ['active', '1'], true)) {
                        $brandsApproved++;
                    } else {
                        $brandsPending++;
                    }
                }
            }
        } catch (\Throwable $e) {}

        return [
            'products_total'     => $productsTotal,
            'products_approved'  => $productsApproved,
            'products_pending'   => $productsPending,
            'products_needs_fix' => $productsNeedsFix,
            'sku_count'          => $skuCount,
            'brands_total'       => $brandsTotal,
            'brands_approved'    => $brandsApproved,
            'brands_pending'     => $brandsPending,
        ];
    }

    protected function buildMarketingAndBankMetrics(int $sellerUserId): array
    {
        $activeCoupons = 0;
        $activeAds = 0;
        $hasBank = false;
        $bankLabel = null;

        try {
            $couponTable = (new Coupon())->getTable();
            if (Schema::hasTable($couponTable)) {
                $activeCoupons = Coupon::where('user_id', $sellerUserId)
                    ->whereIn('status', ['Active', 'active', '1', 1])
                    ->whereDate('expiry', '>=', now('Asia/Kolkata')->toDateString())
                    ->count();
            }
        } catch (\Throwable $e) {}

        try {
            $adTable = (new Advertisement())->getTable();
            if (Schema::hasTable($adTable)) {
                $activeAds = Advertisement::where('user_id', $sellerUserId)
                    ->whereIn('status', ['Active', 'active', '1', 1])
                    ->count();
            }
        } catch (\Throwable $e) {}

        try {
            $bankTable = (new BankDetails())->getTable();
            if (Schema::hasTable($bankTable)) {
                $bank = BankDetails::where('user_id', $sellerUserId)
                    ->orderByDesc('isprimary')
                    ->orderByDesc('id')
                    ->first();
                if ($bank) {
                    $hasBank = true;
                    $acc = (string) ($bank->accountno ?? '');
                    $mask = strlen($acc) >= 4 ? '•••• ' . substr($acc, -4) : $acc;
                    $bankLabel = trim(($bank->bankname ?? 'Bank') . ' ' . $mask);
                }
            }
        } catch (\Throwable $e) {}

        return [
            'active_coupons' => $activeCoupons,
            'active_ads'     => $activeAds,
            'has_bank'       => $hasBank,
            'bank_label'     => $bankLabel,
        ];
    }

    protected function buildPayoutMetrics(int $sellerUserId): ?array
    {
        try {
            if (!Schema::hasTable('seller_settlements')) {
                return null;
            }
            $this->payoutService->syncOverdueSettlements($sellerUserId);
            return $this->payoutService->getSellerSummary($sellerUserId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function countOpenReturns(int $sellerUserId): int
    {
        try {
            if (!Schema::hasTable('return_requests')) {
                return 0;
            }
            return ReturnRequest::where('seller_user_id', $sellerUserId)
                ->whereIn('status', [
                    ReturnRequest::STATUS_REQUESTED,
                    ReturnRequest::STATUS_SELLER_RESPONSE_PENDING,
                ])
                ->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    protected function resolveCompanyLogoUrl(?Company $company): ?string
    {
        if (!$company) {
            return null;
        }
        $raw = trim((string) ($company->logo ?: $company->photo ?: ''));
        if ($raw === '' || strtolower($raw) === 'null' || strtolower($raw) === 'default.png') {
            return null;
        }
        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
            return $raw;
        }
        return asset('storage/' . ltrim($raw, '/'));
    }
}
