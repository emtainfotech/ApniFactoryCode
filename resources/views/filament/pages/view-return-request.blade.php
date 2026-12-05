<x-filament::page>
    @if(session('success'))
        <div class="p-4 mb-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="p-4 mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="space-y-6">
        <!-- Header Summary -->
        <div class="p-5 bg-white rounded-xl shadow-sm border border-gray-200 flex flex-wrap justify-between items-center gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="text-xl font-bold text-gray-900">{{ $rma->rma_number }}</h2>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                        {{ \App\Models\ReturnRequest::statusLabel($rma->status) }}
                    </span>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                        {{ strtoupper($rma->return_type) }}
                    </span>
                </div>
                <p class="text-sm text-gray-500 mt-1">
                    Order #{{ $rma->orderno }} • Buyer: <strong>{{ $rma->customer?->name ?? 'Customer #' . $rma->customer_id }}</strong>
                    • Seller: <strong>{{ $rma->company?->name ?? $rma->seller?->name ?? ('Seller #' . $rma->seller_user_id) }}</strong>
                    • Requested: {{ $rma->requested_at?->format('d M Y, h:i A') }}
                </p>
            </div>
            <div class="text-right">
                <div class="text-xs text-gray-500">Return Total ({{ $rma->total_return_qty }} unit/s)</div>
                <div class="text-2xl font-bold text-rose-600">₹{{ number_format($rma->total_return_amount, 2) }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left 2 Columns: Items, Claim & Evidence, Timeline, Ledger -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 font-bold text-sm text-gray-800">
                        Returned Products, Pack Sizes &amp; Valuation
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                                <tr>
                                    <th class="px-4 py-2">Product</th>
                                    <th class="px-4 py-2">Pack Size / Shade</th>
                                    <th class="px-4 py-2">Ordered</th>
                                    <th class="px-4 py-2">Return Qty</th>
                                    <th class="px-4 py-2">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($rma->items as $item)
                                    <tr>
                                        <td class="px-4 py-2.5 font-medium text-gray-900">{{ $item->product_name }}</td>
                                        <td class="px-4 py-2.5">
                                            <span class="px-2 py-0.5 bg-gray-100 rounded text-xs font-semibold">{{ $item->pack_size }}</span>
                                            <span class="text-xs text-gray-500 ml-1">{{ $item->color }}</span>
                                        </td>
                                        <td class="px-4 py-2.5">{{ $item->ordered_qty }}</td>
                                        <td class="px-4 py-2.5 font-bold text-rose-600">{{ $item->return_qty }}</td>
                                        <td class="px-4 py-2.5 font-bold">₹{{ number_format($item->line_total, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="p-5 bg-white rounded-xl shadow-sm border border-gray-200 space-y-2 text-sm">
                    <h3 class="font-bold text-gray-800 mb-2">Claim Details &amp; Evidence ({{ $rma->evidence->count() }})</h3>
                    <p><strong>Reason:</strong> {{ $rma->reason_label }} (<code class="text-xs bg-gray-100 px-1 rounded">{{ $rma->reason_code }}</code>)</p>
                    <p><strong>Responsibility:</strong> {{ ucfirst($rma->responsibility_type) }} | <strong>Freight Payer:</strong> {{ ucfirst($rma->freight_payer) }}</p>
                    <p><strong>Buyer Remarks:</strong> {{ $rma->buyer_remarks ?: 'None' }}</p>
                    @if($rma->evidence->isNotEmpty())
                        <div class="flex flex-wrap gap-2 pt-2">
                            @foreach($rma->evidence as $ev)
                                <a href="{{ asset('storage/' . $ev->file_path) }}" target="_blank" class="px-3 py-2 border rounded-lg text-xs hover:bg-gray-50">
                                    {{ strtoupper($ev->uploader_role) }} • {{ $ev->original_filename ?? basename($ev->file_path) }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="p-5 bg-white rounded-xl shadow-sm border border-gray-200">
                    <h3 class="font-bold text-sm text-gray-800 mb-3">Status Audit Timeline</h3>
                    <div class="space-y-3">
                        @foreach($rma->statusHistory as $h)
                            <div class="border-l-2 border-primary-500 pl-3 text-sm">
                                <div class="font-semibold text-gray-900">
                                    {{ \App\Models\ReturnRequest::statusLabel($h->to_status) }}
                                    <span class="text-xs font-normal text-gray-500">by {{ $h->actor_name }} ({{ $h->actor_role }}) • {{ $h->created_at?->format('d M Y H:i') }}</span>
                                </div>
                                <div class="text-xs text-gray-600">{{ $h->remarks }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Right Column: Admin Actions -->
            <div class="space-y-6">
                <div class="p-5 bg-white rounded-xl shadow-sm border border-primary-200">
                    <h3 class="font-bold text-sm text-primary-700 mb-3">1. Admin Adjudication</h3>
                    <form method="POST" action="{{ route('admin.returns.review', $rma->id) }}" class="space-y-3 text-sm">
                        @csrf
                        <select name="decision" class="w-full rounded-lg border-gray-300 text-sm" required>
                            <option value="under_review">Move to Under Review</option>
                            <option value="request_seller">Request Seller Response (+48h SLA)</option>
                            <option value="approve">Approve Return Request</option>
                            <option value="override_dispute">Approve via Admin Override</option>
                            <option value="reject">Reject Return Request</option>
                            <option value="close">Close Return Request</option>
                        </select>
                        <select name="freight_payer" class="w-full rounded-lg border-gray-300 text-sm">
                            @foreach(['seller', 'logistics', 'platform', 'buyer'] as $fp)
                                <option value="{{ $fp }}" {{ $rma->freight_payer === $fp ? 'selected' : '' }}>Freight Payer: {{ ucfirst($fp) }}</option>
                            @endforeach
                        </select>
                        <textarea name="remarks" rows="2" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Admin remarks / rejection reason..."></textarea>
                        <button type="submit" class="w-full px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-lg text-sm">
                            Apply Decision
                        </button>
                    </form>
                </div>

                <div class="p-5 bg-white rounded-xl shadow-sm border border-gray-200">
                    <h3 class="font-bold text-sm text-gray-800 mb-3">2. Reverse Pickup</h3>
                    <form method="POST" action="{{ route('admin.returns.pickup', $rma->id) }}" class="space-y-2 text-sm">
                        @csrf
                        <input type="text" name="courier_name" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Courier / Transporter" required>
                        <input type="text" name="awb_lr_number" class="w-full rounded-lg border-gray-300 text-sm" placeholder="AWB / LR No (Optional)">
                        <select name="freight_payer" class="w-full rounded-lg border-gray-300 text-sm">
                            @foreach(['seller', 'logistics', 'platform', 'buyer'] as $fp)
                                <option value="{{ $fp }}" {{ $rma->freight_payer === $fp ? 'selected' : '' }}>Freight: {{ ucfirst($fp) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="w-full px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white font-semibold rounded-lg text-sm">
                            Schedule Reverse Pickup
                        </button>
                    </form>
                </div>

                <div class="p-5 bg-white rounded-xl shadow-sm border border-emerald-200">
                    <h3 class="font-bold text-sm text-emerald-700 mb-3">3. Refund / Replacement</h3>
                    @if($rma->refund)
                        <div class="p-3 bg-emerald-50 rounded-lg text-xs text-emerald-800">
                            <strong>Refund {{ strtoupper($rma->refund->status) }}:</strong> {{ $rma->refund->refund_ref }}
                            • ₹{{ number_format($rma->refund->refund_amount, 2) }} ({{ strtoupper($rma->refund->refund_mode) }})
                        </div>
                    @elseif($rma->return_type === 'refund')
                        <form method="POST" action="{{ route('admin.returns.refund', $rma->id) }}" class="space-y-2 text-sm">
                            @csrf
                            <input type="number" step="0.01" name="refund_amount" class="w-full rounded-lg border-gray-300 text-sm" value="{{ $rma->total_return_amount }}" max="{{ $rma->total_return_amount }}" required>
                            <select name="refund_mode" class="w-full rounded-lg border-gray-300 text-sm">
                                <option value="payu">PayU Original Payment</option>
                                <option value="bank_transfer">Bank Transfer (NEFT/IMPS)</option>
                                <option value="wallet">Buyer Wallet</option>
                                <option value="credit_note">Credit Note</option>
                            </select>
                            <input type="text" name="gateway_refund_id" class="w-full rounded-lg border-gray-300 text-sm" placeholder="PayU Refund ID / UTR (Optional)">
                            <button type="submit" class="w-full px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm">
                                Process Refund &amp; Adjust Payout
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-filament::page>
