<x-filament::page>
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:16px;">
        <div style="display:flex; align-items:center; gap:8px;">
            <button type="button" wire:click="setFilter('all')"
                style="padding:7px 14px; border-radius:8px; font-size:13px; font-weight:700; cursor:pointer; border:1px solid #cbd5e1; {{ $filter === 'all' ? 'background-color:#ea580c; color:#ffffff; border-color:#ea580c;' : 'background-color:#ffffff; color:#334155;' }}">
                All Alerts ({{ $totalCount }})
            </button>
            <button type="button" wire:click="setFilter('unread')"
                style="padding:7px 14px; border-radius:8px; font-size:13px; font-weight:700; cursor:pointer; border:1px solid #cbd5e1; {{ $filter === 'unread' ? 'background-color:#ea580c; color:#ffffff; border-color:#ea580c;' : 'background-color:#ffffff; color:#334155;' }}">
                Unread ({{ $unreadCount }})
            </button>
        </div>

        @if($unreadCount > 0)
            <button type="button" wire:click="markAllAsRead"
                style="padding:7px 14px; border-radius:8px; font-size:13px; font-weight:700; cursor:pointer; background-color:#16a34a; color:#ffffff; border:none;">
                Mark All Read
            </button>
        @endif
    </div>

    <div style="display:flex; flex-direction:column; gap:12px;">
        @forelse($notifications as $item)
            @php
                $isUnread = ((int) ($item->msgread ?? 0)) === 0;
                $rawImg = trim((string) ($item->image ?? ''));
                $imgUrl = null;
                if ($rawImg !== '' && !in_array(strtolower($rawImg), ['brand/default.png', 'default.png', 'null'], true)) {
                    $imgUrl = str_starts_with($rawImg, 'http')
                        ? $rawImg
                        : (str_starts_with(ltrim($rawImg, '/'), 'storage/') ? url(ltrim($rawImg, '/')) : url('storage/' . ltrim($rawImg, '/')));
                }
            @endphp
            <div style="border:1px solid {{ $isUnread ? '#fdba74' : '#e2e8f0' }}; background-color:{{ $isUnread ? '#fff7ed' : '#ffffff' }}; border-radius:12px; padding:14px 16px; display:flex; align-items:flex-start; justify-content:space-between; gap:14px;">
                <div style="display:flex; align-items:flex-start; gap:12px; flex:1; min-width:0;">
                    @if($imgUrl)
                        <img src="{{ $imgUrl }}" alt="Thumbnail"
                             style="width:48px; height:48px; object-fit:contain; border-radius:8px; border:1px solid #e2e8f0; background:#ffffff; flex-shrink:0;">
                    @else
                        <div style="width:44px; height:44px; border-radius:50%; background:#fee2e2; color:#dc2626; display:flex; align-items:center; justify-content:center; font-weight:800; flex-shrink:0;">
                            !
                        </div>
                    @endif
                    <div style="flex:1; min-width:0;">
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                            <span style="font-size:14px; font-weight:700; color:#0f172a;">{{ $item->title }}</span>
                            @if($isUnread)
                                <span style="font-size:10px; font-weight:700; background:#dc2626; color:#ffffff; padding:2px 7px; border-radius:999px;">UNREAD</span>
                            @endif
                            <span style="font-size:11px; color:#64748b;">
                                {{ $item->created_at ? \Carbon\Carbon::parse($item->created_at)->diffForHumans() : '' }}
                            </span>
                        </div>
                        <p style="margin:4px 0 0 0; font-size:13px; color:#334155;">
                            {{ $item->msg ?: $item->body }}
                        </p>
                    </div>
                </div>

                <div style="display:flex; align-items:center; gap:8px; flex-shrink:0;">
                    @if(!empty($item->deep_link))
                        <a href="{{ $item->deep_link }}"
                           style="padding:6px 12px; border-radius:8px; background-color:#2563eb; color:#ffffff; font-size:12px; font-weight:700; text-decoration:none;">
                            Open Target &rarr;
                        </a>
                    @endif
                    @if($isUnread)
                        <button type="button" wire:click="markAsRead({{ $item->id }})"
                            style="padding:6px 12px; border-radius:8px; background-color:#f1f5f9; color:#334155; font-size:12px; font-weight:600; border:1px solid #cbd5e1; cursor:pointer;">
                            Mark Read
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:32px; text-align:center; color:#64748b;">
                No admin alerts yet. Brand submissions, product review requests, paid orders, and return claims for Admin will appear here.
            </div>
        @endforelse
    </div>
</x-filament::page>
