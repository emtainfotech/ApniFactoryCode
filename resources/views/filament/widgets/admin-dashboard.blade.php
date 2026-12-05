<x-filament::widget class="filament-stats-overview-widget">
    <style>
        .af-dash-wrap { display: flex; flex-direction: column; gap: 22px; width: 100%; }
        .af-dash-hero {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 18px 20px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }
        .af-dash-shortcuts { display: flex; flex-wrap: wrap; gap: 8px; }
        .af-shortcut-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 12px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #1e293b;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .af-shortcut-btn:hover {
            background: #fff1f2;
            border-color: #fda4af;
            color: #9f1239;
        }
        .af-section-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748b;
            margin: 0 0 10px 2px;
        }
        .af-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            width: 100%;
        }
        @media (max-width: 1180px) {
            .af-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 640px) {
            .af-kpi-grid { grid-template-columns: minmax(0, 1fr); }
        }
        .af-kpi-card {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 16px 18px;
            text-decoration: none;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
            transition: transform 0.14s ease, box-shadow 0.14s ease, border-color 0.14s ease;
        }
        .af-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(15, 23, 42, 0.08);
            border-color: #cbd5e1;
        }
        .af-kpi-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin: 0;
        }
        .af-kpi-val {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            margin: 5px 0 3px 0;
            line-height: 1.2;
        }
        .af-kpi-sub {
            font-size: 12px;
            color: #64748b;
            margin: 0;
        }
        .af-kpi-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
    </style>

    <div class="af-dash-wrap">
        <!-- Welcome & Quick Operations Shortcut Bar -->
        <div class="af-dash-hero">
            <div>
                <div style="font-size: 16px; font-weight: 800; color: #0f172a;">
                    Apni Factory Operations Overview
                </div>
                <div style="font-size: 12.5px; color: #64748b; margin-top: 2px;">
                    Signed in as <strong>{{ $adminName }}</strong> • Click any metric card or shortcut to open that section directly.
                </div>
            </div>
            <div class="af-dash-shortcuts">
                @foreach($quickLinks as $ql)
                    <a href="{{ $ql['url'] }}" class="af-shortcut-btn">
                        <span>{{ $ql['label'] }}</span>
                        @if(!empty($ql['badge']))
                            <span style="padding: 1px 7px; border-radius: 999px; font-size: 10.5px; font-weight: 700; color: #ffffff; background: {{ $ql['color'] }};">
                                {{ $ql['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>

        <!-- Section 1: Orders, Revenue & 21-Day Payouts -->
        <div>
            <p class="af-section-title">Orders, Revenue, 21-Day Payouts &amp; Returns</p>
            <div class="af-kpi-grid">
                @foreach($salesCards as $card)
                    <a href="{{ $card['url'] }}" class="af-kpi-card" style="border-left: 4px solid {{ $card['hex'] }};">
                        <div style="min-width: 0;">
                            <p class="af-kpi-label">{{ $card['title'] }}</p>
                            <h4 class="af-kpi-val">{{ $card['value'] }}</h4>
                            <p class="af-kpi-sub">{{ $card['sub'] }}</p>
                        </div>
                        <span class="af-kpi-icon" style="background: {{ $card['bg'] }}; color: {{ $card['hex'] }};">
                            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>

        <!-- Section 2: Buyers, Factories, Users & Support -->
        <div>
            <p class="af-section-title">Buyers, Factories, Users &amp; Support</p>
            <div class="af-kpi-grid">
                @foreach($operationsCards as $card)
                    <a href="{{ $card['url'] }}" class="af-kpi-card" style="border-left: 4px solid {{ $card['hex'] }};">
                        <div style="min-width: 0;">
                            <p class="af-kpi-label">{{ $card['title'] }}</p>
                            <h4 class="af-kpi-val">{{ $card['value'] }}</h4>
                            <p class="af-kpi-sub">{{ $card['sub'] }}</p>
                        </div>
                        <span class="af-kpi-icon" style="background: {{ $card['bg'] }}; color: {{ $card['hex'] }};">
                            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</x-filament::widget>
