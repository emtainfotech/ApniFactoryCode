<div class="space-y-6">
    <!-- Quick Operations Shortcut Bar -->
    <div class="p-4 bg-white rounded-xl shadow-sm border border-gray-200 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-gray-900">Apni Factory Operations Overview</h2>
            <p class="text-xs text-gray-500">Click any card or shortcut below to open the corresponding module directly.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach($quickLinks as $ql)
                <a href="{{ $ql['url'] }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border border-gray-200 bg-gray-50 hover:bg-primary-50 hover:border-primary-300 text-gray-800 transition">
                    <span>{{ $ql['label'] }}</span>
                    @if(!empty($ql['badge']))
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">{{ $ql['badge'] }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>

    <!-- Section 1: Orders, Revenue & 21-Day Payouts -->
    <div class="space-y-3">
        <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 px-1">
            Orders, Revenue, 21-Day Payouts &amp; Returns
        </h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($salesCards as $card)
                <a href="{{ $card['url'] }}"
                   class="group block bg-white rounded-xl p-4 shadow-sm border border-gray-200 border-l-4 {{ explode(' ', $card['accent'])[0] }} hover:shadow-md hover:border-primary-400 transition">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 group-hover:text-primary-600 transition">{{ $card['title'] }}</p>
                            <h4 class="text-2xl font-bold text-gray-900 mt-1 truncate">{{ $card['value'] }}</h4>
                            <p class="text-xs text-gray-500 mt-1 truncate">{{ $card['sub'] }}</p>
                        </div>
                        <span class="p-2 rounded-lg {{ implode(' ', array_slice(explode(' ', $card['accent']), 1)) }} shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>

    <!-- Section 2: Users, Factories & Support -->
    <div class="space-y-3">
        <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 px-1">
            Buyers, Factories, Users &amp; Support
        </h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($operationsCards as $card)
                <a href="{{ $card['url'] }}"
                   class="group block bg-white rounded-xl p-4 shadow-sm border border-gray-200 border-l-4 {{ explode(' ', $card['accent'])[0] }} hover:shadow-md hover:border-primary-400 transition">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 group-hover:text-primary-600 transition">{{ $card['title'] }}</p>
                            <h4 class="text-2xl font-bold text-gray-900 mt-1 truncate">{{ $card['value'] }}</h4>
                            <p class="text-xs text-gray-500 mt-1 truncate">{{ $card['sub'] }}</p>
                        </div>
                        <span class="p-2 rounded-lg {{ implode(' ', array_slice(explode(' ', $card['accent']), 1)) }} shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</div>
