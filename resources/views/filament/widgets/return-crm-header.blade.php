<div>
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3 mb-4">
        <div class="p-3 bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs text-gray-500">Total RMAs</div>
            <div class="text-lg font-bold text-gray-900 mt-1">{{ $metrics['total_requests'] ?? 0 }}</div>
        </div>
        <div class="p-3 bg-white rounded-xl shadow-sm border border-l-4 border-amber-500">
            <div class="text-xs text-gray-500">Pending Review</div>
            <div class="text-lg font-bold text-amber-600 mt-1">{{ $metrics['pending_verification'] ?? 0 }}</div>
        </div>
        <div class="p-3 bg-white rounded-xl shadow-sm border border-l-4 border-sky-500">
            <div class="text-xs text-gray-500">Awaiting Seller</div>
            <div class="text-lg font-bold text-sky-600 mt-1">{{ $metrics['awaiting_seller'] ?? 0 }}</div>
        </div>
        <div class="p-3 bg-white rounded-xl shadow-sm border border-l-4 border-rose-500">
            <div class="text-xs text-gray-500">Seller Disputed</div>
            <div class="text-lg font-bold text-rose-600 mt-1">{{ $metrics['seller_disputed'] ?? 0 }}</div>
        </div>
        <div class="p-3 bg-white rounded-xl shadow-sm border border-l-4 border-indigo-500">
            <div class="text-xs text-gray-500">In Transit / QC</div>
            <div class="text-lg font-bold text-indigo-600 mt-1">{{ $metrics['approved_in_transit'] ?? 0 }}</div>
        </div>
        <div class="p-3 bg-white rounded-xl shadow-sm border border-l-4 border-orange-500">
            <div class="text-xs text-gray-500">Refunds Pending</div>
            <div class="text-lg font-bold text-orange-600 mt-1">{{ $metrics['refunds_pending'] ?? 0 }}</div>
        </div>
        <div class="p-3 bg-white rounded-xl shadow-sm border border-l-4 border-emerald-500">
            <div class="text-xs text-gray-500">Completed</div>
            <div class="text-lg font-bold text-emerald-600 mt-1">{{ $metrics['completed_count'] ?? 0 }}</div>
        </div>
        <div class="p-3 bg-white rounded-xl shadow-sm border border-l-4 border-gray-800">
            <div class="text-xs text-gray-500">Return Value</div>
            <div class="text-lg font-bold text-gray-900 mt-1">₹{{ number_format($metrics['total_return_value'] ?? 0, 0) }}</div>
        </div>
    </div>
</div>
