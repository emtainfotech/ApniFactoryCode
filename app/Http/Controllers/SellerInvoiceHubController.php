<?php

namespace App\Http\Controllers;

use App\Helper\Helper;
use App\Models\Order;
use App\Models\SellerFulfilment;
use App\Models\SellerSettlement;
use App\Services\CommissionSettlementInvoiceService;
use App\Services\OrderWindowPolicyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SellerInvoiceHubController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $sellerId = ($user && method_exists($user, 'resolveSellerUserId'))
            ? $user->resolveSellerUserId()
            : (int) Auth::id();
        $activeTab = $request->query('tab', 'order-invoices');
        if (!in_array($activeTab, ['order-invoices', 'commission', 'seller-invoices', 'marketing'], true)) {
            $activeTab = 'order-invoices';
        }

        $orders = Order::where('user_id', $sellerId)
            ->paidOrders()
            ->with(['customer', 'sellerFulfilment', 'settlement', 'orderdetails'])
            ->orderByDesc('id')
            ->get();

        $orderIds = $orders->pluck('id')->all();
        $orderNos = $orders->pluck('orderno')->filter()->all();

        $tracksByOrderId = !empty($orderIds) && Schema::hasTable('order_tracks')
            ? DB::table('order_tracks')->whereIn('order_id', $orderIds)->get()->keyBy('order_id')
            : collect();

        $statusesByOrderNo = !empty($orderNos) && Schema::hasTable('order_status')
            ? DB::table('order_status')->whereIn('order_no', $orderNos)->orderBy('id', 'asc')->get()->groupBy('order_no')
            : collect();

        $windowService = app(OrderWindowPolicyService::class);
        $statementService = app(CommissionSettlementInvoiceService::class);

        $orderRows = [];
        foreach ($orders as $order) {
            $track = $tracksByOrderId->get($order->id);
            $fulfilment = $order->sellerFulfilment;
            $statusHistory = $statusesByOrderNo->get($order->orderno) ?? collect();
            $latestStatus = $statusHistory->last()?->status ?? 'Pending';
            $cancelWin = $windowService->computeCancelWindow($order, $statusHistory, $fulfilment, $track);

            $rawInvNo = trim((string) ($track?->invoiceno ?? $fulfilment?->seller_invoice_no ?? ''));
            $sellerInvoiceNo = ($rawInvNo !== '' && strtoupper($rawInvNo) !== 'NA') ? $rawInvNo : null;
            $rawInvPath = trim((string) ($track?->invoice ?? $fulfilment?->seller_invoice_path ?? ''));
            $sellerInvoiceUrl = ($rawInvPath !== '' && strtoupper($rawInvPath) !== 'NA') ? Helper::imageUrl($rawInvPath) : null;

            $rawLrNo = trim((string) ($track?->lrno ?? $fulfilment?->lr_number ?? ''));
            $lrNo = ($rawLrNo !== '' && strtoupper($rawLrNo) !== 'NA') ? $rawLrNo : null;
            $rawBilty = trim((string) ($track?->billty ?? $fulfilment?->lr_document_path ?? ''));
            $biltyUrl = ($rawBilty !== '' && strtoupper($rawBilty) !== 'NA') ? Helper::imageUrl($rawBilty) : null;

            $transName = trim((string) ($track?->transname ?? $fulfilment?->transporter_name ?? ''));
            $transContact = trim((string) ($track?->transcontact ?? $fulfilment?->transporter_contact ?? ''));

            $orderRows[] = [
                'order'                   => $order,
                'buyer_name'              => $order->customer?->name ?? 'Buyer',
                'buyer_city'              => $order->customer?->location ?? '',
                'items_count'             => $order->orderdetails->count(),
                'apni_order_invoice_no'   => '—',
                'order_details_pdf_url'   => route('order.orderinvoice', ['order' => $order->id, 'doc' => 'order_details']),
                'order_invoice_pdf_url'   => route('order.orderinvoice', ['order' => $order->id, 'doc' => 'invoice']),
                'order_detail_url'        => route('order.detail', $order->id),
                'ewaybill_no'             => trim((string) ($track?->ewaybillno ?? $fulfilment?->ewaybill_no ?? '')) ?: null,
                'latest_status'           => $latestStatus,
                'is_delivered'            => (bool) ($cancelWin['is_delivered'] ?? false),
                'cancel_open'             => (bool) ($cancelWin['eligible'] ?? false),
                'cancel_reason'           => $cancelWin['reason'] ?? '',
                'seller_invoice_no'       => $sellerInvoiceNo,
                'seller_invoice_url'      => $sellerInvoiceUrl,
                'transporter_name'        => ($transName !== '' && strtoupper($transName) !== 'NA') ? $transName : null,
                'transporter_contact'     => ($transContact !== '' && strtoupper($transContact) !== 'NA') ? $transContact : null,
                'lr_number'               => $lrNo,
                'bilty_url'               => $biltyUrl,
                'settlement'              => $order->settlement,
            ];
        }

        // Commission & Settlement Statements issued by Admin for this seller
        $settlements = SellerSettlement::where('seller_user_id', $sellerId)
            ->with(['order.customer'])
            ->orderByDesc('id')
            ->get();

        $settlementStatements = [];
        $coveredOrderNos = [];
        foreach ($settlements as $st) {
            $payload = $statementService->buildStatementDataFromSettlement($st);
            $coveredOrderNos[] = (string) ($st->order?->orderno ?? '');
            $settlementStatements[] = [
                'settlement' => $st,
                'payload'    => $payload,
                'pdf_url'    => route('settlement.statement.pdf', $st->id),
            ];
        }

        // Fallback legacy wallet settlement records that don't yet have a seller_settlement row
        $legacyWallets = Schema::hasTable('wallet')
            ? DB::table('wallet')
                ->where('user_id', $sellerId)
                ->where('credit', '>', 0)
                ->when(!empty(array_filter($coveredOrderNos)), fn ($q) => $q->whereNotIn('orderno', array_filter($coveredOrderNos)))
                ->orderByDesc('id')
                ->get()
            : collect();

        // Marketing Invoices placeholder for upcoming CRM integration (intentionally empty)
        $marketingInvoices = collect();

        return view('seller.invoices.index', [
            'title'                => 'Invoices, Logistics & Settlement Statements',
            'activeTab'            => $activeTab,
            'orderRows'            => $orderRows,
            'settlementStatements' => $settlementStatements,
            'legacyWallets'        => $legacyWallets,
            'marketingInvoices'    => $marketingInvoices,
        ]);
    }

    public function uploadSellerInvoice(Request $request, int|string $orderIdentifier): RedirectResponse
    {
        $order = is_numeric($orderIdentifier)
            ? (Order::find($orderIdentifier) ?: Order::where('orderno', $orderIdentifier)->first())
            : Order::where('orderno', $orderIdentifier)->first();

        if (!$order) {
            abort(404, 'Order not found.');
        }

        $user = Auth::user();
        $sellerId = $user && method_exists($user, 'resolveSellerUserId') ? $user->resolveSellerUserId() : (int) ($user?->id ?? 0);
        if (!$user || (!$user->isAdmin() && (int) $order->user_id !== $sellerId)) {
            abort(403, 'Unauthorized.');
        }

        $validated = $request->validate([
            'invoiceno'     => 'required|string|max:100',
            'transname'     => 'required|string|max:255',
            'transcontact'  => 'required|string|max:64',
            'lrno'          => 'required|string|max:100',
            'ewaybillno'    => 'nullable|string|max:100',
            'invoice_file'  => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',
            'builty_file'   => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',
            'ewaybill_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',
            'anote'         => 'nullable|string|max:1000',
        ]);

        $record = DB::table('order_tracks')->where('order_id', $order->id)->first();
        $invoicePath = $request->hasFile('invoice_file')
            ? \App\Helper\Helper::storeUploadedDocument($request->file('invoice_file'), 'tracking')
            : ($record?->invoice ?? 'NA');
        $billtyPath = $request->hasFile('builty_file')
            ? \App\Helper\Helper::storeUploadedDocument($request->file('builty_file'), 'tracking')
            : ($record?->billty ?? 'NA');
        $ewayPath = $request->hasFile('ewaybill_file')
            ? \App\Helper\Helper::storeUploadedDocument($request->file('ewaybill_file'), 'tracking')
            : ($record?->ewaybill_file ?? null);
        $ewayNo = trim((string) ($validated['ewaybillno'] ?? ($record?->ewaybillno ?? '')));

        $trackData = [
            'order_id'      => $order->id,
            'orderno'       => $order->orderno,
            'invoiceno'     => trim((string) $validated['invoiceno']),
            'ewaybillno'    => $ewayNo !== '' ? $ewayNo : null,
            'ewaybill_file' => $ewayPath,
            'transname'     => trim((string) $validated['transname']),
            'transcontact'  => trim((string) $validated['transcontact']),
            'lrno'          => trim((string) $validated['lrno']),
            'text'          => trim((string) ($validated['anote'] ?? ($record?->text ?? 'Seller Invoice & Transport Uploaded'))),
            'status'        => $record?->status ?? '1',
            'creditamnt'    => $record?->creditamnt ?? '0',
            'invoice'       => $invoicePath,
            'billty'        => $billtyPath,
        ];

        \App\Helper\Helper::upsertOrderTrack((int) $order->id, $trackData, (string) $order->orderno);

        app(OrderController::class)->syncOrderInvoiceAndTrackingLinkage($order, [
            'invoiceno'     => $trackData['invoiceno'],
            'invoice_path'  => $invoicePath,
            'ewaybillno'    => $trackData['ewaybillno'] ?? '',
            'ewaybill_file' => $ewayPath ?? '',
            'transname'     => $trackData['transname'],
            'transcontact'  => $trackData['transcontact'],
            'lrno'          => $trackData['lrno'],
            'billty'        => $billtyPath,
        ]);

        return redirect()
            ->route('seller.invoices.index', ['tab' => 'seller-invoices'])
            ->with('success', "Seller Invoice #{$trackData['invoiceno']} & L.R. #{$trackData['lrno']} saved and linked to Order #{$order->orderno}.");
    }
}
