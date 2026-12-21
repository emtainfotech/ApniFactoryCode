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
                        <p class="mt-1 text-xs text-red-600"><strong>Logged At (IST):</strong> {{ \App\Helper\Helper::formatIndianDateTime($rejection->created_at ?? ($rejection->updated_at ?? null)) }}</p>
                    </div>
                </div>
            </div>
        </div>
        @endif

        @php
            $rawAddress = $record->address;
            $address = is_string($rawAddress) ? json_decode($rawAddress, true) : (is_array($rawAddress) ? $rawAddress : null);
            $customerPhone = $record->customer?->mobile
                ?? $record->customer?->phone
                ?? (is_array($address) ? ($address['phoneno'] ?? ($address['phone'] ?? ($address['mobile'] ?? null))) : null);
            $customerGst = $record->customer?->gst ?? ($record->customer?->gstno ?? null);
            $txnStatusTop = strtolower(trim((string) ($transections->status ?? '')));
            $txnStatusStyleTop = match (true) {
                in_array($txnStatusTop, ['success', 'captured', 'paid', 'completed'], true) => 'background:#dcfce7;color:#166534;border:1px solid #bbf7d0;',
                in_array($txnStatusTop, ['failed', 'failure', 'cancelled', 'canceled', 'error'], true) => 'background:#fee2e2;color:#991b1b;border:1px solid #fecaca;',
                $txnStatusTop !== '' => 'background:#fef3c7;color:#92400e;border:1px solid #fde68a;',
                default => 'background:#f3f4f6;color:#374151;border:1px solid #e5e7eb;',
            };
        @endphp

        <!-- Order Details -->
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <div class="flex flex-wrap justify-between items-center gap-3 mb-5 border-b border-gray-200 pb-4">
                    <h3 class="text-lg leading-6 font-semibold text-gray-900">Order Details</h3>
                    <div class="flex flex-wrap items-center gap-2">
                        @if($txnStatusTop !== '')
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold" style="{{ $txnStatusStyleTop }}">
                                Payment: {{ ucwords($txnStatusTop) }}
                            </span>
                        @endif
                        @if(!empty($rejection))
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold" style="background:#fee2e2;color:#991b1b;border:1px solid #fecaca;">
                                Rejected / Cancelled
                            </span>
                        @else
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold" style="background:#dcfce7;color:#166534;border:1px solid #bbf7d0;">
                                Active Order
                            </span>
                        @endif
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem;">
                    <div class="rounded-lg p-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Order Number</dt>
                        <dd class="mt-1 text-base font-mono font-bold text-gray-900">{{ $record->orderno }}</dd>
                    </div>
                    <div class="rounded-lg p-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Order Date (IST)</dt>
                        <dd class="mt-1 text-sm font-semibold text-gray-900">{{ \App\Helper\Helper::formatIndianDateTime($record->created_at ?? null, 'd M Y, h:i A', 'N/A') }}</dd>
                    </div>
                    <div class="rounded-lg p-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Logistics Invoice / L.R. No.</dt>
                        <dd class="mt-1 text-sm font-semibold text-gray-900">{{ $track->invoiceno ?? ($track->lrno ?? 'Pending Dispatch') }}</dd>
                    </div>
                </div>
            </div>
        </div>

        <!-- Party & Performance Information -->
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <div class="flex flex-wrap justify-between items-center gap-3 mb-5 border-b border-gray-200 pb-4">
                    <h3 class="text-lg leading-6 font-semibold text-gray-900">Party &amp; Performance Information</h3>
                    <div class="flex flex-wrap gap-2">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold" style="background:#dbeafe;color:#1e40af;border:1px solid #bfdbfe;">
                            Total Seller Orders: {{ $totalSellerOrders ?? 0 }}
                        </span>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold"
                              style="{{ ($rejectionRate ?? 0) > 15 ? 'background:#fee2e2;color:#991b1b;border:1px solid #fecaca;' : 'background:#f3f4f6;color:#374151;border:1px solid #e5e7eb;' }}">
                            Rejection Rate: {{ $rejectionRate ?? 0 }}% ({{ $rejectedSellerOrders ?? 0 }} rejected)
                        </span>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
                    <div class="rounded-lg p-4" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <h4 class="text-xs font-bold uppercase tracking-wider mb-3" style="color:#475569;">Buyer / Customer</h4>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500">Customer Name</span>
                                <span class="font-semibold text-gray-900 text-right">{{ $record->customer?->name ?? ($address['name'] ?? 'N/A') }}</span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500">Customer Phone</span>
                                <span class="font-medium text-gray-900 text-right">{{ !empty($customerPhone) ? $customerPhone : 'N/A' }}</span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500">Customer Email</span>
                                <span class="font-medium text-gray-900 text-right break-all">{{ $record->customer?->email ?? 'N/A' }}</span>
                            </div>
                            @if(!empty($customerGst))
                                <div class="flex justify-between gap-3">
                                    <span class="text-gray-500">Customer GST</span>
                                    <span class="font-mono font-medium text-gray-900 text-right">{{ $customerGst }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-lg p-4" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <h4 class="text-xs font-bold uppercase tracking-wider mb-3" style="color:#475569;">Seller / Factory</h4>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500">Seller Name</span>
                                <span class="font-semibold text-gray-900 text-right">{{ $seller?->name ?? 'N/A' }}</span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500">Seller Mobile</span>
                                <span class="font-medium text-gray-900 text-right">{{ $seller?->mobile ?? 'N/A' }}</span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500">Seller GSTIN</span>
                                <span class="font-mono font-medium text-gray-900 text-right">{{ $seller?->gst ?? 'N/A' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Billing Address -->
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                @php
                    $isBlankAddr = static function ($val): bool {
                        if ($val === null || $val === '') return true;
                        if (is_string($val)) {
                            $trimmed = strtolower(trim($val));
                            return in_array($trimmed, ['', 'null', 'na', 'n/a', 'none'], true);
                        }
                        return false;
                    };
                    $ignoredAddrKeys = ['id', 'address_id', 'customer_id', 'user_id', 'created_at', 'updated_at', 'deleted_at'];
                    $addrLabelMap = [
                        'name'         => 'Recipient Name',
                        'identityname' => 'Address Label',
                        'phoneno'      => 'Contact Phone',
                        'phone'        => 'Contact Phone',
                        'mobile'       => 'Mobile Number',
                        'landmark1'    => 'Street / Address Line 1',
                        'landmark2'    => 'Landmark / Address Line 2',
                        'city'         => 'City',
                        'state'        => 'State',
                        'pincode'      => 'Pincode',
                        'country'      => 'Country',
                        'location'     => 'GPS / Location',
                        'type'         => 'Delivery Mode',
                    ];
                @endphp

                <div class="flex flex-wrap justify-between items-center gap-3 mb-5 border-b border-gray-200 pb-4">
                    <h3 class="text-lg leading-6 font-semibold text-gray-900">Billing &amp; Delivery Address</h3>
                    @if(is_array($address) && !$isBlankAddr($address['type'] ?? null))
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wide" style="background:#e0f2fe;color:#0369a1;border:1px solid #bae6fd;">
                            {{ $address['type'] }}
                        </span>
                    @endif
                </div>

                @if(!empty($address) && is_array($address))
                    @php
                        $streetParts = array_values(array_filter([
                            $address['landmark1'] ?? null,
                            $address['landmark2'] ?? null,
                            $address['city'] ?? null,
                            $address['state'] ?? null,
                        ], static fn ($v) => !$isBlankAddr($v)));
                        $pin = !$isBlankAddr($address['pincode'] ?? null) ? $address['pincode'] : null;
                        $country = !$isBlankAddr($address['country'] ?? null) ? $address['country'] : null;
                        $recipient = !$isBlankAddr($address['name'] ?? null) ? $address['name'] : ($record->customer?->name ?? null);
                        $addrTag = !$isBlankAddr($address['identityname'] ?? null) ? $address['identityname'] : null;
                        $addrPhone = !$isBlankAddr($address['phoneno'] ?? null) ? $address['phoneno'] : ($address['phone'] ?? null);
                    @endphp

                    <div class="rounded-lg p-4 mb-4" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <div class="flex flex-wrap items-center gap-2">
                            @if(!empty($recipient))
                                <span class="text-base font-bold text-gray-900">{{ $recipient }}</span>
                            @endif
                            @if(!empty($addrTag))
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;">
                                    {{ $addrTag }}
                                </span>
                            @endif
                        </div>
                        @php
                            $formattedLine = implode(', ', $streetParts);
                            if (!empty($pin)) {
                                $formattedLine .= ($formattedLine !== '' ? ' - ' : '') . $pin;
                            }
                            if (!empty($country)) {
                                $formattedLine .= ($formattedLine !== '' ? ', ' : '') . $country;
                            }
                        @endphp
                        @if($formattedLine !== '')
                            <p class="mt-1.5 text-sm text-gray-700 leading-relaxed">{{ $formattedLine }}</p>
                        @endif
                        @if(!$isBlankAddr($addrPhone))
                            <p class="mt-1.5 text-xs font-medium text-gray-600">
                                Contact Phone: <span class="font-mono font-semibold text-gray-900">{{ $addrPhone }}</span>
                            </p>
                        @endif
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.75rem;">
                        @foreach($address as $key => $ad)
                            @continue(in_array(strtolower((string) $key), $ignoredAddrKeys, true))
                            @continue($isBlankAddr($ad))
                            @php
                                $niceLabel = $addrLabelMap[strtolower((string) $key)] ?? ucwords(str_replace('_', ' ', (string) $key));
                            @endphp
                            <div class="rounded-lg p-3" style="background:#ffffff;border:1px solid #e5e7eb;">
                                <dt class="text-xs font-medium text-gray-500 uppercase">{{ $niceLabel }}</dt>
                                <dd class="mt-1 text-sm font-semibold text-gray-900 break-words">
                                    {{ is_scalar($ad) ? $ad : json_encode($ad) }}
                                </dd>
                            </div>
                        @endforeach
                    </div>
                @elseif(!empty($record->address))
                    <div class="rounded-lg p-4" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <p class="text-sm text-gray-900">{{ $record->address }}</p>
                    </div>
                @else
                    <p class="text-sm text-gray-500 italic">No billing address details recorded for this order.</p>
                @endif
            </div>
        </div>

        <!-- Order Summary -->
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <h3 class="text-lg leading-6 font-semibold text-gray-900 mb-4">Order Summary</h3>
                
                <!-- Financial Summary -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem;" class="mb-4">
                    <div class="p-4 rounded-lg" style="background:#eff6ff;border:1px solid #bfdbfe;">
                        <dt class="text-xs font-semibold uppercase tracking-wider" style="color:#1d4ed8;">Net Amount (Taxable)</dt>
                        <dd class="mt-1 text-2xl font-bold" style="color:#1e3a8a;">₹{{ number_format((float) $record->netamount, 2) }}</dd>
                    </div>
                    <div class="p-4 rounded-lg" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <dt class="text-xs font-semibold uppercase tracking-wider" style="color:#475569;">Tax Amount (GST)</dt>
                        <dd class="mt-1 text-2xl font-bold text-gray-900">₹{{ number_format((float) $record->taxamount, 2) }}</dd>
                    </div>
                    <div class="p-4 rounded-lg" style="background:#f0fdf4;border:1px solid #bbf7d0;">
                        <dt class="text-xs font-semibold uppercase tracking-wider" style="color:#15803d;">Grand Total</dt>
                        <dd class="mt-1 text-2xl font-bold" style="color:#14532d;">₹{{ number_format((float) $record->grandtotal, 2) }}</dd>
                    </div>
                </div>

                <!-- Coupon Details -->
                @if(($record->sellercouponamount && $record->sellercouponamount > 0) || ($record->admincouponamount && $record->admincouponamount > 0))
                <div class="border-t border-gray-200 pt-4 mt-4">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Discount Details</h4>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                        @if($record->sellercouponamount && $record->sellercouponamount > 0)
                        <div class="p-3 rounded-lg" style="background:#fff7ed;border:1px solid #fed7aa;">
                            <dt class="text-xs font-semibold uppercase" style="color:#c2410c;">Seller Coupon Discount</dt>
                            <dd class="mt-1 text-lg font-bold" style="color:#7c2d12;">-₹{{ number_format((float) $record->sellercouponamount, 2) }}</dd>
                        </div>
                        @endif
                        
                        @if($record->admincouponamount && $record->admincouponamount > 0)
                        <div class="p-3 rounded-lg" style="background:#fff7ed;border:1px solid #fed7aa;">
                            <dt class="text-xs font-semibold uppercase" style="color:#c2410c;">Admin Coupon Discount</dt>
                            <dd class="mt-1 text-lg font-bold" style="color:#7c2d12;">-₹{{ number_format((float) $record->admincouponamount, 2) }}</dd>
                        </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </div>
  
        <!-- Product Details -->
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
                    <h3 class="text-lg leading-6 font-semibold text-gray-900">Product Details</h3>
                    @if($orderdetail && $orderdetail->count() > 0)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold" style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;">
                            {{ $orderdetail->count() }} {{ $orderdetail->count() === 1 ? 'Product Line' : 'Product Lines' }}
                        </span>
                    @endif
                </div>

                @if($orderdetail && $orderdetail->count() > 0)
                    <div class="overflow-x-auto border border-gray-200 rounded-lg">
                        <table class="min-w-full divide-y divide-gray-200" style="width: 100%;">
                            <thead style="background:#f8fafc;">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Item / Details</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Shade / Color</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Qty (Pack)</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Rate</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Discount</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Taxable Value</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Box / Unit Price</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">GST</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Sub Total</th>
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
                                                <td class="px-4 py-3 text-sm text-gray-900">
                                                    <div class="font-semibold text-gray-900">
                                                        {{ $od->productname ?? 'N/A' }}
                                                        @if(!empty($od->hsn))
                                                            <span class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded text-xs font-mono font-medium" style="background:#f1f5f9;color:#475569;">
                                                                HSN {{ $od->hsn }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    @if(!empty($od->brdcmpcat))
                                                        <div class="text-xs text-gray-500 mt-0.5">{{ $od->brdcmpcat }}</div>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-800">
                                                    @php
                                                        $shadeVisual = \App\Helper\Helper::resolveOrderShadeVisual($attri, isset($od->product_id) ? (int) $od->product_id : null);
                                                    @endphp
                                                    <div class="inline-flex items-center gap-2">
                                                        @if($shadeVisual['name'] !== 'N/A')
                                                            @if(!empty($shadeVisual['hex']))
                                                                <span class="inline-block rounded-full" style="width:14px;height:14px;background-color:{{ $shadeVisual['hex'] }};border:1.5px solid rgba(15,23,42,0.28);flex-shrink:0;" title="{{ $shadeVisual['name'] }} ({{ $shadeVisual['hex'] }})"></span>
                                                            @elseif(!empty($shadeVisual['image_url']))
                                                                <span class="inline-block rounded-full" style="width:14px;height:14px;background-image:url('{{ $shadeVisual['image_url'] }}');background-size:cover;background-position:center;border:1.5px solid rgba(15,23,42,0.28);flex-shrink:0;" title="{{ $shadeVisual['name'] }}"></span>
                                                            @endif
                                                        @endif
                                                        <span>{{ $shadeVisual['name'] }}</span>
                                                    </div>
                                                </td>
                                                @php
                                                    $linePricing = \App\Helper\Helper::resolveOrderLinePricing($attri, $od->quantity ?? 1);
                                                @endphp
                                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">
                                                    <span class="font-semibold">{{ $linePricing['qty'] }} {{ $linePricing['qty'] === 1 ? 'Box' : 'Boxes' }}</span>
                                                    <span class="block text-xs text-gray-500">({{ $linePricing['pack_label'] }}{{ $linePricing['box_pcs'] > 0 ? ' • ' . $linePricing['box_pcs'] . ($linePricing['box_pcs'] === 1 ? ' pc' : ' pcs') . '/box' : '' }})</span>
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900 text-right font-mono">
                                                    ₹{{ number_format($linePricing['rate'], 2) }}
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900 text-right font-mono">
                                                    ₹{{ number_format($linePricing['discount'], 2) }}
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900 text-right font-mono">
                                                    ₹{{ number_format($linePricing['after_disc'], 2) }}
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900 text-right font-mono">
                                                    ₹{{ number_format($linePricing['box_price'], 2) }}
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 text-right font-mono">
                                                    {{ number_format($linePricing['tax'], 2) }}%
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap text-sm font-bold text-gray-900 text-right font-mono">
                                                    ₹{{ number_format($linePricing['subtotal'], 2) }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr>
                                            <td class="px-4 py-3 text-sm text-gray-900">
                                                <div class="font-semibold text-gray-900">
                                                    {{ $od->productname ?? 'N/A' }}
                                                    @if(!empty($od->hsn))
                                                        <span class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded text-xs font-mono font-medium" style="background:#f1f5f9;color:#475569;">
                                                            HSN {{ $od->hsn }}
                                                        </span>
                                                    @endif
                                                </div>
                                                @if(!empty($od->brdcmpcat))
                                                    <div class="text-xs text-gray-500 mt-0.5">{{ $od->brdcmpcat }}</div>
                                                @endif
                                            </td>
                                            <td colspan="8" class="px-4 py-3 text-sm text-gray-500 italic">
                                                Quantity: {{ $od->quantity ?? 1 }}
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-sm text-gray-500 italic">No order line items recorded.</p>
                @endif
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
                    <div class="mt-2 overflow-x-auto border border-gray-200 rounded-lg">
                        <table class="min-w-full divide-y divide-gray-200" style="width: 100%;">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Message</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created At (IST)</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Updated At (IST)</th>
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
                                        <td class="px-6 py-4 text-sm text-gray-900">{{ !empty(trim((string) ($orst->msg ?? ''))) ? $orst->msg : '—' }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ \App\Helper\Helper::formatIndianDateTime($orst->created_at ?? ($orst->updated_at ?? null), 'd M Y, h:i A', 'Timestamp not recorded') }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ \App\Helper\Helper::formatIndianDateTime($orst->updated_at ?? ($orst->created_at ?? null), 'd M Y, h:i A', '—') }}</td>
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
                        return \App\Helper\Helper::formatIndianDateTime($dt, 'd M Y, h:i:s A', 'N/A');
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