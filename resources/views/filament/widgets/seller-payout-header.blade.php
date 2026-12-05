<div>
    <div class="mb-4 p-4 rounded-xl bg-blue-50 border border-blue-200 text-sm text-blue-900">
        <strong>21-Day Dispatch-Anchored Seller Payout Policy:</strong>
        The 21-day payout countdown begins automatically when the seller/factory dispatches the order
        (<code class="px-1 bg-white rounded">Dispatched At + 21 Days = Expected Payout Date</code>).
        Open or approved returns only hold/deduct the affected return item value without blocking unrelated items.
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-4">
        <div class="p-4 bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs font-medium text-gray-500 uppercase">Awaiting Dispatch</div>
            <div class="text-xl font-bold text-gray-800 mt-1">₹{{ number_format($metrics['awaiting_dispatch_amount'] ?? 0, 2) }}</div>
            <div class="text-xs text-gray-400 mt-1">Timer starts on dispatch</div>
        </div>
        <div class="p-4 bg-white rounded-xl shadow-sm border border-l-4 border-amber-500">
            <div class="text-xs font-medium text-gray-500 uppercase">In 21-Day Window</div>
            <div class="text-xl font-bold text-amber-600 mt-1">₹{{ number_format($metrics['in_21_day_window_amount'] ?? 0, 2) }}</div>
            <div class="text-xs text-gray-400 mt-1">Post-dispatch holding</div>
        </div>
        <div class="p-4 bg-white rounded-xl shadow-sm border border-l-4 border-cyan-500">
            <div class="text-xs font-medium text-gray-500 uppercase">Ready (Day 21+)</div>
            <div class="text-xl font-bold text-cyan-600 mt-1">₹{{ number_format($metrics['ready_for_payout_amount'] ?? 0, 2) }}</div>
            <div class="text-xs text-gray-400 mt-1">{{ $metrics['ready_for_payout_count'] ?? 0 }} settlement(s) eligible</div>
        </div>
        <div class="p-4 bg-white rounded-xl shadow-sm border border-l-4 border-rose-500">
            <div class="text-xs font-medium text-gray-500 uppercase">Open Return Hold</div>
            <div class="text-xl font-bold text-rose-600 mt-1">₹{{ number_format($metrics['return_hold_amount'] ?? 0, 2) }}</div>
            <div class="text-xs text-gray-400 mt-1">Isolated return exposure</div>
        </div>
        <div class="p-4 bg-white rounded-xl shadow-sm border border-l-4 border-emerald-500">
            <div class="text-xs font-medium text-gray-500 uppercase">Total Disbursed</div>
            <div class="text-xl font-bold text-emerald-600 mt-1">₹{{ number_format($metrics['completed_disbursed'] ?? 0, 2) }}</div>
            <div class="text-xs text-gray-400 mt-1">{{ $metrics['completed_count'] ?? 0 }} paid (Comm: ₹{{ number_format($metrics['total_commissions'] ?? 0, 2) }})</div>
        </div>
    </div>
</div>
