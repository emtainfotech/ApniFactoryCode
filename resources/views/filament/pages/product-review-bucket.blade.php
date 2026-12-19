<x-filament::page>
    <style>
        .grb-wrap { font-family: inherit; color: #111827; }
        .grb-wrap svg { width: 16px; height: 16px; flex-shrink: 0; display: inline-block; }
        .grb-icon-lg svg { width: 22px; height: 22px; }
        .grb-icon-xl svg { width: 40px; height: 40px; }

        .grb-alert { padding: 12px 16px; border-radius: 10px; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .grb-alert-success { background: #dcfce7; border: 1px solid #86efac; color: #166534; }
        .grb-alert-error { background: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; }

        .grb-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; }
        .grb-kpi-card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 1px 2px rgba(0,0,0,0.03); }
        .grb-kpi-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #6b7280; }
        .grb-kpi-val { font-size: 22px; font-weight: 800; color: #111827; line-height: 1.2; margin-top: 2px; }
        .grb-kpi-sub { font-size: 11px; color: #6b7280; margin-top: 2px; }
        .grb-kpi-badge { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }

        .grb-tabs { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; border-bottom: 1px solid #e5e7eb; padding-bottom: 12px; }
        .grb-tab-btn { display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; border-radius: 10px; font-size: 13px; font-weight: 700; border: 1px solid transparent; cursor: pointer; transition: all 0.15s ease; line-height: 1.2; }
        .grb-tab-active { background: #d97706; color: #ffffff; box-shadow: 0 2px 6px rgba(217, 119, 6, 0.28); }
        .grb-tab-inactive { background: #ffffff; color: #374151; border-color: #e5e7eb; }
        .grb-tab-inactive:hover { background: #f9fafb; }
        .grb-tab-count { padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 800; }
        .grb-tab-active .grb-tab-count { background: rgba(255,255,255,0.22); color: #ffffff; }
        .grb-tab-inactive .grb-tab-count { background: #f3f4f6; color: #374151; }

        .grb-info-banner { padding: 12px 16px; border-radius: 12px; display: flex; align-items: flex-start; gap: 12px; font-size: 13px; line-height: 1.45; }
        .grb-info-amber { background: #fffbeb; border: 1px solid #fde68a; color: #78350f; }
        .grb-info-blue { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; }

        .grb-toolbar { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 12px 16px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; box-shadow: 0 1px 2px rgba(0,0,0,0.03); }
        .grb-search-box { display: flex; align-items: center; gap: 8px; background: #f9fafb; border: 1px solid #d1d5db; border-radius: 8px; padding: 6px 10px; min-width: 240px; flex: 1; max-width: 340px; }
        .grb-search-box input { border: none; background: transparent; outline: none; font-size: 12.5px; width: 100%; color: #111827; padding: 0; }

        .grb-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 8px 14px; border-radius: 8px; font-size: 12.5px; font-weight: 700; line-height: 1.2; cursor: pointer; white-space: nowrap; border: 1px solid transparent; transition: all 0.15s ease; text-decoration: none; }
        .grb-btn:hover { opacity: 0.92; }
        .grb-btn-green { background: #16a34a; color: #ffffff; box-shadow: 0 1px 3px rgba(22, 163, 74, 0.25); }
        .grb-btn-amber { background: #d97706; color: #ffffff; box-shadow: 0 1px 3px rgba(217, 119, 6, 0.25); }
        .grb-btn-slate { background: #ffffff; color: #374151; border-color: #d1d5db; }
        .grb-btn-slate:hover { background: #f9fafb; }
        .grb-btn-warn-outline { background: #fffbeb; color: #b45309; border-color: #fcd34d; }
        .grb-btn-red-outline { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
        .grb-btn-xs { padding: 3px 8px; font-size: 10.5px; border-radius: 6px; }

        .grb-card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); }
        .grb-card-head { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 12px; padding-bottom: 14px; border-bottom: 1px solid #f3f4f6; }
        .grb-thumb { width: 58px; height: 58px; border-radius: 10px; border: 1px solid #e5e7eb; background: #f9fafb; overflow: hidden; flex-shrink: 0; display: flex; align-items: center; justify-content: center; }
        .grb-thumb img { width: 100%; height: 100%; object-fit: contain; }
        .grb-meta-pills { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 6px; }
        .grb-meta-pill { font-size: 11.5px; color: #4b5563; background: #f9fafb; border: 1px solid #e5e7eb; padding: 2px 9px; border-radius: 6px; }
        .grb-badge { display: inline-flex; align-items: center; gap: 4px; padding: 2px 9px; border-radius: 9999px; font-size: 11px; font-weight: 700; }
        .grb-badge-amber { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .grb-badge-blue { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .grb-badge-green { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .grb-badge-red { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .grb-badge-gray { background: #f3f4f6; color: #374151; border: 1px solid #e5e7eb; }

        .grb-group-box { border: 1px solid #e5e7eb; border-radius: 10px; background: #fcfcfd; padding: 12px 14px; margin-top: 12px; }
        .grb-group-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; padding-bottom: 8px; margin-bottom: 8px; border-bottom: 1px solid #e5e7eb; }
        .grb-shades-row { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; }
        .grb-shade-chip { display: inline-flex; align-items: center; gap: 6px; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 9999px; padding: 2px 10px 2px 6px; font-size: 11px; font-weight: 600; color: #374151; }
        .grb-shade-dot { width: 11px; height: 11px; border-radius: 9999px; border: 1px solid rgba(0,0,0,0.18); flex-shrink: 0; }

        .grb-table-wrap { overflow-x: auto; border: 1px solid #e5e7eb; border-radius: 8px; background: #ffffff; }
        .grb-matrix { width: 100%; border-collapse: collapse; font-size: 12px; text-align: center; }
        .grb-matrix th { background: #f3f4f6; color: #374151; font-weight: 700; padding: 9px 12px; border-bottom: 1px solid #e5e7eb; white-space: nowrap; }
        .grb-matrix td { padding: 9px 12px; border-bottom: 1px solid #f3f4f6; vertical-align: middle; }
        .grb-matrix tr:last-child td { border-bottom: none; }
        .grb-row-label { text-align: left; width: 220px; min-width: 190px; font-weight: 600; color: #374151; }
        .grb-row-sub { font-size: 10.5px; color: #6b7280; font-weight: 400; margin-top: 1px; }
        .grb-highlight-row { background: #fffbeb; }
        .grb-input { width: 104px; padding: 5px 8px; border-radius: 6px; border: 1px solid #d1d5db; font-size: 12.5px; font-weight: 700; text-align: center; color: #111827; background: #ffffff; }
        .grb-input-primary { border-color: #d97706; color: #b45309; background: #ffffff; }
        .grb-input:focus { outline: 2px solid #fbbf24; border-color: #d97706; }

        .grb-card-footer { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding-top: 14px; margin-top: 14px; border-top: 1px solid #f3f4f6; }
        .grb-drawer { margin-top: 12px; padding: 12px; border-radius: 10px; background: #f9fafb; border: 1px solid #e5e7eb; }
        .grb-hidden { display: none !important; }
    </style>

    <div class="grb-wrap space-y-5">
        @if(session('success'))
            <div class="grb-alert grb-alert-success">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="grb-alert grb-alert-error">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Top KPI Summary Strip -->
        <div class="grb-kpi-grid">
            <div class="grb-kpi-card">
                <div>
                    <div class="grb-kpi-label">Pending Products</div>
                    <div class="grb-kpi-val">{{ $pendingCount ?? count($products) }}</div>
                    <div class="grb-kpi-sub">{{ $totalPendingSkus ?? 0 }} GST packings awaiting check</div>
                </div>
                <div class="grb-kpi-badge grb-icon-lg" style="background:#fef3c7; color:#d97706;">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
            <div class="grb-kpi-card">
                <div>
                    <div class="grb-kpi-label">Sellers Waiting</div>
                    <div class="grb-kpi-val">{{ $uniqueSellerCount ?? 0 }}</div>
                    <div class="grb-kpi-sub">Verified factories in queue</div>
                </div>
                <div class="grb-kpi-badge grb-icon-lg" style="background:#eff6ff; color:#1d4ed8;">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                </div>
            </div>
            <div class="grb-kpi-card">
                <div>
                    <div class="grb-kpi-label">Audit History Logs</div>
                    <div class="grb-kpi-val">{{ $historyCount ?? 0 }}</div>
                    <div class="grb-kpi-sub">Recent price &amp; approval events</div>
                </div>
                <div class="grb-kpi-badge grb-icon-lg" style="background:#f3f4f6; color:#4b5563;">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                </div>
            </div>
            <div class="grb-kpi-card">
                <div>
                    <div class="grb-kpi-label">Live GST Approved</div>
                    <div class="grb-kpi-val">{{ isset($approvedProducts) ? $approvedProducts->count() : 0 }}</div>
                    <div class="grb-kpi-sub">Active in marketplace catalog</div>
                </div>
                <div class="grb-kpi-badge grb-icon-lg" style="background:#dcfce7; color:#16a34a;">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
        </div>

        <!-- Tab Navigation Bar -->
        <div class="grb-tabs">
            <button type="button" onclick="switchReviewTab('pending')" id="tab-btn-pending" class="grb-tab-btn grb-tab-active">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span>Pending GST Reviews</span>
                <span class="grb-tab-count">{{ $pendingCount ?? count($products) }}</span>
            </button>
            <button type="button" onclick="switchReviewTab('history')" id="tab-btn-history" class="grb-tab-btn grb-tab-inactive">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span>Review History &amp; Audit Logs</span>
                <span class="grb-tab-count">{{ $historyCount ?? 0 }}</span>
            </button>
        </div>

        <!-- ========================================== -->
        <!-- TAB 1: PENDING GST REVIEWS                 -->
        <!-- ========================================== -->
        <div id="tab-content-pending" class="space-y-4">
            <div class="grb-info-banner grb-info-amber">
                <svg style="width:20px;height:20px;color:#d97706;margin-top:2px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <div>
                    <strong>GST Pricing Formula &amp; Review Workflow:</strong> Sellers submit prices marked <em>"GST Included = Yes"</em>. Base Price (Ex-GST) = <code>Seller Price ÷ (1 + GST%)</code>, and Display Price = <code>Base Price × (1 + Commission%)</code>. Verify or adjust Display Price &amp; MRP below, then save or publish live.
                </div>
            </div>

            @if(count($products) > 0)
                <form id="bulkApproveGstForm" method="POST" action="{{ route('admin.catalogue.reviews.bulk-approve') }}" onsubmit="return submitBulkGstApprove(event)" class="grb-toolbar">
                    @csrf
                    <div id="bulkApproveHiddenIds"></div>
                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:12px; flex:1;">
                        <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; font-weight:700; color:#1f2937; cursor:pointer;">
                            <input type="checkbox" id="selectAllPendingGst" onchange="toggleSelectAllPendingGst(this.checked)" style="width:17px; height:17px; accent-color:#d97706; cursor:pointer;">
                            <span>Select All ({{ count($products) }})</span>
                        </label>
                        <span id="bulkSelectedGstBadge" class="grb-badge grb-badge-blue">Selected: 0</span>
                        <div class="grb-search-box">
                            <svg style="color:#9ca3af;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            <input type="text" id="pendingGstFilterInput" oninput="filterPendingGstCards(this.value)" placeholder="Filter by product, seller, brand or category...">
                        </div>
                    </div>
                    <button type="submit" class="grb-btn grb-btn-green">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Approve &amp; Publish Selected</span>
                    </button>
                </form>
            @endif

            @forelse($products as $prod)
                @php
                    $gstSkus = $prod->product_attributes->filter(fn($sku) => (int)$sku->is_gst_included === 1 || $sku->is_gst_included == '1');
                    $groups = $prod->formatted_shade_groups ?? [];
                    $commRate = (float)($prod->effective_commission_rate ?? 25.0);
                    $sellerName = $prod->user?->company?->name ?? ('User #' . $prod->user_id);
                    $catName = $prod->category?->name ?? 'N/A';
                    $brandName = $prod->brand?->name ?? 'N/A';
                    $searchBlob = strtolower($prod->name . ' ' . $sellerName . ' ' . $catName . ' ' . $brandName);
                @endphp
                @if($gstSkus->count() > 0)
                    <div class="grb-card gst-review-product-card" data-search="{{ $searchBlob }}">
                        <!-- Card Header -->
                        <div class="grb-card-head">
                            <div style="display:flex; align-items:flex-start; gap:12px; flex:1; min-width:260px;">
                                <input type="checkbox" value="{{ $prod->id }}" onchange="updateGstSelectionCounter()" class="gst-pending-checkbox" style="width:18px; height:18px; margin-top:6px; accent-color:#d97706; cursor:pointer;" title="Select {{ $prod->name }} for bulk approval">
                                <div class="grb-thumb">
                                    <img src="{{ Helper::imageUrl($prod->image) }}" onerror="this.onerror=null;this.src='{{ asset('img/Apni-Factory-3.png') }}';">
                                </div>
                                <div style="flex:1; min-width:0;">
                                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                                        <h3 style="font-size:16px; font-weight:800; color:#111827; margin:0;">{{ $prod->name }}</h3>
                                        <span class="grb-badge grb-badge-amber">
                                            {{ $gstSkus->count() }} GST {{ $gstSkus->count() === 1 ? 'Packing' : 'Packings' }} Pending
                                        </span>
                                        @if($prod->approval_status === 'resubmitted')
                                            <span class="grb-badge grb-badge-blue">Resubmitted</span>
                                        @endif
                                    </div>
                                    <div class="grb-meta-pills">
                                        <span class="grb-meta-pill">Seller: <strong>{{ $sellerName }}</strong></span>
                                        <span class="grb-meta-pill">Category: <strong>{{ $catName }}</strong></span>
                                        <span class="grb-meta-pill">Brand: <strong>{{ $brandName }}</strong></span>
                                        <span class="grb-meta-pill">Commission: <strong style="color:#1d4ed8;">{{ number_format($commRate, 2) }}%</strong></span>
                                        <span class="grb-meta-pill">HSN: <strong>{{ $prod->hsncode ?: 'N/A' }}</strong> &bull; Tax: <strong>{{ $prod->tax ?: 18 }}%</strong></span>
                                        @if($prod->submitted_at)
                                            <span class="grb-meta-pill">Submitted: <strong>{{ \Carbon\Carbon::parse($prod->submitted_at)->format('d M Y, h:i A') }}</strong></span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                                <button type="button" onclick="toggleReviewDrawer('corr-{{ $prod->id }}', 'rej-{{ $prod->id }}')" class="grb-btn grb-btn-warn-outline">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    <span>Request Changes</span>
                                </button>
                                <button type="button" onclick="toggleReviewDrawer('rej-{{ $prod->id }}', 'corr-{{ $prod->id }}')" class="grb-btn grb-btn-red-outline">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    <span>Reject</span>
                                </button>
                                <form method="POST" action="{{ route('admin.catalogue.reviews.approve', $prod->id) }}" onsubmit="return confirm('Approve this product, remove it from Pending Reviews, and publish live?');" style="margin:0;">
                                    @csrf
                                    <button type="submit" class="grb-btn grb-btn-green">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                        <span>Approve &amp; Publish Live</span>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Inline Request Corrections Drawer -->
                        <div id="corr-{{ $prod->id }}" class="grb-drawer grb-hidden" style="background:#fffbeb; border-color:#fde68a;">
                            <form method="POST" action="{{ route('admin.catalogue.reviews.request-corrections', $prod->id) }}" style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:10px;">
                                @csrf
                                <div style="flex:1; min-width:240px;">
                                    <label style="display:block; font-size:11.5px; font-weight:700; color:#92400e; margin-bottom:4px;">Correction Instructions for Seller</label>
                                    <input type="text" name="instructions" required minlength="3" placeholder="e.g. Please confirm 20 LTR GST-inclusive rate matches latest factory price list." style="width:100%; padding:7px 10px; border-radius:7px; border:1px solid #fcd34d; font-size:12.5px; background:#ffffff;">
                                </div>
                                <button type="submit" class="grb-btn grb-btn-amber">Send to Seller</button>
                                <button type="button" onclick="toggleReviewDrawer('corr-{{ $prod->id }}')" class="grb-btn grb-btn-slate">Cancel</button>
                            </form>
                        </div>

                        <!-- Inline Reject Drawer -->
                        <div id="rej-{{ $prod->id }}" class="grb-drawer grb-hidden" style="background:#fef2f2; border-color:#fecaca;">
                            <form method="POST" action="{{ route('admin.catalogue.reviews.reject', $prod->id) }}" style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:10px;">
                                @csrf
                                <div style="flex:1; min-width:240px;">
                                    <label style="display:block; font-size:11.5px; font-weight:700; color:#991b1b; margin-bottom:4px;">Rejection Reason (sent to seller)</label>
                                    <input type="text" name="reason" required minlength="3" placeholder="e.g. Invalid GST pricing / duplicate SKU listing." style="width:100%; padding:7px 10px; border-radius:7px; border:1px solid #fca5a5; font-size:12.5px; background:#ffffff;">
                                </div>
                                <button type="submit" class="grb-btn" style="background:#dc2626; color:#ffffff;">Confirm Reject</button>
                                <button type="button" onclick="toggleReviewDrawer('rej-{{ $prod->id }}')" class="grb-btn grb-btn-slate">Cancel</button>
                            </form>
                        </div>

                        <!-- Update Pricing Form -->
                        <form method="POST" action="{{ route('admin.catalogue.reviews.update-pricing', $prod->id) }}">
                            @csrf

                            @if(!empty($groups) && count($groups) > 0)
                                @foreach($groups as $gIdx => $grp)
                                    @php
                                        $grpName = $grp['name'] ?? ('Group ' . ($gIdx + 1));
                                        $grpKey = $grp['group_id'] ?? ('group_' . ($gIdx + 1));
                                        $isGrpGst = !empty($grp['is_gst_included']);
                                        $grpRate = (float)($grp['gst_rate'] ?? ($prod->tax ?: 18));
                                        $grpShades = $grp['shades_info'] ?? [];
                                        $packs = $grp['packs'] ?? [];
                                    @endphp
                                    <div class="grb-group-box">
                                        <input type="hidden" name="groups[{{ $grpKey }}][name]" value="{{ $grpName }}">
                                        <div class="grb-group-head">
                                            <div style="display:flex; align-items:center; gap:8px;">
                                                <span class="grb-badge grb-badge-blue">{{ $grpName }}</span>
                                                <span style="font-size:12px; color:#6b7280; font-weight:600;">
                                                    {{ count($grpShades) }} {{ count($grpShades) === 1 ? 'shade' : 'shades' }} assigned
                                                </span>
                                            </div>
                                            <div style="display:flex; align-items:center; gap:8px;">
                                                <span class="grb-badge {{ $isGrpGst ? 'grb-badge-amber' : 'grb-badge-gray' }}">
                                                    GST Included: {{ $isGrpGst ? 'Yes' : 'No' }} ({{ number_format($grpRate, 0) }}%)
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Shades list in this group -->
                                        @if(count($grpShades) > 0)
                                            <div class="grb-shades-row">
                                                @foreach($grpShades as $sInfo)
                                                    <span class="grb-shade-chip">
                                                        <span class="grb-shade-dot" style="background-color: {{ $sInfo['hexcode'] ?: '#9ca3af' }};"></span>
                                                        <span>{{ $sInfo['name'] }}</span>
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif

                                        <!-- Group Rate Card Matrix -->
                                        <div class="grb-table-wrap">
                                            <table class="grb-matrix">
                                                <thead>
                                                    <tr>
                                                        <th class="grb-row-label">Pricing Tier / Breakdown</th>
                                                        @foreach($packs as $pid => $pData)
                                                            @php
                                                                $pcsCount = (int)($pData['pack_pcs'] ?? 0);
                                                            @endphp
                                                            <th>
                                                                <div>{{ $pData['pack_name'] ?? 'Pack #' . $pid }}</div>
                                                                @if($pcsCount > 0)
                                                                    <div style="font-size:10px; font-weight:500; color:#6b7280; text-transform:none;">({{ $pcsCount }} {{ $pcsCount === 1 ? 'pc' : 'pcs' }}/box)</div>
                                                                @endif
                                                            </th>
                                                        @endforeach
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <!-- Row 1: Seller Submitted Factory Price (Incl. GST) -->
                                                    <tr>
                                                        <td class="grb-row-label">
                                                            Factory Price (₹)
                                                            <div class="grb-row-sub">
                                                                {{ $isGrpGst ? "Seller entered (Incl. {$grpRate}% GST)" : 'Base factory rate (Ex-GST)' }}
                                                            </div>
                                                        </td>
                                                        @foreach($packs as $pid => $pData)
                                                            @php
                                                                $sellerRate = (float)($pData['seller_price'] ?? 0);
                                                                $baseExGst = ($isGrpGst && $grpRate > 0) ? round($sellerRate / (1 + ($grpRate / 100)), 2) : $sellerRate;
                                                                $expectedDisplay = round($baseExGst * (1 + ($commRate / 100)), 2);
                                                            @endphp
                                                            <td style="font-weight:700; color:#1f2937;">
                                                                ₹{{ number_format($sellerRate, 2) }}
                                                                <input type="hidden" name="groups[{{ $grpKey }}][packs][{{ $pid }}][seller_price]" value="{{ $sellerRate }}">
                                                            </td>
                                                        @endforeach
                                                    </tr>

                                                    <!-- Row 2: Derived Base Rate (Ex-GST) & Commission Breakdown -->
                                                    <tr style="background:#f9fafb;">
                                                        <td class="grb-row-label">
                                                            Base Price &amp; Commission
                                                            <div class="grb-row-sub">Ex-GST base + {{ number_format($commRate, 2) }}% commission</div>
                                                        </td>
                                                        @foreach($packs as $pid => $pData)
                                                            @php
                                                                $sellerRate = (float)($pData['seller_price'] ?? 0);
                                                                $baseExGst = ($isGrpGst && $grpRate > 0) ? round($sellerRate / (1 + ($grpRate / 100)), 2) : $sellerRate;
                                                                $curDisplay = (float)($pData['price'] ?? 0);
                                                                $commAmt = round($curDisplay - $baseExGst, 2);
                                                            @endphp
                                                            <td>
                                                                <div style="font-size:11.5px; font-weight:600; color:#374151;">Base: ₹{{ number_format($baseExGst, 2) }}</div>
                                                                <div style="font-size:11px; font-weight:700; color:#15803d;" class="gst-live-comm-{{ $prod->id }}-{{ $gIdx }}-{{ $pid }}">
                                                                    Margin: {{ $commAmt >= 0 ? '+' : '' }}₹{{ number_format($commAmt, 2) }}
                                                                </div>
                                                            </td>
                                                        @endforeach
                                                    </tr>

                                                    <!-- Row 3: Editable Display Price -->
                                                    <tr class="grb-highlight-row">
                                                        <td class="grb-row-label" style="color:#b45309;">
                                                            Customer Display Price (₹) *
                                                            <div class="grb-row-sub">Ex-GST selling price (editable)</div>
                                                        </td>
                                                        @foreach($packs as $pid => $pData)
                                                            @php
                                                                $sellerRate = (float)($pData['seller_price'] ?? 0);
                                                                $baseExGst = ($isGrpGst && $grpRate > 0) ? round($sellerRate / (1 + ($grpRate / 100)), 2) : $sellerRate;
                                                                $expectedDisplay = round($baseExGst * (1 + ($commRate / 100)), 2);
                                                                $curDisplay = (float)($pData['price'] ?? $expectedDisplay);
                                                                $withTax = round($curDisplay * (1 + ($grpRate / 100)), 2);
                                                            @endphp
                                                            <td>
                                                                <div style="display:inline-flex; align-items:center; gap:5px;">
                                                                    <input type="number" step="0.01" min="0"
                                                                        name="groups[{{ $grpKey }}][packs][{{ $pid }}][price]"
                                                                        value="{{ $curDisplay }}"
                                                                        data-base="{{ $baseExGst }}"
                                                                        data-tax="{{ $grpRate }}"
                                                                        data-auto="{{ $expectedDisplay }}"
                                                                        data-target="{{ $prod->id }}-{{ $gIdx }}-{{ $pid }}"
                                                                        oninput="recalcReviewCell(this)"
                                                                        class="grb-input grb-input-primary">
                                                                    <button type="button" onclick="resetReviewAutoPrice(this)" title="Reset to Commission-calculated ₹{{ number_format($expectedDisplay, 2) }}" class="grb-btn grb-btn-slate grb-btn-xs">Auto</button>
                                                                </div>
                                                                <div style="font-size:10.5px; color:#6b7280; margin-top:3px;" class="gst-live-incl-{{ $prod->id }}-{{ $gIdx }}-{{ $pid }}">
                                                                    With {{ number_format($grpRate, 0) }}% GST: ₹{{ number_format($withTax, 2) }}
                                                                </div>
                                                            </td>
                                                        @endforeach
                                                    </tr>

                                                    <!-- Row 4: MRP -->
                                                    <tr>
                                                        <td class="grb-row-label" style="color:#6b7280;">
                                                            MRP (₹)
                                                            <div class="grb-row-sub">Optional printed retail MRP</div>
                                                        </td>
                                                        @foreach($packs as $pid => $pData)
                                                            <td>
                                                                <input type="number" step="0.01" min="0"
                                                                    name="groups[{{ $grpKey }}][packs][{{ $pid }}][mrp]"
                                                                    value="{{ $pData['mrp'] }}"
                                                                    placeholder="MRP"
                                                                    class="grb-input">
                                                            </td>
                                                        @endforeach
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <!-- Flat Attributes Fallback Table -->
                                <div class="grb-table-wrap" style="margin-top:12px;">
                                    <table class="grb-matrix" style="text-align:left;">
                                        <thead>
                                            <tr>
                                                <th>Packing</th>
                                                <th>Shade</th>
                                                <th>Seller Price (Incl. GST)</th>
                                                <th>Base (Ex-GST)</th>
                                                <th>GST Rate</th>
                                                <th>Display Price (₹)</th>
                                                <th>MRP (₹)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($gstSkus as $sku)
                                                @php
                                                    $skuTax = (float)($sku->gst_rate ?: ($prod->tax ?: 18));
                                                    $skuSeller = (float)($sku->seller_price ?: $sku->price);
                                                    $skuBase = $skuTax > 0 ? round($skuSeller / (1 + ($skuTax / 100)), 2) : $skuSeller;
                                                @endphp
                                                <tr>
                                                    <td style="font-weight:700;">{{ $sku->boxPacking?->name ?? 'Pack #' . $sku->quantity }}</td>
                                                    <td>{{ $sku->shadeCard?->name ?? 'Color #' . $sku->color }}</td>
                                                    <td>
                                                        <input type="number" step="0.01" min="0" name="attributes[{{ $sku->id }}][seller_price]" value="{{ $skuSeller }}" class="grb-input">
                                                    </td>
                                                    <td style="font-weight:600; color:#374151;">₹{{ number_format($skuBase, 2) }}</td>
                                                    <td>
                                                        <span class="grb-badge grb-badge-green">Yes ({{ number_format($skuTax, 0) }}%)</span>
                                                        <input type="hidden" name="attributes[{{ $sku->id }}][is_gst_included]" value="1">
                                                    </td>
                                                    <td>
                                                        <input type="number" step="0.01" min="0" name="attributes[{{ $sku->id }}][price]" value="{{ $sku->price }}" class="grb-input grb-input-primary">
                                                    </td>
                                                    <td>
                                                        <input type="number" step="0.01" min="0" name="attributes[{{ $sku->id }}][mrp]" value="{{ $sku->mrp }}" placeholder="MRP" class="grb-input">
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            <!-- Card Footer Actions -->
                            <div class="grb-card-footer">
                                <span style="font-size:11.5px; color:#6b7280;">
                                    Tip: Edit Display Price to override auto-commission rate, or click <strong>Auto</strong> to restore formula pricing.
                                </span>
                                <div style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                                    <button type="submit" class="grb-btn grb-btn-amber">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                                        <span>Save Price Changes &amp; Log</span>
                                    </button>
                                    <button type="submit" name="approve_after_save" value="1" class="grb-btn grb-btn-green">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                        <span>Save Price &amp; Approve Live</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                @endif
            @empty
                <div class="grb-card" style="text-align:center; padding:40px 20px;">
                    <div class="grb-icon-xl" style="color:#9ca3af; margin-bottom:10px;">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <h4 style="font-size:15px; font-weight:700; color:#374151; margin:0;">No Products Pending GST Review</h4>
                    <p style="font-size:12.5px; color:#6b7280; margin-top:4px;">All GST-inclusive product packings have been reviewed and published.</p>
                </div>
            @endforelse
        </div>

        <!-- ========================================== -->
        <!-- TAB 2: REVIEW HISTORY & AUDIT LOGS         -->
        <!-- ========================================== -->
        <div id="tab-content-history" class="space-y-5 grb-hidden">
            <div class="grb-info-banner grb-info-blue">
                <svg style="width:20px;height:20px;color:#2563eb;margin-top:2px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <div>
                    <strong>Review History &amp; Audit Trail:</strong> Complete log of approved GST reviews, admin price adjustments, correction requests, and marketplace publications.
                </div>
            </div>

            <div class="grb-card" style="padding:0; overflow:hidden;">
                <div style="padding:14px 18px; border-bottom:1px solid #f3f4f6; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px;">
                    <h4 style="font-size:14px; font-weight:800; color:#1f2937; margin:0; display:flex; align-items:center; gap:8px;">
                        <svg style="color:#d97706;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span>Recent Review History ({{ count($historyLogs) }} Records)</span>
                    </h4>
                    <span style="font-size:11.5px; color:#6b7280;">Auto-generated upon review &amp; save</span>
                </div>

                <div style="overflow-x:auto;">
                    <table class="grb-matrix" style="text-align:left;">
                        <thead>
                            <tr>
                                <th>Date &amp; Time</th>
                                <th>Product Name</th>
                                <th>Seller / Company</th>
                                <th>Action</th>
                                <th>Reviewed By</th>
                                <th>Notes &amp; Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($historyLogs as $log)
                                @php
                                    $actionName = match($log->action) {
                                        'approved', 'approved_and_published' => 'Approved & Published Live',
                                        'pricing_adjusted_by_admin' => 'Pricing Adjusted by Admin',
                                        'submitted_for_gst_review' => 'Submitted for GST Review',
                                        'seller_updated_group_pricing' => 'Seller Updated Group Pricing',
                                        'seller_created_shade_group' => 'Seller Created Shade Group',
                                        'seller_added_shade_to_group' => 'Added Shade to Group',
                                        'seller_removed_shade_from_group' => 'Removed Shade from Group',
                                        'rejected' => 'Rejected',
                                        'corrections_requested' => 'Corrections Requested',
                                        default => ucfirst(str_replace('_', ' ', $log->action)),
                                    };
                                    $actionBadge = match($log->action) {
                                        'approved', 'approved_and_published' => 'grb-badge-green',
                                        'pricing_adjusted_by_admin' => 'grb-badge-blue',
                                        'submitted_for_gst_review', 'corrections_requested' => 'grb-badge-amber',
                                        'rejected' => 'grb-badge-red',
                                        default => 'grb-badge-gray',
                                    };
                                @endphp
                                <tr>
                                    <td style="white-space:nowrap; color:#6b7280;">
                                        {{ $log->created_at ? $log->created_at->format('d M Y, h:i A') : 'N/A' }}
                                    </td>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:8px;">
                                            @if($log->product?->image)
                                                <img src="{{ Helper::imageUrl($log->product->image) }}" style="width:32px; height:32px; border-radius:6px; object-fit:contain; border:1px solid #e5e7eb; flex-shrink:0;" onerror="this.onerror=null;this.src='{{ asset('img/Apni-Factory-3.png') }}';">
                                            @endif
                                            <div>
                                                <div style="font-weight:700; color:#111827;">{{ $log->product?->name ?? 'Product #' . $log->product_id }}</div>
                                                <div style="font-size:10.5px; color:#6b7280;">{{ $log->product?->category?->name ?? 'N/A' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="color:#374151; font-weight:600;">
                                        {{ $log->company?->name ?? $log->seller?->name ?? 'User #' . $log->seller_user_id }}
                                    </td>
                                    <td>
                                        <span class="grb-badge {{ $actionBadge }}">{{ $actionName }}</span>
                                    </td>
                                    <td style="color:#4b5563; font-weight:600;">
                                        {{ $log->reviewer?->name ?? ($log->seller?->name ?? 'Platform Admin') }}
                                    </td>
                                    <td style="color:#6b7280; max-width:300px;" title="{{ $log->notes }}">
                                        {{ \Illuminate\Support\Str::limit($log->notes ?: 'Reviewed and logged.', 90) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="padding:28px; text-align:center; color:#6b7280;">
                                        No review history logs recorded yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if(isset($approvedProducts) && $approvedProducts->count() > 0)
                <div class="grb-card space-y-4">
                    <h4 style="font-size:14px; font-weight:800; color:#1f2937; margin:0; padding-bottom:10px; border-bottom:1px solid #f3f4f6; display:flex; align-items:center; gap:8px;">
                        <svg style="color:#16a34a;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Recently Approved GST Products Live in Marketplace ({{ $approvedProducts->count() }})</span>
                    </h4>
                    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(260px, 1fr)); gap:12px;">
                        @foreach($approvedProducts as $aprod)
                            @php
                                $aprodGst = $aprod->product_attributes->filter(fn($s) => (int)$s->is_gst_included === 1 || $s->is_gst_included == '1');
                            @endphp
                            <div style="border:1px solid #e5e7eb; border-radius:10px; padding:12px; background:#f9fafb; display:flex; flex-direction:column; justify-content:space-between;">
                                <div style="display:flex; align-items:flex-start; gap:10px;">
                                    <img src="{{ Helper::imageUrl($aprod->image) }}" style="width:44px; height:44px; border-radius:8px; object-fit:contain; border:1px solid #e5e7eb; background:#ffffff; flex-shrink:0;" onerror="this.onerror=null;this.src='{{ asset('img/Apni-Factory-3.png') }}';">
                                    <div style="flex:1; min-width:0;">
                                        <div style="font-weight:700; color:#111827; font-size:13px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="{{ $aprod->name }}">{{ $aprod->name }}</div>
                                        <div style="font-size:11px; color:#6b7280;">{{ $aprod->user?->company?->name ?? 'Seller' }} &bull; {{ $aprod->category?->name ?? 'Category' }}</div>
                                        <span class="grb-badge grb-badge-green" style="margin-top:4px;">Active &amp; Live</span>
                                    </div>
                                </div>
                                @if($aprodGst->count() > 0)
                                    <div style="margin-top:10px; padding-top:8px; border-top:1px solid #e5e7eb; font-size:11px; color:#374151;">
                                        @foreach($aprodGst->take(3) as $gsku)
                                            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:3px;">
                                                <span>{{ $gsku->boxPacking?->name ?? 'Pack' }} ({{ $gsku->shadeCard?->name ?? 'Color' }})</span>
                                                <span style="font-weight:800; color:#d97706;">₹{{ number_format((float)$gsku->price, 2) }}</span>
                                            </div>
                                        @endforeach
                                        @if($aprodGst->count() > 3)
                                            <div style="font-size:10px; color:#6b7280; text-align:right; margin-top:3px;">+{{ $aprodGst->count() - 3 }} more packings</div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <script>
        function recalcReviewCell(inputEl) {
            const target = inputEl.getAttribute('data-target');
            const base = parseFloat(inputEl.getAttribute('data-base') || '0');
            const tax = parseFloat(inputEl.getAttribute('data-tax') || '18');
            const val = parseFloat(inputEl.value || '0');

            const commEl = document.querySelector('.gst-live-comm-' + target);
            if (commEl && !isNaN(val) && !isNaN(base)) {
                const margin = val - base;
                commEl.textContent = 'Margin: ' + (margin >= 0 ? '+' : '') + '₹' + margin.toFixed(2);
                commEl.style.color = margin >= 0 ? '#15803d' : '#b91c1c';
            }
            const inclEl = document.querySelector('.gst-live-incl-' + target);
            if (inclEl && !isNaN(val)) {
                const incl = val * (1 + (tax / 100));
                inclEl.textContent = 'With ' + Math.round(tax) + '% GST: ₹' + incl.toFixed(2);
            }
        }

        function resetReviewAutoPrice(btnEl) {
            const inputEl = btnEl.parentElement.querySelector('input[type="number"]');
            if (!inputEl) return;
            const autoVal = inputEl.getAttribute('data-auto');
            if (autoVal !== null && autoVal !== '') {
                inputEl.value = parseFloat(autoVal).toFixed(2);
                recalcReviewCell(inputEl);
            }
        }

        function toggleReviewDrawer(showId, hideId) {
            const el = document.getElementById(showId);
            if (el) {
                el.classList.toggle('grb-hidden');
            }
            if (hideId) {
                const other = document.getElementById(hideId);
                if (other) other.classList.add('grb-hidden');
            }
        }

        function filterPendingGstCards(query) {
            const q = (query || '').trim().toLowerCase();
            document.querySelectorAll('.gst-review-product-card').forEach(function (card) {
                const haystack = (card.getAttribute('data-search') || '').toLowerCase();
                card.style.display = (q === '' || haystack.indexOf(q) !== -1) ? '' : 'none';
            });
        }

        function toggleSelectAllPendingGst(isChecked) {
            document.querySelectorAll('.gst-pending-checkbox').forEach(function (cb) {
                const card = cb.closest('.gst-review-product-card');
                if (!card || card.style.display !== 'none') {
                    cb.checked = !!isChecked;
                }
            });
            updateGstSelectionCounter();
        }

        function updateGstSelectionCounter() {
            const checkboxes = Array.from(document.querySelectorAll('.gst-pending-checkbox'));
            const checkedCount = checkboxes.filter(cb => cb.checked).length;
            const badge = document.getElementById('bulkSelectedGstBadge');
            if (badge) {
                badge.textContent = 'Selected: ' + checkedCount;
            }
            const selectAll = document.getElementById('selectAllPendingGst');
            if (selectAll && checkboxes.length > 0) {
                selectAll.checked = (checkedCount === checkboxes.length);
            }
        }

        function submitBulkGstApprove(event) {
            const checked = Array.from(document.querySelectorAll('.gst-pending-checkbox')).filter(cb => cb.checked);
            if (checked.length === 0) {
                alert('Please select at least one pending product to approve.');
                return false;
            }
            if (!confirm('Approve ' + checked.length + ' selected product(s), publish them live, and remove them from Pending Reviews?')) {
                return false;
            }
            const container = document.getElementById('bulkApproveHiddenIds');
            container.innerHTML = '';
            checked.forEach(function (cb) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'product_ids[]';
                input.value = cb.value;
                container.appendChild(input);
            });
            return true;
        }

        function switchReviewTab(tab) {
            const pendingContent = document.getElementById('tab-content-pending');
            const historyContent = document.getElementById('tab-content-history');
            const pendingBtn = document.getElementById('tab-btn-pending');
            const historyBtn = document.getElementById('tab-btn-history');

            if (!pendingContent || !historyContent || !pendingBtn || !historyBtn) return;

            if (tab === 'pending') {
                pendingContent.classList.remove('grb-hidden');
                historyContent.classList.add('grb-hidden');
                pendingBtn.className = 'grb-tab-btn grb-tab-active';
                historyBtn.className = 'grb-tab-btn grb-tab-inactive';
            } else {
                pendingContent.classList.add('grb-hidden');
                historyContent.classList.remove('grb-hidden');
                historyBtn.className = 'grb-tab-btn grb-tab-active';
                pendingBtn.className = 'grb-tab-btn grb-tab-inactive';
            }
        }
    </script>
</x-filament::page>
