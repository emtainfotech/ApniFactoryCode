<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Whatsappmsg;
use App\Traits\WhatsappTraits;
use Illuminate\Http\Request;

class WhatsappmsgController extends Controller
{
    use WhatsappTraits;

    /**
     * List configured WhatsApp templates from DB merged with built-in Meta template defaults.
     */
    public function index()
    {
        $catalog = static::getDefaultTemplateCatalog();
        $rows = [];
        try {
            $rows = Whatsappmsg::orderBy('id', 'asc')->get()->keyBy('actionon')->toArray();
        } catch (\Throwable $e) {
            $rows = [];
        }

        $merged = [];
        foreach ($catalog as $actionon => $meta) {
            $dbRow = $rows[$actionon] ?? null;
            $merged[] = [
                'id'         => $dbRow['id'] ?? null,
                'actionon'   => $actionon,
                'template'   => !empty($dbRow['template']) ? $dbRow['template'] : $meta['template'],
                'templateid' => !empty($dbRow['templateid']) ? $dbRow['templateid'] : $meta['language'],
                'variables'  => !empty($dbRow['variables']) ? $dbRow['variables'] : $meta['variables'],
                'label'      => $meta['label'],
                'source'     => $dbRow ? 'database' : 'env_default',
            ];
            unset($rows[$actionon]);
        }

        foreach ($rows as $actionon => $dbRow) {
            $merged[] = [
                'id'         => $dbRow['id'] ?? null,
                'actionon'   => $actionon,
                'template'   => $dbRow['template'] ?? '',
                'templateid' => $dbRow['templateid'] ?? 'en',
                'variables'  => $dbRow['variables'] ?? '',
                'label'      => ucwords(str_replace('_', ' ', $actionon)),
                'source'     => 'database',
            ];
        }

        return response()->json([
            'status' => true,
            'code'   => 100,
            'msg'    => 'WhatsApp templates loaded',
            'data'   => $merged,
        ]);
    }

    /**
     * Dispatch an approved Meta WhatsApp template message by `actionon` or explicit `template_name`.
     */
    public function sendTemplate(Request $request)
    {
        $actionon = trim((string)$request->input('actionon', 'order_status'));
        $mobile = trim((string)($request->input('mobile') ?? $request->input('whatsappno') ?? ''));
        $customerId = (int)$request->input('customer_id', 0);
        $orderNo = trim((string)$request->input('order_no', ''));
        $templateName = $request->filled('template_name') ? trim((string)$request->input('template_name')) : null;
        $language = $request->filled('language') ? trim((string)$request->input('language')) : null;

        if ($mobile === '' && $customerId > 0) {
            $customer = Customer::find($customerId);
            if ($customer) {
                $mobile = trim((string)($customer->whatsappno ?: $customer->mobile));
            }
        }

        if ($mobile === '' && $orderNo !== '') {
            $order = Order::where('orderno', $orderNo)->first();
            if ($order && !empty($order->customer_id)) {
                $customer = Customer::find($order->customer_id);
                if ($customer) {
                    $mobile = trim((string)($customer->whatsappno ?: $customer->mobile));
                }
            }
        }

        if ($mobile === '') {
            return response()->json([
                'status' => false,
                'code'   => 400,
                'msg'    => 'Recipient mobile or customer_id is required',
                'data'   => null,
            ], 400);
        }

        $bodyParams = $request->input('params', []);
        $headerParams = $request->input('header_params', []);
        $buttonParams = $request->input('button_params', []);

        if (is_string($bodyParams)) {
            $decoded = json_decode($bodyParams, true);
            $bodyParams = is_array($decoded) ? $decoded : array_values(array_filter(array_map('trim', explode(',', $bodyParams))));
        }
        if (is_string($headerParams)) {
            $decoded = json_decode($headerParams, true);
            $headerParams = is_array($decoded) ? $decoded : array_values(array_filter(array_map('trim', explode(',', $headerParams))));
        }
        if (is_string($buttonParams)) {
            $decoded = json_decode($buttonParams, true);
            $buttonParams = is_array($decoded) ? $decoded : array_values(array_filter(array_map('trim', explode(',', $buttonParams))));
        }

        if (empty($bodyParams) && $orderNo !== '' && in_array($actionon, ['order_status', 'order_placed', 'ordertransection_success', 'trackingdetail_updated'], true)) {
            $order = Order::where('orderno', $orderNo)->first();
            $statusText = trim((string)$request->input('status', $order->status ?? 'Processing'));
            $noteText = trim((string)$request->input('note', 'Thank you for shopping with Apni Factory.'));
            $headerParams = ['orderno' => $orderNo];
            $bodyParams = [
                'orderno' => $orderNo,
                'status'  => $statusText,
                'date'    => date('M j, Y'),
                'note'    => $noteText,
            ];
        }

        $res = static::sendTemplateByAction(
            $mobile,
            $actionon,
            is_array($bodyParams) ? $bodyParams : [],
            is_array($headerParams) ? $headerParams : [],
            is_array($buttonParams) ? $buttonParams : [],
            $templateName,
            $language
        );

        return response()->json([
            'status' => !empty($res['sent']),
            'code'   => !empty($res['sent']) ? 100 : 500,
            'msg'    => !empty($res['sent'])
                ? 'WhatsApp template message sent successfully'
                : ($res['error'] ?? 'Could not send WhatsApp template message'),
            'data'   => $res,
        ]);
    }
}
