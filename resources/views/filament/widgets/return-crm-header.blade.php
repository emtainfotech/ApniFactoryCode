<div>
    <style>
        .af-rms-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }
        @media (max-width: 960px) { .af-rms-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .af-rms-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 12px 14px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        }
    </style>

    <div class="af-rms-grid">
        <div class="af-rms-card" style="border-left: 4px solid #0f172a;">
            <div style="font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase;">Total RMAs</div>
            <div style="font-size: 20px; font-weight: 800; color: #0f172a; margin-top: 2px;">{{ $metrics['total_requests'] ?? 0 }}</div>
        </div>
        <div class="af-rms-card" style="border-left: 4px solid #d97706;">
            <div style="font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase;">Pending Review</div>
            <div style="font-size: 20px; font-weight: 800; color: #d97706; margin-top: 2px;">{{ $metrics['pending_verification'] ?? 0 }}</div>
        </div>
        <div class="af-rms-card" style="border-left: 4px solid #0284c7;">
            <div style="font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase;">Awaiting Seller</div>
            <div style="font-size: 20px; font-weight: 800; color: #0284c7; margin-top: 2px;">{{ $metrics['awaiting_seller'] ?? 0 }}</div>
        </div>
        <div class="af-rms-card" style="border-left: 4px solid #e11d48;">
            <div style="font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase;">Seller Disputed</div>
            <div style="font-size: 20px; font-weight: 800; color: #e11d48; margin-top: 2px;">{{ $metrics['seller_disputed'] ?? 0 }}</div>
        </div>
        <div class="af-rms-card" style="border-left: 4px solid #4f46e5;">
            <div style="font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase;">In Transit / QC</div>
            <div style="font-size: 20px; font-weight: 800; color: #4f46e5; margin-top: 2px;">{{ $metrics['approved_in_transit'] ?? 0 }}</div>
        </div>
        <div class="af-rms-card" style="border-left: 4px solid #ea580c;">
            <div style="font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase;">Refunds Pending</div>
            <div style="font-size: 20px; font-weight: 800; color: #ea580c; margin-top: 2px;">{{ $metrics['refunds_pending'] ?? 0 }}</div>
        </div>
        <div class="af-rms-card" style="border-left: 4px solid #059669;">
            <div style="font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase;">Completed</div>
            <div style="font-size: 20px; font-weight: 800; color: #059669; margin-top: 2px;">{{ $metrics['completed_count'] ?? 0 }}</div>
        </div>
        <div class="af-rms-card" style="border-left: 4px solid #334155;">
            <div style="font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase;">Return Value</div>
            <div style="font-size: 20px; font-weight: 800; color: #0f172a; margin-top: 2px;">₹{{ number_format($metrics['total_return_value'] ?? 0, 0) }}</div>
        </div>
    </div>
</div>
