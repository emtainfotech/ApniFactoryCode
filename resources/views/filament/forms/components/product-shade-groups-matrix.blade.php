@php
    $product = $getRecord();
    $groupsList = $this->groupsState ?? [];
    $commissionRate = (float) ($this->effectiveCommissionRate ?? 33.33);
    $defaultTax = (float) ($this->defaultTaxRate ?? 18.0);

    $assignedShadeIds = [];
    foreach ($groupsList as $grp) {
        foreach ((array) ($grp['shades'] ?? []) as $sid) {
            $assignedShadeIds[] = (int) $sid;
        }
    }
    $assignedShadeIds = array_values(array_unique($assignedShadeIds));

    $categoryShades = $product && $product->category_id
        ? \App\Models\ShadeCard::where('category_id', $product->category_id)->orderBy('name')->get(['id', 'name', 'hexcode'])
        : collect();
    $unassignedShades = $categoryShades->filter(fn ($s) => !in_array((int) $s->id, $assignedShadeIds, true));

    $usedPackIds = [];
    foreach ($groupsList as $grp) {
        foreach (array_keys((array) ($grp['packs'] ?? [])) as $pid) {
            $usedPackIds[] = (int) $pid;
        }
    }
    $usedPackIds = array_values(array_unique(array_filter($usedPackIds)));

    $boxPackings = \App\Models\BoxPacking::where(function ($q) use ($usedPackIds) {
        $q->whereIn('status', ['1', 'Active', 1]);
        if (!empty($usedPackIds)) {
            $q->orWhereIn('id', $usedPackIds);
        }
    })->orderBy('name', 'asc')->get(['id', 'name', 'pcs']);

    $boxPackingsById = $boxPackings->keyBy('id');

    $reviewHistories = $product && $product->id
        ? \App\Models\ProductReviewHistory::where('product_id', $product->id)
            ->with(['reviewer', 'seller'])
            ->orderBy('id', 'desc')
            ->limit(25)
            ->get()
        : collect();
@endphp

<style>
    .apg-wrap { font-family: inherit; color: #111827; }
    .apg-wrap svg { width: 15px; height: 15px; flex-shrink: 0; display: inline-block; }
    .apg-card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: 0 1px 2px rgba(0,0,0,0.04); overflow: hidden; }
    .apg-group-card { background: #ffffff; border: 1px solid #d1d5db; border-left: 4px solid #d97706; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; }
    .apg-head { padding: 14px 16px; background: #f9fafb; border-bottom: 1px solid #e5e7eb; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; }
    .apg-btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; border: 1px solid transparent; transition: all 0.15s ease; white-space: nowrap; }
    .apg-btn-primary { background: #d97706; color: #ffffff; }
    .apg-btn-primary:hover { background: #b45309; }
    .apg-btn-green { background: #16a34a; color: #ffffff; }
    .apg-btn-green:hover { background: #15803d; }
    .apg-btn-blue { background: #2563eb; color: #ffffff; }
    .apg-btn-blue:hover { background: #1d4ed8; }
    .apg-btn-outline { background: #ffffff; color: #374151; border-color: #d1d5db; }
    .apg-btn-outline:hover { background: #f3f4f6; }
    .apg-btn-danger-outline { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
    .apg-btn-danger-outline:hover { background: #fee2e2; }
    .apg-btn-xs { padding: 3px 8px; font-size: 11px; border-radius: 6px; }
    .apg-input { width: 100%; border: 1px solid #d1d5db; border-radius: 6px; padding: 5px 8px; font-size: 12.5px; font-weight: 600; color: #111827; background: #ffffff; }
    .apg-input:focus { outline: none; border-color: #d97706; box-shadow: 0 0 0 2px rgba(217,119,6,0.18); }
    .apg-shade-dot { width: 12px; height: 12px; border-radius: 9999px; border: 1px solid rgba(0,0,0,0.22); display: inline-block; flex-shrink: 0; }
    .apg-shade-pill { display: inline-flex; align-items: center; gap: 6px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 9999px; padding: 3px 10px; font-size: 12px; font-weight: 600; color: #1e293b; }
    .apg-matrix-wrap { overflow-x: auto; }
    .apg-matrix { width: 100%; border-collapse: collapse; font-size: 12.5px; text-align: center; }
    .apg-matrix thead th { background: #1f2937; color: #f9fafb; padding: 10px 12px; font-weight: 700; border-right: 1px solid #374151; white-space: nowrap; }
    .apg-matrix thead th:last-child { border-right: none; }
    .apg-matrix tbody td { padding: 10px 12px; border-top: 1px solid #e5e7eb; border-right: 1px solid #f1f5f9; vertical-align: middle; }
    .apg-matrix tbody td:last-child { border-right: none; }
    .apg-tier-label { text-align: left !important; min-width: 195px; width: 210px; }
    .apg-badge { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 700; }
    .apg-badge-amber { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
    .apg-badge-blue { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .apg-badge-green { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
    .apg-badge-slate { background: #f3f4f6; color: #374151; border: 1px solid #d1d5db; }
</style>

<div class="apg-wrap space-y-5">
    <!-- Top Summary & Create New Group Trigger -->
    <div class="apg-card p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-base font-bold text-gray-900">
                        Shade Groups &amp; Pricing Matrix
                    </h3>
                    <span class="apg-badge apg-badge-amber">
                        Seller-Style Group View
                    </span>
                    <span class="apg-badge apg-badge-blue">
                        Commission: +{{ number_format($commissionRate, 2) }}%
                    </span>
                    <span class="apg-badge apg-badge-slate">
                        {{ count($groupsList) }} {{ count($groupsList) === 1 ? 'Group' : 'Groups' }} &bull; {{ count($assignedShadeIds) }} Assigned Shades
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-1">
                    Manage product prices shade-group wise, assign or remove shades, add or edit pack sizes, toggle GST Included calculation, and update Factory / Display / MRP prices directly.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        wire:click="$toggle('showCreateGroupPanel')"
                        class="apg-btn apg-btn-primary">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>{{ $this->showCreateGroupPanel ? 'Close New Group' : 'Add New Shade Group' }}</span>
                </button>
            </div>
        </div>

        <!-- Collapsible Create New Shade Group Form -->
        @if($this->showCreateGroupPanel)
            <div class="mt-4 pt-4 border-t border-gray-200 bg-gray-50 p-4 rounded-xl border">
                <h4 class="text-sm font-bold text-gray-800 mb-3">Create New Shade Group</h4>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Group Name *</label>
                        <input type="text"
                               wire:model.defer="newGroupName"
                               placeholder="e.g. Dark & Deep Shades"
                               class="apg-input">
                    </div>
                    <div class="flex items-end gap-3">
                        <label class="inline-flex items-center gap-2 px-3 py-2 bg-white border border-gray-300 rounded-lg cursor-pointer text-xs font-bold text-gray-800">
                            <input type="checkbox"
                                   wire:model.defer="newGroupGstIncluded"
                                   id="admin_new_grp_gst"
                                   onchange="adminToggleNewGroupGst(this.checked)"
                                   class="rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                            <span>GST Included?</span>
                        </label>
                    </div>
                    <div id="admin_new_grp_gst_rate_wrap" style="{{ $this->newGroupGstIncluded ? '' : 'display:none;' }}">
                        <label class="block text-xs font-bold text-gray-700 mb-1">GST %</label>
                        <input type="number"
                               step="0.01"
                               min="0"
                               max="100"
                               id="admin_new_grp_gst_rate"
                               wire:model.defer="newGroupGstRate"
                               oninput="adminRecalcNewGroupAll()"
                               class="apg-input">
                    </div>
                </div>

                <!-- Unassigned Shades Selector -->
                <div class="mb-4">
                    <label class="block text-xs font-bold text-gray-700 mb-1">
                        Select Unassigned Shades ({{ $unassignedShades->count() }} available in category):
                    </label>
                    <div class="flex flex-wrap gap-2 p-3 bg-white border border-gray-200 rounded-lg max-h-40 overflow-y-auto">
                        @forelse($unassignedShades as $uShade)
                            <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border border-gray-200 bg-gray-50 text-xs font-semibold text-gray-800 cursor-pointer hover:bg-amber-50">
                                <input type="checkbox"
                                       value="{{ $uShade->id }}"
                                       wire:model.defer="newGroupShades"
                                       class="rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                                <span class="apg-shade-dot" style="background-color: {{ $uShade->hexcode ?: '#6b7280' }};"></span>
                                <span>{{ $uShade->name }}</span>
                            </label>
                        @empty
                            <span class="text-xs text-gray-500 italic">All shades in this product's category are already assigned to groups.</span>
                        @endforelse
                    </div>
                </div>

                <!-- Pack Sizes Toggle Chips -->
                <div class="mb-3">
                    <label class="block text-xs font-bold text-gray-700 mb-1">Active Pack Size Columns:</label>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($boxPackings as $bp)
                            @php $isColOn = in_array((int) $bp->id, $this->newGroupVisiblePackIds, true); @endphp
                            <button type="button"
                                    wire:click="toggleNewGroupPackColumn({{ (int) $bp->id }})"
                                    class="apg-btn apg-btn-xs {{ $isColOn ? 'apg-btn-primary' : 'apg-btn-outline' }}">
                                <span>{{ $bp->name }}</span>
                                @if(!empty($bp->pcs))
                                    <span class="opacity-75">({{ (int) $bp->pcs }} pcs)</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- New Group Pricing Matrix -->
                <div class="apg-matrix-wrap border border-gray-200 rounded-lg mb-3 bg-white">
                    <table class="apg-matrix">
                        <thead>
                            <tr>
                                <th class="apg-tier-label">Tier</th>
                                @foreach($this->newGroupVisiblePackIds as $pid)
                                    @php $bp = $boxPackingsById->get((int) $pid); @endphp
                                    <th style="min-width: 135px;">
                                        <div>{{ $bp?->name ?? ('Pack #' . $pid) }}</div>
                                        @if(!empty($bp?->pcs))
                                            <div class="text-[10px] font-normal text-gray-300">({{ (int) $bp->pcs }} {{ (int) $bp->pcs === 1 ? 'pc' : 'pcs' }}/ box)</div>
                                        @endif
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="bg-gray-50">
                                <td class="apg-tier-label font-bold text-gray-800">
                                    1. Factory Price (₹)
                                </td>
                                @foreach($this->newGroupVisiblePackIds as $pid)
                                    <td>
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               id="admin_new_grp_fact_{{ $pid }}"
                                               data-admin-new-pack="{{ $pid }}"
                                               wire:model.defer="newGroupPacks.{{ $pid }}.seller_price"
                                               oninput="adminCalcNewGroupPrice('{{ $pid }}')"
                                               placeholder="0.00"
                                               class="apg-input text-right">
                                        <div id="admin_new_grp_exgst_{{ $pid }}" class="text-[11px] font-semibold text-green-700 mt-1"></div>
                                    </td>
                                @endforeach
                            </tr>
                            <tr style="background:#eff6ff;">
                                <td class="apg-tier-label font-bold text-blue-700">
                                    2. Display Price (₹)
                                    <div class="text-[10px] text-gray-500 font-normal">+{{ number_format($commissionRate, 2) }}% comm.</div>
                                </td>
                                @foreach($this->newGroupVisiblePackIds as $pid)
                                    <td>
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               id="admin_new_grp_disp_{{ $pid }}"
                                               wire:model.defer="newGroupPacks.{{ $pid }}.price"
                                               placeholder="Auto"
                                               class="apg-input text-right font-bold text-blue-700">
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                <td class="apg-tier-label text-gray-600 font-semibold">3. MRP (₹)</td>
                                @foreach($this->newGroupVisiblePackIds as $pid)
                                    <td>
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               wire:model.defer="newGroupPacks.{{ $pid }}.mrp"
                                               placeholder="Optional"
                                               class="apg-input text-right text-gray-600">
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button"
                            wire:click="$set('showCreateGroupPanel', false)"
                            class="apg-btn apg-btn-outline">Cancel</button>
                    <button type="button"
                            wire:click="createShadeGroupAdmin"
                            wire:loading.attr="disabled"
                            class="apg-btn apg-btn-green">Create Shade Group</button>
                </div>
            </div>
        @endif
    </div>

    <!-- Existing Shade Groups Cards -->
    @forelse($groupsList as $groupKey => $group)
        @php
            $loopNum = $loop->iteration;
            $groupName = $group['name'] ?? ('Group ' . $loopNum);
            $isGst = !empty($group['is_gst_included']);
            $gstRate = (float) ($group['gst_rate'] ?? $defaultTax);
            $shadesInfo = $group['shades_info'] ?? [];
            $packs = (array) ($group['packs'] ?? []);
            $groupPackIds = array_keys($packs);
        @endphp

        <div class="apg-group-card" wire:key="admin_group_{{ $groupKey }}">
            <!-- Group Header -->
            <div class="apg-head">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-1 rounded-lg bg-amber-600 text-white text-xs font-extrabold">
                        #{{ $loopNum }}
                    </span>
                    <div class="flex items-center border border-gray-300 rounded-lg overflow-hidden bg-white">
                        <span class="px-2.5 py-1.5 bg-gray-100 text-xs font-bold text-gray-600 border-r border-gray-300">Group</span>
                        <input type="text"
                               wire:model.defer="groupsState.{{ $groupKey }}.name"
                               class="px-2.5 py-1 text-sm font-bold text-gray-900 border-0 focus:ring-0 w-48 sm:w-64">
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            wire:click="openAddSizePanel('{{ $groupKey }}')"
                            class="apg-btn apg-btn-outline">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Add Size</span>
                    </button>

                    <!-- GST Controls -->
                    <div class="flex items-center gap-2 px-3 py-1 bg-white border border-gray-300 rounded-lg">
                        <label class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-800 cursor-pointer">
                            <input type="checkbox"
                                   id="admin_edit_gst_{{ $groupKey }}"
                                   wire:model.defer="groupsState.{{ $groupKey }}.is_gst_included"
                                   onchange="adminToggleGroupGst('{{ $groupKey }}', this.checked)"
                                   class="rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                            <span>GST Included?</span>
                        </label>
                        <div id="admin_gst_rate_wrap_{{ $groupKey }}" class="flex items-center gap-1 ml-1" style="{{ $isGst ? '' : 'display:none;' }}">
                            <span class="text-xs text-gray-500">GST %:</span>
                            <input type="number"
                                   step="0.01"
                                   min="0"
                                   max="100"
                                   id="admin_edit_gst_rate_{{ $groupKey }}"
                                   wire:model.defer="groupsState.{{ $groupKey }}.gst_rate"
                                   oninput="adminRecalcGroupAll('{{ $groupKey }}')"
                                   class="w-16 px-1.5 py-0.5 text-xs font-bold text-center border border-gray-300 rounded">
                        </div>
                    </div>

                    <button type="button"
                            wire:click="recalculateGroupDisplayPricesAdmin('{{ $groupKey }}')"
                            title="Recompute Display Prices from Factory Price, GST & Commission"
                            class="apg-btn apg-btn-outline">
                        Auto-Calc
                    </button>

                    <button type="button"
                            wire:click="updateGroupPricingAdmin('{{ $groupKey }}')"
                            wire:loading.attr="disabled"
                            wire:target="updateGroupPricingAdmin('{{ $groupKey }}')"
                            class="apg-btn apg-btn-green">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Update Group Pricing</span>
                    </button>

                    <button type="button"
                            onclick="confirm('Delete entire group \"{{ addslashes($groupName) }}\" and all its SKUs?') || event.stopImmediatePropagation()"
                            wire:click="deleteShadeGroupAdmin('{{ $groupKey }}')"
                            title="Delete Group"
                            class="apg-btn apg-btn-danger-outline">
                        Delete Group
                    </button>
                </div>
            </div>

            <!-- Inline Add Size Panel (when toggled for this group) -->
            @if($this->activeSizePanelGroup === $groupKey)
                <div class="p-4 bg-blue-50/70 border-b border-blue-200 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="text-xs font-bold text-blue-900">
                            Add Pack Size Column to "{{ $groupName }}"
                        </div>
                        <button type="button"
                                wire:click="$toggle('showQuickSizeForm')"
                                class="apg-btn apg-btn-xs apg-btn-outline">
                            {{ $this->showQuickSizeForm ? 'Close Quick Size Creator' : '+ Create New Pack Size' }}
                        </button>
                    </div>

                    @if($this->showQuickSizeForm)
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 p-3 bg-white border border-blue-200 rounded-lg">
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 mb-1">Size Name (e.g. 10 Ltr)</label>
                                <input type="text" wire:model.defer="quickSizeName" class="apg-input" placeholder="e.g. 10 Ltr">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 mb-1">Pcs / Box</label>
                                <input type="number" min="1" wire:model.defer="quickSizePcs" class="apg-input">
                            </div>
                            <div class="flex items-end">
                                <button type="button" wire:click="createQuickBoxPackingAdmin" class="apg-btn apg-btn-blue">Save Pack Size</button>
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Select Pack Size</label>
                            <select wire:model.defer="addSizePackId" class="apg-input">
                                <option value="">-- Choose Size --</option>
                                @foreach($boxPackings as $bp)
                                    @php $alreadyInGroup = in_array((int) $bp->id, array_map('intval', $groupPackIds), true); @endphp
                                    <option value="{{ $bp->id }}" {{ $alreadyInGroup ? 'disabled' : '' }}>
                                        {{ \App\Helper\Helper::formatBoxPackingWithPcs($bp->name, $bp->pcs) }}{{ $alreadyInGroup ? ' (Already added)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Factory Price (₹)</label>
                            <input type="number" step="0.01" min="0" wire:model.defer="addSizeSellerPrice" class="apg-input" placeholder="0.00">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">MRP (₹) (Optional)</label>
                            <input type="number" step="0.01" min="0" wire:model.defer="addSizeMrp" class="apg-input" placeholder="Optional">
                        </div>
                        <div class="flex gap-2">
                            <button type="button" wire:click="addSizeToGroupAdmin('{{ $groupKey }}')" class="apg-btn apg-btn-blue">Add Size to Group</button>
                            <button type="button" wire:click="$set('activeSizePanelGroup', '')" class="apg-btn apg-btn-outline">Cancel</button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Assigned Shades Row -->
            <div class="px-4 py-3 bg-white border-b border-gray-200">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <div class="text-xs font-bold text-gray-700">
                        Assigned Shades ({{ count($shadesInfo) }})
                    </div>

                    @if($unassignedShades->count() > 0)
                        <div class="flex items-center gap-2">
                            <select wire:model.defer="selectedAddShadeByGroup.{{ $groupKey }}"
                                    class="text-xs border border-gray-300 rounded-lg px-2 py-1 bg-white text-gray-800">
                                <option value="">+ Select shade to assign ({{ $unassignedShades->count() }} available)...</option>
                                @foreach($unassignedShades as $availShade)
                                    <option value="{{ $availShade->id }}">{{ $availShade->name }}</option>
                                @endforeach
                            </select>
                            <button type="button"
                                    wire:click="addShadeToGroupAdmin('{{ $groupKey }}')"
                                    class="apg-btn apg-btn-xs apg-btn-blue">
                                Add Shade
                            </button>
                        </div>
                    @else
                        <span class="apg-badge apg-badge-slate">All category shades assigned</span>
                    @endif
                </div>

                <div class="flex flex-wrap gap-1.5">
                    @forelse($shadesInfo as $sInfo)
                        @php $sId = (int) ($sInfo['id'] ?? 0); @endphp
                        <span class="apg-shade-pill">
                            <span class="apg-shade-dot" style="background-color: {{ $sInfo['hexcode'] ?? '#6b7280' }};"></span>
                            <span>{{ $sInfo['name'] ?? ('Shade #' . $sId) }}</span>
                            <button type="button"
                                    wire:click="removeShadeFromGroupAdmin('{{ $groupKey }}', {{ $sId }})"
                                    title="Remove shade from group"
                                    class="text-red-600 hover:text-red-800 font-bold ml-1 text-sm leading-none">&times;</button>
                        </span>
                    @empty
                        <span class="text-xs text-red-600 italic">No shades assigned to this group yet.</span>
                    @endforelse
                </div>
            </div>

            <!-- Inline Swap/Edit Size Bar (when clicking Edit Size on a pack column) -->
            @if($this->swapSizeGroupKey === $groupKey && $this->swapOldPackId > 0)
                <div class="px-4 py-3 bg-amber-50 border-b border-amber-200 flex flex-wrap items-center justify-between gap-2">
                    <div class="text-xs font-bold text-amber-900">
                        Replace Size "{{ \App\Helper\Helper::getboxpackingnamebyid($this->swapOldPackId) }}" in "{{ $groupName }}":
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <select wire:model.defer="swapNewPackId" class="text-xs border border-gray-300 rounded-lg px-2 py-1 bg-white">
                            @foreach($boxPackings as $bp)
                                @php $taken = in_array((int) $bp->id, array_map('intval', $groupPackIds), true) && (int) $bp->id !== (int) $this->swapOldPackId; @endphp
                                <option value="{{ $bp->id }}" {{ $taken ? 'disabled' : '' }}>
                                    {{ \App\Helper\Helper::formatBoxPackingWithPcs($bp->name, $bp->pcs) }}{{ $taken ? ' (In group)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <button type="button" wire:click="swapGroupSizeAdmin" class="apg-btn apg-btn-xs apg-btn-primary">Apply New Size</button>
                        <button type="button" wire:click="$set('swapSizeGroupKey', '')" class="apg-btn apg-btn-xs apg-btn-outline">Cancel</button>
                    </div>
                </div>
            @endif

            <!-- Pricing Matrix Table -->
            @if(count($packs) > 0)
                <div class="apg-matrix-wrap">
                    <table class="apg-matrix">
                        <thead>
                            <tr>
                                <th class="apg-tier-label">Pricing Tier</th>
                                @foreach($packs as $pid => $pData)
                                    @php
                                        $packName = \App\Helper\Helper::formatSizeInchMm($pData['pack_name'] ?? \App\Helper\Helper::getboxpackingnamebyid($pid));
                                        $packPcs = (int) ($pData['pack_pcs'] ?? 0);
                                    @endphp
                                    <th style="min-width: 150px;">
                                        <div class="font-bold">{{ $packName }}</div>
                                        @if($packPcs > 0)
                                            <div class="text-[11px] font-normal text-gray-300">({{ $packPcs }} {{ $packPcs === 1 ? 'pc' : 'pcs' }}/ box)</div>
                                        @endif
                                        <div class="flex justify-center items-center gap-1 mt-1.5">
                                            <button type="button"
                                                    wire:click="startSwapGroupSize('{{ $groupKey }}', {{ (int) $pid }})"
                                                    class="px-2 py-0.5 text-[10px] rounded border border-gray-400 text-gray-100 hover:bg-gray-700">
                                                Edit Size
                                            </button>
                                            @if(count($packs) > 1)
                                                <button type="button"
                                                        onclick="confirm('Remove pack size \"{{ addslashes($packName) }}\" from this group?') || event.stopImmediatePropagation()"
                                                        wire:click="removeSizeFromGroupAdmin('{{ $groupKey }}', {{ (int) $pid }})"
                                                        class="px-1.5 py-0.5 text-[10px] rounded border border-red-400 text-red-200 hover:bg-red-700">
                                                    &times;
                                                </button>
                                            @endif
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Row 1: Factory Price -->
                            <tr class="bg-gray-50">
                                <td class="apg-tier-label">
                                    <span class="apg-badge apg-badge-slate">1. Factory Price</span>
                                    <div class="text-[11px] text-gray-500 mt-0.5">Amount seller receives</div>
                                </td>
                                @foreach($packs as $pid => $pData)
                                    @php
                                        $sellerVal = (float) ($pData['seller_price'] ?? 0);
                                        $exGstInit = ($isGst && $sellerVal > 0 && $gstRate > 0)
                                            ? number_format($sellerVal / (1 + ($gstRate / 100)), 2, '.', '')
                                            : '';
                                    @endphp
                                    <td>
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               id="admin_fact_{{ $groupKey }}_{{ $pid }}"
                                               data-admin-pack-for="{{ $groupKey }}"
                                               data-pack-id="{{ $pid }}"
                                               wire:model.defer="groupsState.{{ $groupKey }}.packs.{{ $pid }}.seller_price"
                                               oninput="adminCalcGroupDisplayPrice('{{ $groupKey }}', '{{ $pid }}')"
                                               class="apg-input text-right font-semibold"
                                               placeholder="0.00">
                                        <div id="admin_exgst_{{ $groupKey }}_{{ $pid }}"
                                             class="text-[11px] font-semibold text-green-700 mt-1">
                                            {{ $exGstInit ? ('Ex-GST: ₹' . $exGstInit) : '' }}
                                        </div>
                                    </td>
                                @endforeach
                            </tr>

                            <!-- Row 2: Display Price -->
                            <tr style="background-color: #eff6ff;">
                                <td class="apg-tier-label">
                                    <span class="apg-badge apg-badge-blue">2. Display Price</span>
                                    <div class="text-[11px] text-gray-600 mt-0.5">+{{ number_format($commissionRate, 2) }}% comm. (Admin editable)</div>
                                </td>
                                @foreach($packs as $pid => $pData)
                                    <td>
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               id="admin_disp_{{ $groupKey }}_{{ $pid }}"
                                               wire:model.defer="groupsState.{{ $groupKey }}.packs.{{ $pid }}.price"
                                               class="apg-input text-right font-bold text-blue-700"
                                               placeholder="Auto">
                                    </td>
                                @endforeach
                            </tr>

                            <!-- Row 3: MRP -->
                            <tr>
                                <td class="apg-tier-label">
                                    <span class="apg-badge apg-badge-slate">3. MRP Price</span>
                                    <div class="text-[11px] text-gray-500 mt-0.5">Maximum Retail Price</div>
                                </td>
                                @foreach($packs as $pid => $pData)
                                    <td>
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               wire:model.defer="groupsState.{{ $groupKey }}.packs.{{ $pid }}.mrp"
                                               class="apg-input text-right text-gray-600"
                                               placeholder="Optional">
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-4 text-center text-xs text-gray-500">
                    No pack sizes in this group yet. Click <strong>Add Size</strong> above to add pricing columns.
                </div>
            @endif
        </div>
    @empty
        <div class="apg-card p-6 text-center text-gray-500">
            <div class="text-sm font-bold text-gray-700 mb-1">No Shade Groups Configured</div>
            <div class="text-xs mb-3">Click <strong>Add New Shade Group</strong> above to group shades and price them together just like the Seller Panel.</div>
        </div>
    @endforelse

    <!-- Product Price Revision & Audit History -->
    <div class="apg-card">
        <div class="apg-head">
            <div>
                <h4 class="text-sm font-bold text-gray-900">Product Price Revision &amp; Review Audit History</h4>
                <p class="text-xs text-gray-500">Timeline of seller/admin pricing adjustments, shade group updates, and approvals.</p>
            </div>
            <span class="apg-badge apg-badge-slate">Showing {{ $reviewHistories->count() }} logs</span>
        </div>
        <div class="apg-matrix-wrap">
            <table class="apg-matrix text-left" style="text-align: left;">
                <thead style="background:#f3f4f6;">
                    <tr>
                        <th style="background:#f3f4f6;color:#374151;border-right:none;">Date &amp; Time</th>
                        <th style="background:#f3f4f6;color:#374151;border-right:none;">Action</th>
                        <th style="background:#f3f4f6;color:#374151;border-right:none;">Performed By</th>
                        <th style="background:#f3f4f6;color:#374151;border-right:none;">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reviewHistories as $hist)
                        <tr>
                            <td class="text-xs text-gray-600 whitespace-nowrap" style="text-align:left;">
                                {{ $hist->created_at ? $hist->created_at->format('d M Y, h:i A') : '-' }}
                            </td>
                            <td class="text-xs font-bold text-gray-800" style="text-align:left;">
                                {{ ucwords(str_replace('_', ' ', (string) $hist->action)) }}
                            </td>
                            <td class="text-xs text-gray-700" style="text-align:left;">
                                {{ $hist->reviewer?->name ?? $hist->seller?->name ?? 'System' }}
                            </td>
                            <td class="text-xs text-gray-600" style="text-align:left;">
                                {{ $hist->notes }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-xs text-gray-400 py-4">No price revision logs recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    (function () {
        const commRate = parseFloat(@json($commissionRate)) || 0;
        const defaultTax = parseFloat(@json($defaultTax)) || 18;

        function computePrices(enteredPrice, isGstIncluded, gstRate) {
            const val = parseFloat(enteredPrice);
            if (isNaN(val) || val <= 0) {
                return { exGst: '', display: '' };
            }
            const gstPct = parseFloat(gstRate) || 0;
            const base = (isGstIncluded && gstPct > 0) ? (val / (1 + (gstPct / 100))) : val;
            const disp = base * (1 + (commRate / 100));
            return {
                exGst: base.toFixed(2),
                display: (Math.round(disp * 100) / 100).toFixed(2)
            };
        }

        function syncInputVal(el, newVal) {
            if (!el) return;
            el.value = newVal;
            el.dispatchEvent(new Event('input', { bubbles: true }));
        }

        window.adminToggleGroupGst = function (groupKey, isChecked) {
            const wrap = document.getElementById('admin_gst_rate_wrap_' + groupKey);
            if (wrap) {
                wrap.style.display = isChecked ? 'flex' : 'none';
            }
            window.adminRecalcGroupAll(groupKey);
        };

        window.adminRecalcGroupAll = function (groupKey) {
            document.querySelectorAll(`[data-admin-pack-for="${groupKey}"]`).forEach(function (inp) {
                const pid = inp.getAttribute('data-pack-id');
                if (pid) window.adminCalcGroupDisplayPrice(groupKey, pid);
            });
        };

        window.adminCalcGroupDisplayPrice = function (groupKey, packId) {
            const factEl = document.getElementById(`admin_fact_${groupKey}_${packId}`);
            const dispEl = document.getElementById(`admin_disp_${groupKey}_${packId}`);
            const exGstEl = document.getElementById(`admin_exgst_${groupKey}_${packId}`);
            const gstChk = document.getElementById(`admin_edit_gst_${groupKey}`);
            const gstRateEl = document.getElementById(`admin_edit_gst_rate_${groupKey}`);
            if (!factEl || !dispEl) return;

            const isGst = !!(gstChk && gstChk.checked);
            const gstRate = gstRateEl ? gstRateEl.value : defaultTax;
            const res = computePrices(factEl.value, isGst, gstRate);

            syncInputVal(dispEl, res.display);
            if (exGstEl) {
                exGstEl.textContent = (isGst && res.exGst) ? ('Ex-GST: ₹' + res.exGst) : '';
            }
        };

        window.adminToggleNewGroupGst = function (isChecked) {
            const wrap = document.getElementById('admin_new_grp_gst_rate_wrap');
            if (wrap) wrap.style.display = isChecked ? 'block' : 'none';
            window.adminRecalcNewGroupAll();
        };

        window.adminRecalcNewGroupAll = function () {
            document.querySelectorAll('[data-admin-new-pack]').forEach(function (inp) {
                const pid = inp.getAttribute('data-admin-new-pack');
                if (pid) window.adminCalcNewGroupPrice(pid);
            });
        };

        window.adminCalcNewGroupPrice = function (packId) {
            const factEl = document.getElementById(`admin_new_grp_fact_${packId}`);
            const dispEl = document.getElementById(`admin_new_grp_disp_${packId}`);
            const exGstEl = document.getElementById(`admin_new_grp_exgst_${packId}`);
            const gstChk = document.getElementById('admin_new_grp_gst');
            const gstRateEl = document.getElementById('admin_new_grp_gst_rate');
            if (!factEl || !dispEl) return;

            const isGst = !!(gstChk && gstChk.checked);
            const gstRate = gstRateEl ? gstRateEl.value : defaultTax;
            const res = computePrices(factEl.value, isGst, gstRate);

            syncInputVal(dispEl, res.display);
            if (exGstEl) {
                exGstEl.textContent = (isGst && res.exGst) ? ('Ex-GST: ₹' + res.exGst) : '';
            }
        };
    })();
</script>
