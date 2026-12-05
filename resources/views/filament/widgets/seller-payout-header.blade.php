<div>
    <style>
        .af-payout-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 16px;
        }
        @media (max-width: 1180px) { .af-payout-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 640px) { .af-payout-grid { grid-template-columns: minmax(0, 1fr); } }
        .af-payout-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 14px 16px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        }
    </style>

    <div style="margin-bottom: 14px; padding: 14px 16px; border-radius: 12px; background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; font-size: 13px;">
        <strong>21-Day Dispatch-Anchored Seller Payout Policy:</strong>
        The 21-day payout countdown begins automatically when the seller/factory dispatches the order
        (<code style="padding: 1px 6px; background: #ffffff; border-radius: 4px;">Dispatched At + 21 Days = Expected Payout Date</code>).
        Open or approved returns only hold/deduct the affected return item value without blocking unrelated items.
    </div>

    <div class="af-payout-grid">
        <div class="af-payout-card" style="border-left: 4px solid #64748b;">
            <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Awaiting Dispatch</div>
            <div style="font-size: 20px; font-weight: 800; color: #0f172a; margin-top: 4px;">₹{{ number_format($metrics['awaiting_dispatch_amount'] ?? 0, 2) }}</div>
            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 2px;">Timer starts on dispatch</div>
        </div>
        <div class="af-payout-card" style="border-left: 4px solid #d97706;">
            <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">In 21-Day Window</div>
            <div style="font-size: 20px; font-weight: 800; color: #d97706; margin-top: 4px;">₹{{ number_format($metrics['in_21_day_window_amount'] ?? 0, 2) }}</div>
            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 2px;">Post-dispatch holding</div>
        </div>
        <div class="af-payout-card" style="border-left: 4px solid #0891b2;">
            <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Ready (Day 21+)</div>
            <div style="font-size: 20px; font-weight: 800; color: #0891b2; margin-top: 4px;">₹{{ number_format($metrics['ready_for_payout_amount'] ?? 0, 2) }}</div>
            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 2px;">{{ $metrics['ready_for_payout_count'] ?? 0 }} settlement(s) eligible</div>
        </div>
        <div class="af-payout-card" style="border-left: 4px solid #e11d48;">
            <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Open Return Hold</div>
            <div style="font-size: 20px; font-weight: 800; color: #e11d48; margin-top: 4px;">₹{{ number_format($metrics['return_hold_amount'] ?? 0, 2) }}</div>
            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 2px;">Isolated return exposure</div>
        </div>
        <div class="af-payout-card" style="border-left: 4px solid #059669;">
            <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Disbursed</div>
            <div style="font-size: 20px; font-weight: 800; color: #059669; margin-top: 4px;">₹{{ number_format($metrics['completed_disbursed'] ?? 0, 2) }}</div>
            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 2px;">{{ $metrics['completed_count'] ?? 0 }} paid (Comm: ₹{{ number_format($metrics['total_commissions'] ?? 0, 2) }})</div>
        </div>
    </div>
</div>
