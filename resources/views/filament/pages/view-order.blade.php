<x-filament::page>
    <style>
         .inline{display: inline-block;}
    </style> 
    <div class="space-y-6">
        @if(!empty($rejection))
        <!-- Rejection / Cancellation Notice (Admin Visibility) -->
        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg shadow">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div class="ml-3 w-full">
                    <h3 class="text-sm font-bold text-red-800 uppercase tracking-wider">
                        Order {{ $rejection->status }} Alert
                    </h3>
                    <div class="mt-2 text-sm text-red-700">
                        <p><strong>Reason:</strong> {{ $rejection->msg ?? 'No explicit reason provided.' }}</p>
                        <p class="mt-1 text-xs text-red-600"><strong>Logged At:</strong> {{ \Carbon\Carbon::parse($rejection->created_at)->format('d M Y, h:i A') }}</p>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Order Details -->
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg leading-6 font-medium text-gray-900">Order Details</h3>
                    @if(!empty($rejection))
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                            🔴 Rejected / Cancelled
                        </span>
                    @else
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            🟢 Active Order
                        </span>
                    @endif
                </div>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Order Number</dt>
                        <dd class="mt-1 text-lg font-bold text-gray-900">{{ $record->orderno }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Order Date</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $record->created_at->format('d M Y, H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Logistics Invoice / L.R. No.</dt>
                        <dd class="mt-1 text-sm text-gray-900 font-semibold">{{ $track->invoiceno ?? ($track->lrno ?? 'Pending Dispatch') }}</dd>
                    </div>
                </div>
            </div>
        </div>

        <!-- Customer & Seller Performance Information -->
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg leading-6 font-medium text-gray-900">Party & Performance Information</h3>
                    <div class="flex gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                            Total Seller Orders: {{ $totalSellerOrders ?? 0 }}
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ ($rejectionRate ?? 0) > 15 ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800' }}">
                            Rejection Rate: {{ $rejectionRate ?? 0 }}% ({{ $rejectedSellerOrders ?? 0 }} rejected)
                        </span>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500 inline">Customer Name</dt>:
                        <dd class="mt-1 text-sm text-gray-900 inline font-medium">{{ $record->customer?->name ?? 'N/A' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 inline">Seller Name</dt>:
                        <dd class="mt-1 text-sm text-gray-900 inline font-medium">{{ $seller?->name ?? 'N/A' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 inline">Customer Phone</dt>:
                        <dd class="mt-1 text-sm text-gray-900 inline">{{ $record->customer?->phone ?? 'N/A' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 inline">Seller GST</dt>:
                        <dd class="mt-1 text-sm text-gray-900 inline">{{ $seller?->gst ?? 'N/A' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 inline">Customer Email</dt>:
                        <dd class="mt-1 text-sm text-gray-900 inline">{{ $record->customer?->email ?? 'N/A' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 inline">Seller Mobile</dt>:
                        <dd class="mt-1 text-sm text-gray-900 inline">{{ $seller?->mobile ?? 'N/A' }}</dd>
                    </div>
                </div>
            </div>
        </div>
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Billing Address</h3>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    @php
                        $rawAddress = $record->address;
                        $address = is_string($rawAddress) ? json_decode($rawAddress, true) : (is_array($rawAddress) ? $rawAddress : null);
                    @endphp
                    @if(!empty($address) && (is_array($address) || is_object($address)))
                        @foreach($address as $key => $ad)
                            <div>
                                <dt class="text-sm font-medium text-gray-500 inline">{{ ucwords(str_replace('_', ' ', $key)) }}</dt>:
                                <dd class="mt-1 text-sm text-gray-900 inline font-medium">{{ is_scalar($ad) ? $ad : json_encode($ad) }}</dd>
                            </div>
                        @endforeach
                    @elseif(!empty($record->address))
                        <div class="col-span-2">
                            <p class="text-sm text-gray-900">{{ $record->address }}</p>
                        </div>
                    @else
                        <div class="col-span-2">
                            <p class="text-sm text-gray-500 italic">No billing address details recorded for this order.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Order Summary</h3>
                
                <!-- Financial Summary -->
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-3 mb-6">
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <dt class="text-sm font-medium text-blue-600">Net Amount</dt>
                        <dd class="mt-1 text-xl font-semibold text-blue-900">₹{{ number_format($record->netamount, 2) }}</dd>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <dt class="text-sm font-medium text-gray-600">Tax Amount</dt>
                        <dd class="mt-1 text-xl font-semibold text-gray-900">₹{{ number_format($record->taxamount, 2) }}</dd>
                    </div>
                    <div class="bg-green-50 p-4 rounded-lg">
                        <dt class="text-sm font-medium text-green-600">Grand Total</dt>
                        <dd class="mt-1 text-2xl font-bold text-green-900">₹{{ number_format($record->grandtotal, 2) }}</dd>
                    </div>
                </div>

                <!-- Coupon Details -->
                @if(($record->sellercouponamount && $record->sellercouponamount > 0) || ($record->admincouponamount && $record->admincouponamount > 0))
                <div class="border-t pt-4">
                    <h4 class="font-medium text-gray-900 mb-3">Discount Details</h4>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @if($record->sellercouponamount && $record->sellercouponamount > 0)
                        <div class="bg-orange-50 p-3 rounded-lg">
                            <dt class="text-sm font-medium text-orange-600">Seller Coupon Discount</dt>
                            <dd class="mt-1 text-lg font-semibold text-orange-900">-₹{{ number_format($record->sellercouponamount, 2) }}</dd>
                        </div>
                        @endif
                        
                        @if($record->admincouponamount && $record->admincouponamount > 0)
                        <div class="bg-orange-50 p-3 rounded-lg">
                            <dt class="text-sm font-medium text-orange-600">Admin Coupon Discount</dt>
                            <dd class="mt-1 text-lg font-semibold text-orange-900">-₹{{ number_format($record->admincouponamount, 2) }}</dd>
                        </div>
                        @endif
                    </div>
                </div>
                @endif
<?php /*
                <!-- Tax Details -->
                @if($record->taxdetail)
                <div class="border-t pt-4 mt-4">
                    <h4 class="font-medium text-gray-900 mb-2">Tax Details</h4>
                    <p class="text-sm text-gray-600">{{ $record->taxdetail }}</p>
                </div>
                @endif

                <!-- Admin Coupon Details -->
                @if($record->admincoupondetail)
                <div class="border-t pt-4 mt-4">
                    <h4 class="font-medium text-gray-900 mb-2">Admin Coupon Details</h4>
                    <p class="text-sm text-gray-600">{{ $record->admincoupondetail }}</p>
                </div>
                @endif
                */?>
            </div>
        </div>
  
        <!-- Product Details -->
        <div class="bg-white overflow-hidden shadow rounded-lg">  <div class="px-4 py-5 sm:p-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Product Details</h3>
                    <!-- Fallback product details display -->
                    <div class="bg-gray-50 p-4 rounded-lg">
  
                        <!-- Basic product info if available -->
                        @if($orderdetail && $orderdetail->count() > 0)
                        <div class="mt-4">
                            <h4 class="font-medium text-gray-900 mb-2">Order Items:</h4>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Item / Details</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Color</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Qty(box + pcs)</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rate</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">CMP Dis.</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Value</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Finalboxprice</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">GST</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sub Total</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                         @foreach($orderdetail as $od)  
                                        @php
                                            $att = !empty($od->attribute) ? (is_string($od->attribute) ? json_decode($od->attribute) : $od->attribute) : [];
                                        @endphp
                                        @if(!empty($att) && (is_array($att) || is_object($att)))
                                        @foreach($att as $attri)
                                          <tr>
                                          <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                           {{$od->productname ?? 'N/A'}}(  <b>{{$od->hsn ?? 'N/A'}}</b>)
                                          <br>
                                          <small class="text-muted">{{$od->brdcmpcat ?? ''}} </small>
                                          </td> 
                                              <td>{{$attri->color ?? 'N/A'}}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{$attri->qty ?? ($od->quantity ?? 1)}} ( {{$attri->boxpacking ?? '1 Box'}} )
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"> ₹{{ number_format($attri->prprice ?? 0, 2) }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"> ₹{{ number_format($attri->coupon ?? 0, 2) }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"> ₹{{ number_format($attri->amntaftrcoupn ?? 0, 2) }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"> ₹{{ number_format($attri->unitprice ?? 0, 2) }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"> {{ number_format($attri->tax ?? 0, 2) }}%</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"> ₹{{ number_format($attri->totalprice ?? 0, 2) }}</td>
                                          </tr>
                                         @endforeach
                                         @else
                                          <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{$od->productname ?? 'N/A'}} (<b>{{$od->hsn ?? 'N/A'}}</b>)
                                                <br>
                                                <small class="text-muted">{{$od->brdcmpcat ?? ''}}</small>
                                            </td>
                                            <td colspan="8" class="px-6 py-4 text-sm text-gray-500 italic">
                                                Quantity: {{ $od->quantity ?? 1 }}
                                            </td>
                                          </tr>
                                         @endif
                                         @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @endif
                    </div>
            </div>
         
        </div>
 <!-- Order track -->
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Order Tracking Details</h3>
                @if(!empty($track) && (is_array($track) || is_object($track)))
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                        @foreach($track as $key => $tr)
                            @continue(in_array($key, ['id', 'order_id'], true))
                            @php
                                $label = ucwords(str_replace('_', ' ', (string) $key));
                            @endphp
                            @if($key === 'billty' || $key === 'invoice')
                                <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                                    <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $label }}</dt>
                                    <dd class="mt-1 text-sm text-gray-900">
                                        @if(!empty($tr))
                                            <a href="{{ asset('storage/app/public/' . $tr) }}" target="_blank"
                                               class="inline-flex items-center text-blue-600 hover:text-blue-800 font-medium underline break-all">
                                                View {{ $label }}
                                            </a>
                                        @else
                                            <span class="text-gray-400">Not uploaded</span>
                                        @endif
                                    </dd>
                                </div>
                            @else
                                <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                                    <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $label }}</dt>
                                    <dd class="mt-1 text-sm font-medium text-gray-900 break-words">{{ !empty($tr) ? $tr : 'N/A' }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500 italic">No logistics tracking details recorded for this order yet.</p>
                @endif
            </div>
        </div>
        
 <!--Order status -->
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Order Status Details</h3>
                @if($status && $status->count() > 0)
                    <div class="mt-2 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Message</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created At</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Updated At</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($status as $orst)
                                    @php
                                        $stVal = strtolower(trim((string) ($orst->status ?? '')));
                                        $stStyle = str_contains($stVal, 'deliver') || str_contains($stVal, 'accept') || str_contains($stVal, 'complete')
                                            ? 'background:#dcfce7;color:#166534;'
                                            : (str_contains($stVal, 'reject') || str_contains($stVal, 'cancel')
                                                ? 'background:#fee2e2;color:#991b1b;'
                                                : 'background:#fef3c7;color:#92400e;');
                                    @endphp
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold" style="{{ $stStyle }}">
                                                {{ ucwords((string) ($orst->status ?? 'N/A')) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">{{ $orst->msg ?? 'N/A' }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $orst->created_at ?? 'N/A' }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $orst->updated_at ?? 'N/A' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-sm text-gray-500 italic">No status history recorded for this order yet.</p>
                @endif
            </div>
        </div>
        
 <!-- Order Transaction -->
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                @php
                    $txn = !empty($transections) ? (array) $transections : [];
                    $decodeJsonNested = static function ($value) use (&$decodeJsonNested) {
                        if (is_string($value)) {
                            $trimmed = trim($value);
                            if ($trimmed !== '' && ($trimmed[0] === '{' || $trimmed[0] === '[')) {
                                $decoded = json_decode($trimmed, true);
                                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                    return $decodeJsonNested($decoded);
                                }
                            }
                            return $value;
                        }
                        if (is_array($value)) {
                            foreach ($value as $k => $v) {
                                $value[$k] = $decodeJsonNested($v);
                            }
                        }
                        return $value;
                    };

                    $parsedTxnDetail = !empty($txn['txndetail']) ? $decodeJsonNested($txn['txndetail']) : [];
                    if (!is_array($parsedTxnDetail)) {
                        $parsedTxnDetail = [];
                    }

                    $parsedTxnResponse = !empty($txn['txnresponse']) ? $decodeJsonNested($txn['txnresponse']) : [];
                    if (!is_array($parsedTxnResponse)) {
                        $parsedTxnResponse = [];
                    }

                    $payuResult = data_get($parsedTxnResponse, 'payuResponse.result');
                    if (!is_array($payuResult)) {
                        $payuResult = [];
                    }

                    $payStatus = strtolower(trim((string) ($txn['status'] ?? 'pending')));
                    $payBadgeStyle = match (true) {
                        in_array($payStatus, ['success', 'captured', 'paid', 'completed'], true) => 'background:#dcfce7;color:#166534;border:1px solid #bbf7d0;',
                        in_array($payStatus, ['failed', 'failure', 'cancelled', 'canceled', 'error'], true) => 'background:#fee2e2;color:#991b1b;border:1px solid #fecaca;',
                        default => 'background:#fef3c7;color:#92400e;border:1px solid #fde68a;',
                    };

                    $verifyStatus = strtolower(trim((string) ($txn['verification_status'] ?? '')));
                    $reconStatus = strtolower(trim((string) ($txn['reconciliation_status'] ?? '')));

                    $gatewayMode = $parsedTxnDetail['mode'] ?? ($payuResult['mode'] ?? ($txn['txnmethod'] ?? 'Online'));
                    $pgType = $parsedTxnDetail['PG_TYPE'] ?? ($payuResult['PG_TYPE'] ?? null);
                    $bankCode = $parsedTxnDetail['bankcode'] ?? ($payuResult['bankcode'] ?? null);
                    $bankRef = $parsedTxnDetail['bank_ref_num'] ?? ($payuResult['bank_ref_num'] ?? null);
                    $mihpayId = $txn['gateway_payment_id'] ?? ($txn['txnid'] ?? ($payuResult['mihpayid'] ?? null));
                    $merchantVpa = $payuResult['merchantVpa'] ?? null;
                    $pgMerchantId = $payuResult['pgMerchantId'] ?? null;
                    $hashVerified = $parsedTxnDetail['hash_verified'] ?? null;
                    $paymentSource = $parsedTxnDetail['payment_source'] ?? ($payuResult['payment_source'] ?? null);
                    $gatewayMsg = $parsedTxnDetail['field9'] ?? ($payuResult['field9'] ?? null);
                    $errorMsg = $txn['failure_reason']
                        ?? (($parsedTxnDetail['error_Message'] ?? '') !== 'No Error' ? ($parsedTxnDetail['error_Message'] ?? null) : null);

                    $formatDate = static function ($dt): string {
                        if (empty($dt)) return 'N/A';
                        try {
                            return \Carbon\Carbon::parse($dt)->format('d M Y, h:i:s A');
                        } catch (\Throwable $e) {
                            return (string) $dt;
                        }
                    };
                @endphp

                <div class="flex flex-wrap items-center justify-between gap-3 mb-5 border-b border-gray-200 pb-4">
                    <div>
                        <h3 class="text-lg leading-6 font-semibold text-gray-900">Order Payment Details</h3>
                        @if(!empty($txn))
                            <p class="text-xs text-gray-500 mt-1">
                                Gateway: <span class="font-semibold uppercase text-gray-700">{{ $txn['gateway_name'] ?? 'PayU' }}</span>
                                @if(!empty($txn['order_no']))
                                    &bull; Order No: <span class="font-mono text-gray-700">{{ $txn['order_no'] }}</span>
                                @endif
                            </p>
                        @endif
                    </div>
                    @if(!empty($txn))
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide" style="{{ $payBadgeStyle }}">
                                {{ $txn['status'] ?? 'Unknown' }}
                            </span>
                            @if($verifyStatus !== '')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium"
                                      style="{{ $verifyStatus === 'verified' ? 'background:#dbeafe;color:#1e40af;border:1px solid #bfdbfe;' : 'background:#f3f4f6;color:#374151;border:1px solid #e5e7eb;' }}">
                                    Verification: {{ ucwords($verifyStatus) }}
                                </span>
                            @endif
                            @if($reconStatus !== '')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium"
                                      style="{{ $reconStatus === 'matched' ? 'background:#d1fae5;color:#065f46;border:1px solid #a7f3d0;' : 'background:#fef3c7;color:#92400e;border:1px solid #fde68a;' }}">
                                    Reconciliation: {{ ucwords(str_replace('_', ' ', $reconStatus)) }}
                                </span>
                            @endif
                        </div>
                    @endif
                </div>

                @if(!empty($txn))
                    <!-- Payment Highlight Cards -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
                        <div class="rounded-lg p-4" style="background:#f0fdf4;border:1px solid #bbf7d0;">
                            <dt class="text-xs font-semibold uppercase tracking-wider" style="color:#15803d;">Paid Amount</dt>
                            <dd class="mt-1 text-2xl font-bold" style="color:#14532d;">
                                ₹{{ number_format((float) ($txn['amount'] ?? 0), 2) }}
                                <span class="text-xs font-semibold" style="color:#15803d;">{{ strtoupper((string) ($txn['currency'] ?? 'INR')) }}</span>
                            </dd>
                        </div>
                        <div class="rounded-lg p-4" style="background:#eff6ff;border:1px solid #bfdbfe;">
                            <dt class="text-xs font-semibold uppercase tracking-wider" style="color:#1d4ed8;">Gateway Payment ID</dt>
                            <dd class="mt-1 text-sm font-mono font-bold break-all" style="color:#1e3a8a;">{{ $mihpayId ?? 'N/A' }}</dd>
                        </div>
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                            <dt class="text-xs font-semibold text-gray-600 uppercase tracking-wider">Payment Mode</dt>
                            <dd class="mt-1 text-sm font-bold text-gray-900">
                                {{ strtoupper((string) $gatewayMode) }}
                                @if(!empty($bankCode))
                                    <span class="text-xs font-normal text-gray-600">({{ $bankCode }})</span>
                                @endif
                            </dd>
                            @if(!empty($pgType))
                                <p class="text-xs text-gray-500 mt-0.5">{{ $pgType }}</p>
                            @endif
                        </div>
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                            <dt class="text-xs font-semibold text-gray-600 uppercase tracking-wider">Bank Reference / UTR</dt>
                            <dd class="mt-1 text-sm font-mono font-bold text-gray-900 break-all">{{ $bankRef ?? 'N/A' }}</dd>
                        </div>
                    </div>

                    @if(!empty($errorMsg) || !empty($txn['failure_code']))
                        <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg">
                            <p class="text-sm font-semibold text-red-800">
                                Payment Failure / Gateway Error
                                @if(!empty($txn['failure_code']))
                                    <span class="ml-2 font-mono text-xs bg-red-100 px-2 py-0.5 rounded">{{ $txn['failure_code'] }}</span>
                                @endif
                            </p>
                            @if(!empty($errorMsg))
                                <p class="text-sm text-red-700 mt-1">{{ $errorMsg }}</p>
                            @endif
                        </div>
                    @endif

                    <!-- Core Transaction Fields -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                            <dt class="text-xs font-medium text-gray-500 uppercase">Gateway Order ID / Txn Ref</dt>
                            <dd class="mt-1 text-sm font-mono font-semibold text-gray-900 break-all">{{ $txn['gateway_order_id'] ?? 'N/A' }}</dd>
                        </div>
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                            <dt class="text-xs font-medium text-gray-500 uppercase">Transaction ID (txnid)</dt>
                            <dd class="mt-1 text-sm font-mono font-semibold text-gray-900 break-all">{{ $txn['txnid'] ?? 'N/A' }}</dd>
                        </div>
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                            <dt class="text-xs font-medium text-gray-500 uppercase">Payment Reference</dt>
                            <dd class="mt-1 text-sm font-mono text-gray-900 break-all">{{ !empty($txn['payment_ref']) ? $txn['payment_ref'] : 'N/A' }}</dd>
                        </div>
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                            <dt class="text-xs font-medium text-gray-500 uppercase">Initiated At</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $formatDate($txn['initiated_at'] ?? $txn['created_at'] ?? null) }}</dd>
                        </div>
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                            <dt class="text-xs font-medium text-gray-500 uppercase">Callback Received At</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $formatDate($txn['callback_received_at'] ?? null) }}</dd>
                        </div>
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                            <dt class="text-xs font-medium text-gray-500 uppercase">Verified At</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $formatDate($txn['verified_at'] ?? null) }}</dd>
                        </div>
                        @if(!empty($gatewayMsg))
                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                                <dt class="text-xs font-medium text-gray-500 uppercase">Gateway Message</dt>
                                <dd class="mt-1 text-sm text-gray-900 break-words">{{ $gatewayMsg }}</dd>
                            </div>
                        @endif
                        @if(!empty($paymentSource))
                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                                <dt class="text-xs font-medium text-gray-500 uppercase">Payment Source</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ $paymentSource }}</dd>
                            </div>
                        @endif
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                            <dt class="text-xs font-medium text-gray-500 uppercase">Signature / Hash Verified</dt>
                            <dd class="mt-1 text-sm font-semibold {{ $hashVerified === true ? 'text-green-700' : 'text-gray-900' }}">
                                {{ $hashVerified === true ? 'Yes (Verified)' : ($hashVerified === false ? 'No' : (!empty($txn['gateway_signature']) ? 'Signature Stored' : 'N/A')) }}
                            </dd>
                        </div>
                        @if(!empty($merchantVpa) || !empty($pgMerchantId))
                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                                <dt class="text-xs font-medium text-gray-500 uppercase">Merchant VPA / PG Merchant ID</dt>
                                <dd class="mt-1 text-xs font-mono text-gray-900 break-all">
                                    {{ $merchantVpa ?? '' }}@if(!empty($merchantVpa) && !empty($pgMerchantId))<br>@endif{{ $pgMerchantId ?? '' }}
                                </dd>
                            </div>
                        @endif
                        @if(!empty($txn['gateway_captured_at']))
                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                                <dt class="text-xs font-medium text-gray-500 uppercase">Gateway Captured At</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ $formatDate($txn['gateway_captured_at']) }}</dd>
                            </div>
                        @endif
                        @if(!empty($txn['reconciled_at']) || !empty($txn['reconciliation_notes']))
                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                                <dt class="text-xs font-medium text-gray-500 uppercase">Reconciliation Details</dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ $formatDate($txn['reconciled_at'] ?? null) }}
                                    @if(!empty($txn['reconciliation_notes']))
                                        <span class="block text-xs text-gray-600 mt-0.5">{{ $txn['reconciliation_notes'] }}</span>
                                    @endif
                                </dd>
                            </div>
                        @endif
                    </div>

                    @if(!empty($parsedTxnDetail) || !empty($parsedTxnResponse))
                        <details class="border border-gray-200 rounded-lg bg-gray-50">
                            <summary class="cursor-pointer select-none px-4 py-3 text-sm font-medium text-gray-700 hover:text-gray-900">
                                View Formatted Gateway Payload (txndetail &amp; txnresponse)
                            </summary>
                            <div class="p-4 border-t border-gray-200 space-y-4">
                                @if(!empty($parsedTxnDetail))
                                    <div>
                                        <h4 class="text-xs font-semibold text-gray-600 uppercase tracking-wider mb-2">Transaction Detail (txndetail)</h4>
                                        <pre class="rounded-lg p-3 text-xs font-mono overflow-x-auto whitespace-pre-wrap break-all" style="background:#0f172a;color:#e2e8f0;">{{ json_encode($parsedTxnDetail, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </div>
                                @endif
                                @if(!empty($parsedTxnResponse))
                                    <div>
                                        <h4 class="text-xs font-semibold text-gray-600 uppercase tracking-wider mb-2">Gateway Response (txnresponse)</h4>
                                        <pre class="rounded-lg p-3 text-xs font-mono overflow-x-auto whitespace-pre-wrap break-all" style="background:#0f172a;color:#e2e8f0;">{{ json_encode($parsedTxnResponse, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </div>
                                @endif
                            </div>
                        </details>
                    @endif
                @else
                    <p class="text-sm text-gray-500 italic">No payment transaction details recorded for this order yet.</p>
                @endif
            </div>
        </div>
        <!-- Action Buttons -->
        <div class="flex justify-end space-x-3">
            <a href="{{ route('filament.resources.orders.index') }}" 
               class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded inline-flex items-center">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Back to Orders
            </a>
            
            @if(method_exists($record, 'canEdit') ? $record->canEdit() : true)
            <a href="{{ route('filament.resources.orders.edit', $record) }}" 
               class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded inline-flex items-center">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                </svg>
                Edit Order
            </a>
            @endif
        </div>
    </div>
</x-filament::page>