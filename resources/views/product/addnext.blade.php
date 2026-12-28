@extends('layout')
@section('title', $title)
@section('content')
@php
    $effectiveCommission = isset($commissionRate) ? (float)$commissionRate : 33.33;
    $catName = isset($category) && $category ? $category->name : 'General Category';
    $mainCatName = isset($mainCategory) && $mainCategory ? $mainCategory->name : '';
    $defaultTax = isset($formdata['tax']) ? (float)$formdata['tax'] : 18.00;
    $resolvedCatType = $catalogueType ?? 'paints';
    $resolvedTemplateCfg = $templateConfig ?? \App\Services\CategoryTemplateService::getTemplateConfig($resolvedCatType);
    $resolvedSpecs = is_array($categorySpecifications ?? null) ? $categorySpecifications : [];
    $resolvedSpecItems = \App\Services\CategoryTemplateService::formatSpecItemsForDisplay($resolvedCatType, $resolvedSpecs);
    $incomingCategoryVariants = is_array($step1CategoryVariants ?? null) ? $step1CategoryVariants : [];
    $isStructuredNonPaint = ($resolvedCatType !== 'paints') && !empty($incomingCategoryVariants);

    // Extract unique pack sizes and unique shades from Step 1 attributes
    $selectedPackMap = [];
    $selectedShadeMap = [];

    if (!empty($formdata['attributes']) && is_array($formdata['attributes'])) {
        foreach ($formdata['attributes'] as $attrStr) {
            $parts = explode('-&-', $attrStr);
            $pId = (int)($parts[0] ?? 0);
            $cId = (int)($parts[1] ?? 0);
            if ($pId && !isset($selectedPackMap[$pId])) {
                $selectedPackMap[$pId] = Helper::getboxpackinglabelbyid($pId);
            }
            if ($cId && !isset($selectedShadeMap[$cId])) {
                $cName = Helper::getcolorsnamebyid($cId);
                $sc = \App\Models\ShadeCard::find($cId);
                $selectedShadeMap[$cId] = [
                    'id'      => $cId,
                    'name'    => $cName ?: "Shade #{$cId}",
                    'hexcode' => $sc?->hexcode ?? '#6c757d',
                ];
            }
        }
    }
    if (!empty($selectedPackMap)) {
        $sortedSelectedPacks = Helper::sortBoxPackings(
            \App\Models\BoxPacking::whereIn('id', array_keys($selectedPackMap))->get(['id', 'name', 'pcs'])
        );
        $reorderedPackMap = [];
        foreach ($sortedSelectedPacks as $bpRow) {
            $reorderedPackMap[(int) $bpRow->id] = Helper::formatBoxPackingWithPcs($bpRow->name, $bpRow->pcs);
        }
        foreach ($selectedPackMap as $k => $v) {
            if (!isset($reorderedPackMap[$k])) {
                $reorderedPackMap[$k] = $v;
            }
        }
        $selectedPackMap = $reorderedPackMap;
    }
    if (!empty($selectedShadeMap)) {
        uasort($selectedShadeMap, fn ($a, $b) => strnatcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? '')));
    }
@endphp

<style>
    .shade-dot {
        height: 14px;
        width: 14px;
        border: 1px solid rgba(0,0,0,0.2);
        border-radius: 50%;
        display: inline-block;
        margin-right: 5px;
        vertical-align: middle;
    }
    .group-card {
        border-left: 4px solid #0d6efd;
        transition: all 0.2s ease-in-out;
    }
    .group-card:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
    .tier-badge {
        font-size: 0.75rem;
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }
    .shade-pill {
        display: inline-flex;
        align-items: center;
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 20px;
        padding: 3px 10px;
        margin: 2px 4px 2px 0;
        font-size: 0.8rem;
    }
    .shade-pill .remove-shade {
        cursor: pointer;
        margin-left: 6px;
        color: #dc3545;
        font-weight: bold;
    }
    .display-price-blocked {
        background-color: #e9ecef !important;
        cursor: not-allowed !important;
        color: #495057 !important;
        font-weight: 700 !important;
    }
</style>

<!--start page wrapper -->
<div class="page-wrapper">
    <div class="page-content">

        <!--breadcrumb-->
        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="breadcrumb-title pe-3">Apnifactory</div>
            <div class="ps-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item"><a href="javascript:;"><i class="bx bx-home-alt"></i> Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ url('seller/product') }}">Products</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Step 2: Shade Groups & Pricing (Asian Paints Style)</li>
                    </ol>
                </nav>
            </div>
        </div>
        <!--end breadcrumb-->

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center pb-3 border-bottom mb-4">
                    <div>
                        <h4 class="mb-1 text-dark fw-bold">
                            <i class="fa-solid fa-layer-group text-primary me-2"></i>Configure Shade Groups Pricing
                        </h4>
                        <p class="text-muted mb-0 small">
                            All groups checkmarked on Step 1 are shown below. Enter Factory Price per group & pack size. Display price is locked/blocked from manual editing and calculated automatically.
                        </p>
                    </div>
                    <div class="text-end mt-2 mt-md-0 d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" onclick="addNewShadeGroup()">
                            <i class="fa-solid fa-plus me-1"></i> + Add Another Group
                        </button>
                    </div>
                </div>

                <!-- Info Alert Banner -->
                <div class="alert alert-info border-0 bg-light-info text-dark alert-dismissible fade show mb-4" role="alert">
                    <div class="d-flex align-items-start">
                        <div class="fs-4 text-info me-3 mt-1"><i class="fa-solid fa-circle-info"></i></div>
                        <div class="small">
                            <strong>Pricing & Admin Review Guidelines:</strong>
                            <ul class="mb-0 mt-1 ps-3">
                                <li><strong>Factory Price:</strong> Base manufacturing rate you enter for all shades in this group.</li>
                                <li><strong>GST Included in Factory Price:</strong> If checked, enter <strong>How much GST (%)</strong> (e.g. 5%, 12%, 18%, 28%). The system deducts that GST using the proper GST formula (<code>Factory Price &divide; (1 + GST%/100)</code>) before computing the Customer Display Price.</li>
                                <li><strong>Display Price (Locked / Non-Editable):</strong> Calculated automatically from your Ex-GST Base Factory Price.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <form method="post" action="{{ route('product.store') }}" enctype="multipart/form-data" id="productPricingForm" onsubmit="return handleFormSubmit(event)">
                    @csrf
                    <input type="hidden" name="previousdata" value="{{ json_encode($formdata) }}">
                    <input type="hidden" name="catalogue_type" id="catalogueTypeField" value="{{ $resolvedCatType }}">
                    <input type="hidden" name="category_specifications" id="categorySpecificationsField" value="{{ json_encode($resolvedSpecs) }}">
                    <input type="hidden" id="categoryCommissionRate" value="{{ $effectiveCommission }}">
                    <input type="hidden" name="shade_groups_data" id="shadeGroupsDataInput" value="">

                    <!-- Flat attributes container (populated by JS on submit for backward compatibility) -->
                    <div id="hiddenFlatAttributesContainer"></div>

                    <!-- Image Upload Box -->
                    <div class="card border mb-4" id="productGalleryDropZone">
                        <div class="card-header bg-light py-2 fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span><i class="fa-solid fa-images text-secondary me-2"></i>Product Gallery Images</span>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-info text-dark"><i class="fa-regular fa-clipboard me-1"></i>Supports Ctrl+V Paste &amp; Drag-Drop</span>
                                <span class="badge bg-secondary">Upload product &amp; packing photos</span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="upload__box">
                                <div class="upload__btn-box d-flex flex-wrap align-items-center gap-2">
                                    <label class="upload__btn mb-0">
                                        <p class="mb-0"><i class="fa-solid fa-cloud-arrow-up me-1"></i> Click to Upload Images</p>
                                        <input type="file" multiple="" data-max_length="20" class="upload__inputfile" id="galleryImagesInput" name="images[]" accept="image/*" required="">
                                    </label>
                                    <button type="button" class="btn btn-outline-primary fw-semibold" id="pasteGalleryBtn" onclick="pasteImageFromClipboard('gallery')" style="padding: 9px 16px; border-radius: 6px;">
                                        <i class="fa-regular fa-paste me-1"></i> Paste Image (Ctrl+V)
                                    </button>
                                </div>
                                <div id="galleryPasteDropHint" tabindex="0" class="mt-2 p-2 rounded border border-2 text-center small text-muted bg-light" style="border-style: dashed !important; cursor: pointer;" title="Click here and press Ctrl+V, or drag & drop images">
                                    <i class="fa-regular fa-clone me-1 text-primary"></i>
                                    Copy any image or screenshot from PDF / Snipping Tool and press <strong>Ctrl+V</strong> (or drag &amp; drop images here).
                                    <span id="galleryPasteStatus" class="ms-2 fw-semibold"></span>
                                </div>
                                <div class="upload__img-wrap mt-2"></div>
                            </div>
                            <hr class="my-3 text-muted">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold text-muted">
                                        <i class="fa-solid fa-mobile-screen me-1 text-primary"></i> Home Screen Display Image (Optional)
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <input type="file" name="home_image" id="home_image" class="form-control form-control-sm" accept="image/*">
                                        <button type="button" class="btn btn-outline-primary" id="pasteHomeImageBtn" onclick="pasteImageFromClipboard('home')" title="Paste copied image from clipboard">
                                            <i class="fa-regular fa-paste me-1"></i> Paste
                                        </button>
                                    </div>
                                    <div id="homeImagePreviewWrap" class="mt-2 d-none align-items-center gap-2">
                                        <img id="homeImagePreviewImg" src="" width="48" height="48" class="rounded border" style="object-fit: cover;">
                                        <span id="homeImagePreviewName" class="small text-success fw-semibold"></span>
                                        <button type="button" class="btn btn-link btn-sm text-danger p-0 ms-1" onclick="clearHomeImageSelection()">Remove</button>
                                    </div>
                                    <small class="text-muted d-block mt-1">If not selected, the first uploaded product image will be used on the App home screen.</small>
                                </div>
                                <div class="col-md-6 d-flex align-items-center">
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" name="show_on_home" value="1" id="show_on_home" checked>
                                        <label class="form-check-label fw-semibold text-dark small" for="show_on_home">
                                            Feature & display this product on Customer Mobile App Home Screen
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($isStructuredNonPaint)
                        <!-- Non-Paint Category Specifications Summary + Variant Pricing Table -->
                        <div id="nonPaintVariantSection" class="mb-4">
                            @if(!empty($resolvedSpecItems))
                                <div class="card border border-primary border-opacity-25 bg-light mb-3">
                                    <div class="card-body py-2 px-3">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <span class="badge bg-primary">{{ $resolvedTemplateCfg['label'] ?? 'Category Specs' }}</span>
                                            @foreach($resolvedSpecItems as $sItem)
                                                <span class="badge bg-white text-dark border small">
                                                    <strong>{{ $sItem['label'] }}:</strong> {{ $sItem['value'] }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div class="card border shadow-sm">
                                <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <h6 class="mb-0 fw-bold text-dark">
                                            <i class="fa-solid fa-table-list text-primary me-1"></i> {{ $resolvedTemplateCfg['ui_labels']['variant_section_title'] ?? 'Sizes & Pricing' }}
                                        </h6>
                                        <small class="text-muted">Enter Factory Price per size/Std. Pkg.; Customer Display Price calculates automatically.</small>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        @if(!empty($resolvedTemplateCfg['supports_sqft_pricing']))
                                            <div class="input-group input-group-sm" style="width: 245px;">
                                                <span class="input-group-text bg-light fw-semibold">₹/Sq.Ft</span>
                                                <input type="number" step="0.01" min="0" id="tirpalRatePerSqftInput" class="form-control text-center fw-bold" placeholder="e.g. 2.50">
                                                <button type="button" class="btn btn-primary fw-semibold" onclick="applyTirpalRatePerSqft()">Apply All</button>
                                            </div>
                                        @endif
                                        <input type="checkbox" class="btn-check" id="nonPaintGstToggle" autocomplete="off" onchange="toggleNonPaintGst(this.checked)">
                                        <label class="btn btn-sm btn-outline-warning text-dark fw-semibold" for="nonPaintGstToggle">
                                            <i class="fa-solid fa-percent me-1"></i> GST Included in Price
                                        </label>
                                        <div id="nonPaintGstRateWrap" style="display: none; align-items: center; gap: 4px;">
                                            <div class="input-group input-group-sm" style="width: 85px;">
                                                <input type="number" step="0.01" min="0" max="100" id="nonPaintGstRate" class="form-control text-center fw-bold" value="{{ $defaultTax }}" oninput="recalcNonPaintAllRows()">
                                                <span class="input-group-text p-1">%</span>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="copyFirstNonPaintPrice()">
                                            <i class="fa-solid fa-copy me-1"></i> Copy 1st Price
                                        </button>
                                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="addNonPaintPricingRow()">
                                            <i class="fa-solid fa-plus me-1"></i> Add Row
                                        </button>
                                    </div>
                                </div>
                                @if(!empty($resolvedTemplateCfg['supports_sqft_pricing']))
                                    <div id="tirpalQuickRateBar" class="px-3 py-2 bg-light border-bottom d-flex flex-wrap align-items-center gap-2"></div>
                                @endif
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm align-middle mb-0 text-center">
                                            <thead class="table-dark small">
                                                <tr>
                                                    <th>#</th>
                                                    <th>{{ $resolvedTemplateCfg['ui_labels']['size_label'] ?? 'Size (Inch)' }}</th>
                                                    <th>{{ $resolvedTemplateCfg['ui_labels']['size_mm_label'] ?? 'Size (mm)' }}</th>
                                                    <th>{{ $resolvedTemplateCfg['ui_labels']['spec_label'] ?? 'Series / Spec' }}</th>
                                                    <th>{{ $resolvedTemplateCfg['ui_labels']['color_finish_label'] ?? 'Finish' }}</th>
                                                    <th>{{ $resolvedTemplateCfg['ui_labels']['pcs_label'] ?? 'Std. Pkg.' }}</th>
                                                    <th style="min-width: 125px;">Factory Price (₹)</th>
                                                    <th style="min-width: 125px;">Display Price (₹ Locked)</th>
                                                    <th style="min-width: 105px;">MRP (₹)</th>
                                                    <th>Del</th>
                                                </tr>
                                            </thead>
                                            <tbody id="nonPaintPricingTbody"></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Container for Shade Groups -->
                    <div id="shadeGroupsContainer" class="space-y-4" style="{{ $isStructuredNonPaint ? 'display:none;' : '' }}">
                        <!-- Rendered dynamically by JavaScript -->
                    </div>

                    <!-- Bottom Bar / Submit Actions -->
                    <div class="card border mt-4">
                        <div class="card-footer bg-white p-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span id="gstGlobalNoticePill" class="badge bg-light-secondary text-secondary px-3 py-2 border">
                                        <i class="fa-solid fa-shield-halved me-1"></i> No GST-inclusive groups selected. Direct publishing enabled.
                                    </span>
                                    <span id="skuEstimateSummaryPill" class="badge bg-light-primary text-primary px-3 py-2 border border-primary">
                                        <i class="fa-solid fa-clock me-1"></i> Calculating SKUs &amp; upload estimate...
                                    </span>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="{{ url('seller/product/add') }}" class="btn btn-outline-secondary">
                                        <i class="fa-solid fa-arrow-left me-1"></i> Back
                                    </a>
                                    <button type="submit" id="saveProductSubmitBtn" class="btn btn-primary px-4 fw-bold shadow-sm">
                                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Product & Pricing
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
<!--end page wrapper -->

<!-- Upload & Multi-Shade SKU Save Progress Modal -->
<div class="modal fade" id="uploadProgressModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white py-3">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="fa-solid fa-cloud-arrow-up me-2"></i> Saving Product &amp; Multi-Shade Pricing
                </h6>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span id="uploadProgressStage" class="fw-semibold text-dark small">Preparing upload...</span>
                    <span id="uploadProgressPercent" class="badge bg-primary fs-6">0%</span>
                </div>

                <div class="progress mb-3" style="height: 16px; border-radius: 10px;">
                    <div id="uploadProgressBar"
                         class="progress-bar progress-bar-striped progress-bar-animated bg-success"
                         role="progressbar"
                         style="width: 0%;"
                         aria-valuenow="0"
                         aria-valuemin="0"
                         aria-valuemax="100"></div>
                </div>

                <div class="row g-2 text-center bg-light rounded p-2 border small">
                    <div class="col-6 border-end">
                        <div class="text-muted">Shades &amp; Pack SKUs</div>
                        <div id="uploadProgressSkus" class="fw-bold text-dark">0 / 0 saved</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Expected Time Left</div>
                        <div id="uploadProgressEta" class="fw-bold text-primary">Estimating...</div>
                    </div>
                </div>

                <div id="uploadProgressError" class="alert alert-danger mt-3 mb-0 small d-none"></div>
            </div>
            <div class="modal-footer bg-light py-2 d-none" id="uploadProgressErrorFooter">
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeUploadProgressModal()">Close &amp; Retry</button>
            </div>
        </div>
    </div>
</div>

<!-- Quick Create Size Modal (Step 2) -->
<div class="modal fade" id="step2CreateSizeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-light py-2">
                <h6 class="modal-title fw-bold mb-0"><i class="fa-solid fa-box-open me-1 text-primary"></i> Create New Size</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="step2NewSizeGroupId" value="">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Size / Pack Name <span class="text-danger">*</span></label>
                    <input type="text" id="step2NewSizeName" class="form-control form-control-sm" placeholder="e.g. 4 Ltr (4 pcs)">
                </div>
                <div>
                    <label class="form-label small fw-semibold">Pcs / Box</label>
                    <input type="number" min="1" id="step2NewSizePcs" class="form-control form-control-sm" value="1">
                </div>
                <div id="step2NewSizeError" class="text-danger small mt-2 d-none"></div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm" id="step2NewSizeSaveBtn" onclick="saveNewSizeStep2()">Save &amp; Add Size</button>
            </div>
        </div>
    </div>
</div>

@php
    $allAvailablePacksData = ($allBoxPackings ?? collect())->map(function ($p) {
        return [
            'id' => (int) $p->id,
            'name' => (string) $p->name,
            'pcs' => (int) ($p->pcs ?? 0),
            'label' => \App\Helper\Helper::formatBoxPackingWithPcs($p->name, $p->pcs),
        ];
    })->values();
@endphp
<script>
// State Management for Shade Groups
const allShades = @json(array_values($selectedShadeMap));
const allPacks = @json($selectedPackMap); // { pack_id: "Pack Name (X pcs/ box)" }
const allAvailablePacks = @json($allAvailablePacksData);
const orderedPackIndex = new Map(allAvailablePacks.map((p, idx) => [String(p.id), idx]));
function sortPackIdsSmallToHighJs(ids) {
    return (ids || []).slice().sort((a, b) => {
        const ia = orderedPackIndex.get(String(a));
        const ib = orderedPackIndex.get(String(b));
        return (ia !== undefined ? ia : 999999) - (ib !== undefined ? ib : 999999);
    });
}
allAvailablePacks.forEach(p => {
    if (!allPacks[String(p.id)]) {
        allPacks[String(p.id)] = p.label || p.name;
    }
});
const packIds = sortPackIdsSmallToHighJs(Object.keys(allPacks));
const commissionRate = parseFloat("{{ $effectiveCommission }}") || 33.33;
const defaultTaxRate = parseFloat("{{ $defaultTax }}") || 18.00;

// Groups incoming from Step 1 checkmarked groups
const step1Incoming = @json($step1Groups ?? []);

let groups = [];

if (step1Incoming && step1Incoming.length > 0) {
    groups = step1Incoming.map((g, idx) => {
        const packsMap = {};
        const gPackIds = sortPackIdsSmallToHighJs(
            (g.pack_ids && g.pack_ids.length > 0) ? g.pack_ids.map(String) : packIds
        );
        gPackIds.forEach(pid => {
            packsMap[pid] = { seller_price: '', price: '', mrp: '' };
        });

        return {
            id: g.id || ('group_' + (idx + 1)),
            name: g.name || ('Group ' + (idx + 1)),
            shades: (g.shades || []).map(Number),
            pack_ids: gPackIds.map(Number),
            is_gst_included: false,
            gst_rate: defaultTaxRate,
            packs: packsMap
        };
    });
} else {
    // Default fallback: 1 group with all selected shades & packs
    const defaultPacks = {};
    packIds.forEach(pid => {
        defaultPacks[pid] = { seller_price: '', price: '', mrp: '' };
    });

    groups = [
        {
            id: 'group_1',
            name: 'Group 1',
            shades: allShades.map(s => s.id),
            pack_ids: packIds.map(Number),
            is_gst_included: false,
            gst_rate: defaultTaxRate,
            packs: defaultPacks
        }
    ];
}

// Helper: Get shades assigned to any group EXCEPT the given groupId
function getAssignedShadeIds(excludeGroupId = null) {
    const assigned = new Set();
    groups.forEach(g => {
        if (!excludeGroupId || g.id !== excludeGroupId) {
            (g.shades || []).forEach(sid => assigned.add(parseInt(sid)));
        }
    });
    return assigned;
}

// Helper: Extract Ex-GST Base Price using proper GST formula: entered / (1 + gst%/100)
function calcExGstBase(factoryPrice, isGstIncluded = false, gstRate = 0) {
    const val = parseFloat(factoryPrice);
    if (isNaN(val) || val <= 0) return '';
    const g = parseFloat(gstRate) || 0;
    if (isGstIncluded && g > 0) {
        return (val / (1 + (g / 100))).toFixed(2);
    }
    return val.toFixed(2);
}

// Helper: Calculate Display Price (deducting GST properly first if included, then adding commission)
function calcDisplayPrice(factoryPrice, isGstIncluded = false, gstRate = 0) {
    const val = parseFloat(factoryPrice);
    if (isNaN(val) || val <= 0) return '';
    const g = parseFloat(gstRate) || 0;
    const base = (isGstIncluded && g > 0) ? (val / (1 + (g / 100))) : val;
    return (base * (1 + (commissionRate / 100))).toFixed(2);
}

// Recalculate all packs in a group when GST toggle or GST % changes
function recalculateGroupPackPrices(grp) {
    if (!grp) return;
    const gPackIds = (grp.pack_ids && grp.pack_ids.length > 0) ? grp.pack_ids.map(String) : [];
    gPackIds.forEach(pid => {
        if (!grp.packs[pid]) {
            grp.packs[pid] = { seller_price: '', price: '', mrp: '' };
        }
        const sp = grp.packs[pid].seller_price;
        const dp = calcDisplayPrice(sp, grp.is_gst_included, grp.gst_rate);
        grp.packs[pid].price = dp;

        const dispInput = document.getElementById(`disp_${grp.id}_${pid}`);
        if (dispInput) {
            dispInput.value = dp;
        }
        const exGstEl = document.getElementById(`exgst_${grp.id}_${pid}`);
        if (exGstEl) {
            const base = calcExGstBase(sp, grp.is_gst_included, grp.gst_rate);
            exGstEl.textContent = (grp.is_gst_included && base) ? `Ex-GST Base: ₹${base}` : '';
        }
    });
}

// Render All Groups
function renderGroups() {
    const container = document.getElementById('shadeGroupsContainer');
    if (!container) return;

    let html = '';
    let hasAnyGst = false;

    groups.forEach((group, gIdx) => {
        if (group.is_gst_included) hasAnyGst = true;

        const groupShades = allShades.filter(s => group.shades.includes(s.id));
        const otherAssigned = getAssignedShadeIds(group.id);
        const availableToAdd = allShades.filter(s => !otherAssigned.has(s.id) && !group.shades.includes(s.id));
        const groupPackIds = (group.pack_ids && group.pack_ids.length > 0) ? group.pack_ids.map(String) : packIds;
        const availablePacksToAdd = allAvailablePacks.filter(p => !groupPackIds.includes(String(p.id)));

        html += `
        <div class="card border group-card mb-4 shadow-sm" id="card_${group.id}">
            <div class="card-header bg-white py-3 border-bottom">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary px-2 py-1 fs-6">
                            <i class="fa-solid fa-layer-group me-1"></i> #${gIdx + 1}
                        </span>
                        <div class="input-group input-group-sm" style="max-width: 280px;">
                            <span class="input-group-text fw-bold bg-light">Group Name:</span>
                            <input type="text" class="form-control fw-bold text-dark" value="${escapeHtml(group.name)}" 
                                onchange="updateGroupName('${group.id}', this.value)" placeholder="e.g. Gr-1, Whites, Standard..." required>
                        </div>
                    </div>
                    
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <!-- Add Size Dropdown -->
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fa-solid fa-ruler-combined me-1"></i> Add Size
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow" style="max-height: 260px; overflow-y: auto;">
                                <li><a class="dropdown-item small fw-bold text-primary" href="javascript:;" onclick="openStep2CreateSizeModal('${group.id}')"><i class="fa-solid fa-plus me-1"></i> Create New Size...</a></li>
                                ${availablePacksToAdd.length > 0 ? '<li><hr class="dropdown-divider"></li>' : ''}
                                ${availablePacksToAdd.map(p => `
                                    <li><a class="dropdown-item small py-1" href="javascript:;" onclick="addPackSizeToGroupStep2('${group.id}', ${p.id})">${escapeHtml(p.label || p.name)}</a></li>
                                `).join('')}
                            </ul>
                        </div>

                        <!-- GST Included Checkbox & Rate Input -->
                        <div class="d-flex align-items-center gap-2 bg-light px-3 py-1.5 rounded border">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="gst_${group.id}" 
                                    ${group.is_gst_included ? 'checked' : ''} onchange="toggleGroupGst('${group.id}', this.checked)">
                                <label class="form-check-label small fw-bold text-dark" for="gst_${group.id}">
                                    GST Included?
                                </label>
                            </div>
                            
                            <div id="gstRateBox_${group.id}" class="d-flex align-items-center gap-1 ms-2" style="${group.is_gst_included ? '' : 'display: none !important;'}">
                                <label class="small text-muted mb-0">GST %:</label>
                                <div class="input-group input-group-sm" style="width: 90px;">
                                    <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm text-center fw-bold" 
                                        value="${group.gst_rate || defaultTaxRate}" oninput="updateGroupGstRate('${group.id}', this.value)">
                                    <span class="input-group-text p-1">%</span>
                                </div>
                            </div>
                        </div>

                        ${groups.length > 1 ? `
                            <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeGroup('${group.id}')" title="Delete Group">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        ` : ''}
                    </div>
                </div>

                <!-- GST Notice Banner if checked -->
                ${group.is_gst_included ? `
                    <div class="alert alert-warning py-1.5 px-3 mt-2 mb-0 small border-warning d-flex align-items-center gap-2">
                        <i class="fa-solid fa-calculator text-warning"></i>
                        <span><strong>GST (${group.gst_rate}%) Included in Factory Price:</strong> Deducting GST via <code>Price &divide; ${(1 + (parseFloat(group.gst_rate || defaultTaxRate) / 100)).toFixed(2)}</code> to calculate Ex-GST Base &amp; Customer Display Price.</span>
                    </div>
                ` : ''}

                <!-- Assigned Shades Chips Container -->
                <div class="mt-3 pt-2 border-top">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div class="small fw-bold text-secondary">
                            <i class="fa-solid fa-palette me-1 text-primary"></i> Assigned Shades (${groupShades.length}):
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            ${availableToAdd.length > 0 ? `
                                <div class="dropdown">
                                    <button class="btn btn-outline-primary btn-sm dropdown-toggle py-0 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.78rem;">
                                        <i class="fa-solid fa-plus me-1"></i> Add Shade (${availableToAdd.length} Available)
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow p-0" style="max-height: 270px; overflow-y: auto; min-width: 220px;">
                                        <li class="sticky-top bg-white p-2 border-bottom">
                                            <input type="text" class="form-control form-control-sm" placeholder="Search available shade..." onclick="event.stopPropagation()" oninput="filterStep2DropdownShades(this)">
                                        </li>
                                        <li><h6 class="dropdown-header py-1">Select shade to assign</h6></li>
                                        ${availableToAdd.map(s => `
                                            <li data-shade-name="${escapeHtml(s.name).toLowerCase()}">
                                                <a class="dropdown-item d-flex align-items-center small py-1" href="javascript:;" onclick="addShadeToGroup('${group.id}', ${s.id})">
                                                    <span class="shade-dot" style="background-color: ${s.hexcode};"></span>
                                                    ${s.name}
                                                </a>
                                            </li>
                                        `).join('')}
                                    </ul>
                                </div>
                            ` : `
                                <span class="badge bg-light text-muted border" style="font-size: 0.72rem;">All shades assigned</span>
                            `}
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center">
                        ${groupShades.length > 0 ? groupShades.map(s => `
                            <span class="shade-pill">
                                <span class="shade-dot" style="background-color: ${s.hexcode};"></span>
                                ${s.name}
                                <span class="remove-shade" onclick="removeShadeFromGroup('${group.id}', ${s.id})" title="Remove shade from group">&times;</span>
                            </span>
                        `).join('') : `
                            <span class="text-danger small fst-italic py-1">No shades assigned to this group yet. Use '+ Add Shade' above.</span>
                        `}
                    </div>
                </div>
            </div>

            <!-- Rate Matrix Table (Asian Paints Rate Card Style) -->
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0 text-center" style="width: 100%;">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 230px; text-align: left;" class="ps-3">Pricing Tier</th>
                                ${groupPackIds.map(pid => `
                                    <th style="min-width: 150px;">
                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                            <select class="form-select form-select-sm bg-dark text-white border-secondary py-0 px-1 fw-bold"
                                                    style="font-size: 0.78rem; max-width: 135px;"
                                                    title="Edit / change pack size"
                                                    onchange="editPackSizeInGroupStep2('${group.id}', '${pid}', this.value)">
                                                ${allAvailablePacks.map(ap => `
                                                    <option value="${ap.id}" ${String(ap.id) === String(pid) ? 'selected' : ''}>${escapeHtml(ap.label || ap.name)}</option>
                                                `).join('')}
                                            </select>
                                            ${groupPackIds.length > 1 ? `
                                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" style="line-height: 1.1;" onclick="removePackSizeFromGroupStep2('${group.id}', '${pid}')" title="Remove size column">&times;</button>
                                            ` : ''}
                                        </div>
                                    </th>
                                `).join('')}
                            </tr>
                        </thead>
                        <tbody>
                            <!-- ROW 1: Factory Price (₹) -->
                            <tr class="table-light">
                                <td class="text-start ps-3 fw-bold text-dark">
                                    <span class="badge bg-secondary me-1 tier-badge">1. Factory Price</span>
                                    <div class="small text-muted fw-normal">${group.is_gst_included ? `Enter GST-incl. price (${group.gst_rate}% GST)` : 'Base manufacturing rate'}</div>
                                </td>
                                ${groupPackIds.map(pid => {
                                    const pVal = group.packs[pid] ? group.packs[pid].seller_price : '';
                                    const exGstVal = group.is_gst_included ? calcExGstBase(pVal, group.is_gst_included, group.gst_rate) : '';
                                    return `
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text">₹</span>
                                                <input type="number" step="0.01" min="0" class="form-control form-control-sm text-end fw-semibold factory-input" 
                                                    value="${pVal !== undefined ? pVal : ''}" 
                                                    placeholder="0.00" 
                                                    oninput="handleFactoryPriceChange('${group.id}', '${pid}', this.value)" required>
                                            </div>
                                            <div class="small text-success fw-semibold mt-1" id="exgst_${group.id}_${pid}" style="font-size: 11px;">${exGstVal ? 'Ex-GST Base: ₹' + exGstVal : ''}</div>
                                        </td>
                                    `;
                                }).join('')}
                            </tr>

                            <!-- ROW 2: Display Price (Auto-calculated, BLOCKED & NOT EDITABLE) -->
                            <tr style="background-color: #f8f9fa;">
                                <td class="text-start ps-3 fw-bold text-primary">
                                    <span class="badge bg-primary me-1 tier-badge">2. Display Price</span>
                                    <span class="badge bg-light text-secondary border ms-1" style="font-size:0.68rem;"><i class="fa-solid fa-lock me-1"></i>Locked</span>
                                    <div class="small text-muted fw-normal">${group.is_gst_included ? 'Auto from Ex-GST Base (Locked)' : 'Auto-Calculated (Locked)'}</div>
                                </td>
                                ${groupPackIds.map(pid => {
                                    const dVal = calcDisplayPrice(group.packs[pid] ? group.packs[pid].seller_price : '', group.is_gst_included, group.gst_rate);
                                    if (group.packs[pid]) group.packs[pid].price = dVal;
                                    return `
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text bg-light text-muted fw-bold">₹</span>
                                                <input type="number" step="0.01" class="form-control form-control-sm text-end fw-bold text-dark display-price-blocked" 
                                                    id="disp_${group.id}_${pid}"
                                                    value="${dVal !== undefined ? dVal : ''}" 
                                                    placeholder="Auto" 
                                                    readonly 
                                                    tabindex="-1"
                                                    required>
                                            </div>
                                        </td>
                                    `;
                                }).join('')}
                            </tr>

                            <!-- ROW 3: MRP Price (₹) Optional -->
                            <tr>
                                <td class="text-start ps-3 text-muted">
                                    <span class="badge bg-light text-dark border me-1 tier-badge">3. MRP Price</span>
                                    <div class="small text-muted fw-normal">Maximum Retail Price (Optional)</div>
                                </td>
                                ${groupPackIds.map(pid => {
                                    const mVal = group.packs[pid] ? group.packs[pid].mrp : '';
                                    return `
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text">₹</span>
                                                <input type="number" step="0.01" min="0" class="form-control form-control-sm text-end text-muted" 
                                                    value="${mVal !== undefined && mVal !== null ? mVal : ''}" 
                                                    placeholder="MRP" 
                                                    oninput="handleMrpChange('${group.id}', '${pid}', this.value)">
                                            </div>
                                        </td>
                                    `;
                                }).join('')}
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        `;
    });

    container.innerHTML = html;

    // Update global GST notice pill
    const globalNoticePill = document.getElementById('gstGlobalNoticePill');
    if (globalNoticePill) {
        if (hasAnyGst) {
            globalNoticePill.className = 'badge bg-light-warning text-dark px-3 py-2 border border-warning';
            globalNoticePill.innerHTML = '<i class="fa-solid fa-triangle-exclamation text-warning me-1"></i> <strong>GST Included marked in groups:</strong> GST deducted automatically & sent to Admin Review Bucket.';
        } else {
            globalNoticePill.className = 'badge bg-light-secondary text-secondary px-3 py-2 border';
            globalNoticePill.innerHTML = '<i class="fa-solid fa-shield-halved me-1"></i> No GST-inclusive groups selected. Direct publishing enabled.';
        }
    }

    updateSubmitEstimateSummary();
}

const isStructuredNonPaint = @json($isStructuredNonPaint);
let nonPaintVariants = @json($incomingCategoryVariants).map(v => ({
    inch: v.inch || '',
    mm: v.mm || '',
    spec: v.spec || '',
    finish: v.finish || '',
    pcs: parseInt(v.pcs || 1, 10) || 1,
    code: v.code || '',
    seller_price: '',
    price: '',
    mrp: ''
}));
let nonPaintGstIncluded = false;
let nonPaintGstRate = defaultTaxRate;

const isTirpalMode = '{{ $resolvedCatType }}' === 'tirpal_tarpaulin';
const tirpalRatePresets = @json($resolvedTemplateCfg['rate_sqft_presets'] ?? []);
const tirpalGsmRateInputs = {};
let tirpalCurrentGsmGroups = [];

function normalizeGsmKey(val) {
    return String(val || '').trim().replace(/\s+/g, ' ').toUpperCase();
}

function parseGsmNumeric(val) {
    const m = String(val || '').match(/(\d+(?:\.\d+)?)/);
    return m ? parseFloat(m[1]) : Number.MAX_SAFE_INTEGER;
}

function getPresetRateForGsm(gsmStr) {
    const num = parseGsmNumeric(gsmStr);
    if (!Number.isFinite(num) || num === Number.MAX_SAFE_INTEGER) return null;
    for (const p of tirpalRatePresets) {
        if (parseGsmNumeric(p.gsm) === num && parseFloat(p.rate) > 0) {
            return parseFloat(p.rate);
        }
    }
    return null;
}

function extractTirpalAreaSqFt(row) {
    const mmStr = String((row && row.mm) || '');
    const areaMatch = mmStr.match(/([0-9]+(?:\.[0-9]+)?)\s*(?:sq\.?\s*ft|sqft)?/i);
    if (areaMatch) {
        const parsed = parseFloat(areaMatch[1]);
        if (parsed > 0) return parsed;
    }
    const dimMatch = String((row && row.inch) || '').match(/(\d+(?:\.\d+)?)\s*[x×*]\s*(\d+(?:\.\d+)?)/i);
    if (dimMatch) {
        return Math.round(parseFloat(dimMatch[1]) * parseFloat(dimMatch[2]) * 100) / 100;
    }
    return 0;
}

function renderTirpalQuickRateBar() {
    const bar = document.getElementById('tirpalQuickRateBar');
    if (!bar || !isTirpalMode) return;

    const gsmMap = new Map();
    nonPaintVariants.forEach(row => {
        const rawLabel = String((row && row.spec) || '').trim();
        if (!rawLabel) return;
        const key = normalizeGsmKey(rawLabel);
        if (!gsmMap.has(key)) {
            gsmMap.set(key, { key, label: rawLabel, count: 0, detectedRate: null });
        }
        const entry = gsmMap.get(key);
        entry.count += 1;
        if (entry.detectedRate === null) {
            const area = extractTirpalAreaSqFt(row);
            const sp = parseFloat(row.seller_price);
            if (area > 0 && sp > 0) {
                entry.detectedRate = Math.round((sp / area) * 100) / 100;
            }
        }
    });

    const groups = Array.from(gsmMap.values()).sort((a, b) => {
        const na = parseGsmNumeric(a.label);
        const nb = parseGsmNumeric(b.label);
        if (na !== nb) return na - nb;
        return a.label.localeCompare(b.label);
    });
    tirpalCurrentGsmGroups = groups;

    if (!groups.length) {
        bar.innerHTML = '<span class="small fw-semibold text-dark"><i class="fa-solid fa-calculator text-primary me-1"></i> Quick Rate Per Sq. Ft.:</span> <span class="small text-muted">Enter GSM / Grade in the rows below to show GSM-wise ₹/Sq.Ft quick controls.</span>';
        return;
    }

    const headerHtml = '<span class="small fw-semibold text-dark"><i class="fa-solid fa-calculator text-primary me-1"></i> Quick Rate Per Sq. Ft. (Row GSMs):</span>';
    const itemsHtml = groups.map((g, gIdx) => {
        const preset = getPresetRateForGsm(g.label);
        const savedRate = tirpalGsmRateInputs[g.key] !== undefined
            ? tirpalGsmRateInputs[g.key]
            : (g.detectedRate !== null ? g.detectedRate.toFixed(2) : (preset !== null ? preset.toFixed(2) : ''));
        return `
            <div class="input-group input-group-sm" style="width: auto;">
                <span class="input-group-text bg-white fw-bold text-primary border-primary">${escapeHtml(g.label)} <span class="badge bg-light text-dark ms-1 border">${g.count}</span></span>
                <span class="input-group-text bg-light px-2">₹</span>
                <input type="number" step="0.01" min="0"
                    id="tirpal_gsm_rate_${gIdx}"
                    class="form-control text-center fw-bold"
                    style="width: 78px;"
                    value="${escapeHtml(savedRate)}"
                    placeholder="${preset !== null ? preset.toFixed(2) : 'Rate'}"
                    oninput="if(tirpalCurrentGsmGroups[${gIdx}]){ tirpalGsmRateInputs[tirpalCurrentGsmGroups[${gIdx}].key] = this.value; }"
                    onkeydown="if(event.key==='Enter'){event.preventDefault(); applyTirpalRateForGsmIndex(${gIdx}, this.value);}">
                <button type="button" class="btn btn-outline-primary fw-semibold" onclick="applyTirpalRateForGsmIndex(${gIdx}, document.getElementById('tirpal_gsm_rate_${gIdx}').value)">Apply</button>
            </div>
        `;
    }).join('');

    bar.innerHTML = headerHtml + itemsHtml;
}

function applyTirpalRateForGsmIndex(gIdx, rateVal) {
    const group = tirpalCurrentGsmGroups[gIdx];
    if (!group) return;
    applyTirpalRateForGsm(group.label, rateVal);
}

function applyTirpalRateForGsm(gsmLabel, rateVal) {
    const rate = parseFloat(rateVal);
    if (!rate || rate <= 0) {
        alert('Please enter a valid ₹/Sq.Ft rate for ' + gsmLabel + '.');
        return;
    }
    const targetKey = normalizeGsmKey(gsmLabel);
    tirpalGsmRateInputs[targetKey] = rate.toFixed(2);
    nonPaintVariants.forEach(row => {
        if (normalizeGsmKey(row.spec) !== targetKey) return;
        const sqft = extractTirpalAreaSqFt(row);
        if (sqft > 0) {
            row.seller_price = Math.round(sqft * rate).toString();
            if (!row.mm) row.mm = sqft + ' sq.ft';
        }
    });
    renderNonPaintVariantsTable();
}

function applyTirpalRatePerSqft(rateOverride = null, gsmOverride = '') {
    const inp = document.getElementById('tirpalRatePerSqftInput');
    let rate = rateOverride !== null ? parseFloat(rateOverride) : parseFloat(inp ? inp.value : '');
    if (!rate || rate <= 0) {
        alert('Please enter a valid Rate Per Sq. Ft. (e.g. 2.50, 3.00, 4.00, 5.00).');
        return;
    }
    if (inp && rateOverride !== null) inp.value = rate.toFixed(2);

    nonPaintVariants.forEach(row => {
        const sqft = extractTirpalAreaSqFt(row);
        if (sqft > 0) {
            row.seller_price = Math.round(sqft * rate).toString();
            if (!row.mm) row.mm = sqft + ' sq.ft';
        }
        if (gsmOverride) {
            row.spec = gsmOverride;
        }
    });
    renderNonPaintVariantsTable();
}

function renderNonPaintVariantsTable() {
    const tbody = document.getElementById('nonPaintPricingTbody');
    if (!tbody || !isStructuredNonPaint) return;

    tbody.innerHTML = nonPaintVariants.map((row, idx) => {
        const dp = calcDisplayPrice(row.seller_price, nonPaintGstIncluded, nonPaintGstRate);
        row.price = dp;
        const exGst = nonPaintGstIncluded ? calcExGstBase(row.seller_price, nonPaintGstIncluded, nonPaintGstRate) : '';
        const areaSqft = isTirpalMode ? extractTirpalAreaSqFt(row) : 0;
        const ratePerSqft = (areaSqft > 0 && parseFloat(row.seller_price) > 0)
            ? (parseFloat(row.seller_price) / areaSqft).toFixed(2)
            : '';
        return `
            <tr>
                <td class="text-muted small">${idx + 1}</td>
                <td><input type="text" class="form-control form-control-sm" value="${escapeHtml(row.inch)}" oninput="nonPaintVariants[${idx}].inch=this.value"></td>
                <td><input type="text" class="form-control form-control-sm" value="${escapeHtml(row.mm)}" oninput="nonPaintVariants[${idx}].mm=this.value"></td>
                <td><input type="text" class="form-control form-control-sm" value="${escapeHtml(row.spec)}" oninput="nonPaintVariants[${idx}].spec=this.value; if(typeof renderTirpalQuickRateBar==='function') renderTirpalQuickRateBar();"></td>
                <td><input type="text" class="form-control form-control-sm" value="${escapeHtml(row.finish)}" oninput="nonPaintVariants[${idx}].finish=this.value"></td>
                <td><input type="number" min="1" class="form-control form-control-sm text-center" value="${row.pcs}" oninput="nonPaintVariants[${idx}].pcs=parseInt(this.value,10)||1"></td>
                <td>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">₹</span>
                        <input type="number" step="0.01" min="0" class="form-control form-control-sm text-end fw-semibold" value="${row.seller_price}" placeholder="0.00" oninput="handleNonPaintPriceChange(${idx}, this.value)" required>
                    </div>
                    <div class="small text-success" id="np_exgst_${idx}" style="font-size:10px;">${exGst ? 'Ex-GST: ₹' + exGst : (ratePerSqft ? '₹' + ratePerSqft + '/sq.ft' : '')}</div>
                </td>
                <td>
                    <input type="number" step="0.01" class="form-control form-control-sm text-end display-price-blocked" id="np_disp_${idx}" value="${dp}" placeholder="Auto" readonly tabindex="-1">
                </td>
                <td><input type="number" step="0.01" min="0" class="form-control form-control-sm text-end" value="${row.mrp}" placeholder="Optional" oninput="nonPaintVariants[${idx}].mrp=this.value"></td>
                <td><button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeNonPaintPricingRow(${idx})">&times;</button></td>
            </tr>
        `;
    }).join('');
    renderTirpalQuickRateBar();
    updateSubmitEstimateSummary();
}

function handleNonPaintPriceChange(idx, val) {
    if (!nonPaintVariants[idx]) return;
    nonPaintVariants[idx].seller_price = val;
    const dp = calcDisplayPrice(val, nonPaintGstIncluded, nonPaintGstRate);
    nonPaintVariants[idx].price = dp;
    const dispEl = document.getElementById(`np_disp_${idx}`);
    if (dispEl) dispEl.value = dp;
    const exEl = document.getElementById(`np_exgst_${idx}`);
    if (exEl) {
        const base = calcExGstBase(val, nonPaintGstIncluded, nonPaintGstRate);
        if (nonPaintGstIncluded && base) {
            exEl.textContent = 'Ex-GST: ₹' + base;
        } else if (isTirpalMode) {
            const area = extractTirpalAreaSqFt(nonPaintVariants[idx]);
            const sp = parseFloat(val);
            exEl.textContent = (area > 0 && sp > 0) ? ('₹' + (sp / area).toFixed(2) + '/sq.ft') : '';
        } else {
            exEl.textContent = '';
        }
    }
}

function toggleNonPaintGst(checked) {
    nonPaintGstIncluded = !!checked;
    const wrap = document.getElementById('nonPaintGstRateWrap');
    if (wrap) wrap.style.display = nonPaintGstIncluded ? 'inline-flex' : 'none';
    recalcNonPaintAllRows();
}

function recalcNonPaintAllRows() {
    const rateEl = document.getElementById('nonPaintGstRate');
    nonPaintGstRate = rateEl ? (parseFloat(rateEl.value) || 0) : defaultTaxRate;
    nonPaintVariants.forEach((_, idx) => handleNonPaintPriceChange(idx, nonPaintVariants[idx].seller_price));
}

function addNonPaintPricingRow() {
    nonPaintVariants.push({ inch: '', mm: '', spec: '', finish: '', pcs: 1, code: '', seller_price: '', price: '', mrp: '' });
    renderNonPaintVariantsTable();
}

function removeNonPaintPricingRow(idx) {
    if (nonPaintVariants.length <= 1) return;
    nonPaintVariants.splice(idx, 1);
    renderNonPaintVariantsTable();
}

function copyFirstNonPaintPrice() {
    if (!nonPaintVariants.length || !nonPaintVariants[0].seller_price) return;
    const firstPrice = nonPaintVariants[0].seller_price;
    const firstMrp = nonPaintVariants[0].mrp;
    nonPaintVariants.forEach((row, idx) => {
        if (idx > 0 && !row.seller_price) {
            row.seller_price = firstPrice;
            if (!row.mrp && firstMrp) row.mrp = firstMrp;
        }
    });
    renderNonPaintVariantsTable();
}

function updateSubmitEstimateSummary() {
    const pill = document.getElementById('skuEstimateSummaryPill');
    if (!pill) return;

    let totalSkus = 0;
    if (isStructuredNonPaint) {
        totalSkus = nonPaintVariants.length;
    } else {
        groups.forEach(g => {
            const gPacks = (g.pack_ids && g.pack_ids.length > 0) ? g.pack_ids : packIds;
            totalSkus += (g.shades ? g.shades.length : 0) * gPacks.length;
        });
    }

    const imgInput = document.querySelector('input[name="images[]"]');
    const imgCount = (imgInput && imgInput.files) ? imgInput.files.length : 0;
    const batches = Math.max(1, Math.ceil(totalSkus / 150));
    const estSeconds = Math.max(2, Math.round((imgCount * 1.2) + (batches * 0.6)));

    pill.innerHTML = `<i class="fa-solid fa-clock me-1"></i> <strong>${totalSkus}</strong> SKUs &bull; Est. upload time: <strong>~${estSeconds} sec</strong>`;
}

// Group Actions
function addNewShadeGroup() {
    const newId = 'group_' + Date.now();
    const newName = 'Group ' + (groups.length + 1);

    const packsMap = {};
    packIds.forEach(pid => {
        packsMap[pid] = { seller_price: '', price: '', mrp: '' };
    });

    const assigned = getAssignedShadeIds(null);
    const unassignedShades = allShades.filter(s => !assigned.has(s.id)).map(s => s.id);

    groups.push({
        id: newId,
        name: newName,
        shades: unassignedShades,
        pack_ids: packIds.map(Number),
        is_gst_included: false,
        gst_rate: defaultTaxRate,
        packs: packsMap
    });

    renderGroups();
}

function removeGroup(groupId) {
    if (groups.length <= 1) {
        alert('At least one shade group must exist.');
        return;
    }
    const targetGroup = groups.find(g => g.id === groupId);
    if (!targetGroup) return;

    if (!confirm(`Are you sure you want to delete '${targetGroup.name}'? Its assigned shades will become unassigned.`)) {
        return;
    }

    groups = groups.filter(g => g.id !== groupId);
    renderGroups();
}

function updateGroupName(groupId, newName) {
    const grp = groups.find(g => g.id === groupId);
    if (grp) {
        grp.name = newName.trim() || 'Untitled Group';
    }
}

function toggleGroupGst(groupId, isChecked) {
    const grp = groups.find(g => g.id === groupId);
    if (grp) {
        grp.is_gst_included = isChecked;
        if (!grp.gst_rate || grp.gst_rate <= 0) {
            grp.gst_rate = defaultTaxRate;
        }
        recalculateGroupPackPrices(grp);
        renderGroups();
    }
}

function updateGroupGstRate(groupId, rateVal) {
    const grp = groups.find(g => g.id === groupId);
    if (grp) {
        const parsed = parseFloat(rateVal);
        grp.gst_rate = isNaN(parsed) ? 0 : parsed;
        recalculateGroupPackPrices(grp);
    }
}

function addPackSizeToGroupStep2(groupId, newPackId) {
    newPackId = parseInt(newPackId, 10);
    const grp = groups.find(g => g.id === groupId);
    if (!grp || !newPackId) return;
    if (!grp.pack_ids.includes(newPackId)) {
        grp.pack_ids.push(newPackId);
        const orderIndex = new Map(allAvailablePacks.map((p, idx) => [parseInt(p.id, 10), idx]));
        grp.pack_ids.sort((a, b) => (orderIndex.get(a) ?? 999999) - (orderIndex.get(b) ?? 999999));
    }
    if (!grp.packs[String(newPackId)]) {
        grp.packs[String(newPackId)] = { seller_price: '', price: '', mrp: '' };
    }
    renderGroups();
}

function editPackSizeInGroupStep2(groupId, oldPackId, newPackId) {
    oldPackId = parseInt(oldPackId, 10);
    newPackId = parseInt(newPackId, 10);
    const grp = groups.find(g => g.id === groupId);
    if (!grp || oldPackId === newPackId) return;
    if (grp.pack_ids.includes(newPackId)) {
        alert('This size is already present in the group.');
        renderGroups();
        return;
    }
    grp.pack_ids = sortPackIdsSmallToHighJs(
        grp.pack_ids.map(pid => pid === oldPackId ? String(newPackId) : String(pid))
    ).map(Number);
    const prevPackData = grp.packs[String(oldPackId)] || { seller_price: '', price: '', mrp: '' };
    delete grp.packs[String(oldPackId)];
    grp.packs[String(newPackId)] = prevPackData;
    renderGroups();
}

function removePackSizeFromGroupStep2(groupId, packId) {
    packId = parseInt(packId, 10);
    const grp = groups.find(g => g.id === groupId);
    if (!grp || grp.pack_ids.length <= 1) return;
    grp.pack_ids = grp.pack_ids.filter(pid => pid !== packId);
    delete grp.packs[String(packId)];
    renderGroups();
}

function openStep2CreateSizeModal(groupId) {
    document.getElementById('step2NewSizeGroupId').value = groupId || '';
    document.getElementById('step2NewSizeName').value = '';
    document.getElementById('step2NewSizePcs').value = '1';
    const err = document.getElementById('step2NewSizeError');
    if (err) { err.textContent = ''; err.classList.add('d-none'); }
    const el = document.getElementById('step2CreateSizeModal');
    if (window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(el).show();
    } else if (window.jQuery) {
        window.jQuery(el).modal('show');
    }
}

function saveNewSizeStep2() {
    const nameEl = document.getElementById('step2NewSizeName');
    const pcsEl = document.getElementById('step2NewSizePcs');
    const errEl = document.getElementById('step2NewSizeError');
    const btn = document.getElementById('step2NewSizeSaveBtn');
    const groupId = document.getElementById('step2NewSizeGroupId').value;

    const name = (nameEl.value || '').trim();
    const pcs = parseInt(pcsEl.value || '1', 10) || 1;
    if (!name) {
        errEl.textContent = 'Please enter a size name.';
        errEl.classList.remove('d-none');
        return;
    }

    btn.disabled = true;
    const origText = btn.textContent;
    btn.textContent = 'Saving...';

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    fetch('{{ route('seller.boxpacking.quick-create') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': token
        },
        body: JSON.stringify({ name: name, pcs: pcs, maincategory_id: {{ (int)($formdata['maincategory'] ?? 0) }} })
    })
    .then(r => r.json())
    .then(res => {
        btn.disabled = false;
        btn.textContent = origText;
        if (res && res.status && res.packing) {
            const pId = parseInt(res.packing.id, 10);
            const pLabel = res.packing.label || res.packing.name;
            allPacks[String(pId)] = pLabel;
            if (!allAvailablePacks.some(p => p.id === pId)) {
                allAvailablePacks.push({ id: pId, name: res.packing.name, pcs: res.packing.pcs, label: pLabel });
            }
            if (!packIds.includes(String(pId))) {
                packIds.push(String(pId));
            }
            addPackSizeToGroupStep2(groupId, pId);
            const el = document.getElementById('step2CreateSizeModal');
            if (window.bootstrap && window.bootstrap.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(el).hide();
            } else if (window.jQuery) {
                window.jQuery(el).modal('hide');
            }
        } else {
            errEl.textContent = (res && res.message) || 'Could not create size.';
            errEl.classList.remove('d-none');
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.textContent = origText;
        errEl.textContent = 'Network error while saving size.';
        errEl.classList.remove('d-none');
    });
}

function filterStep2DropdownShades(inputEl) {
    const q = (inputEl.value || '').toLowerCase().trim();
    const menu = inputEl.closest('.dropdown-menu');
    if (!menu) return;
    menu.querySelectorAll('li[data-shade-name]').forEach(li => {
        const name = li.getAttribute('data-shade-name') || '';
        li.style.display = (!q || name.includes(q)) ? '' : 'none';
    });
}

function addShadeToGroup(groupId, shadeId) {
    shadeId = parseInt(shadeId);
    groups.forEach(g => {
        g.shades = g.shades.filter(sid => parseInt(sid) !== shadeId);
    });

    const targetGrp = groups.find(g => g.id === groupId);
    if (targetGrp && !targetGrp.shades.includes(shadeId)) {
        targetGrp.shades.push(shadeId);
    }
    renderGroups();
}

function removeShadeFromGroup(groupId, shadeId) {
    shadeId = parseInt(shadeId);
    const targetGrp = groups.find(g => g.id === groupId);
    if (targetGrp) {
        targetGrp.shades = targetGrp.shades.filter(sid => parseInt(sid) !== shadeId);
    }
    renderGroups();
}

// Pricing Input Handlers: Auto-calculates blocked display price using GST deduction + commission
function handleFactoryPriceChange(groupId, packId, val) {
    const grp = groups.find(g => g.id === groupId);
    if (!grp) return;

    if (!grp.packs[packId]) {
        grp.packs[packId] = { seller_price: '', price: '', mrp: '' };
    }
    grp.packs[packId].seller_price = val;

    const displayVal = calcDisplayPrice(val, grp.is_gst_included, grp.gst_rate);
    grp.packs[packId].price = displayVal;

    const dispInput = document.getElementById(`disp_${groupId}_${packId}`);
    if (dispInput) {
        dispInput.value = displayVal;
    }
    const exGstEl = document.getElementById(`exgst_${groupId}_${packId}`);
    if (exGstEl) {
        const base = calcExGstBase(val, grp.is_gst_included, grp.gst_rate);
        exGstEl.textContent = (grp.is_gst_included && base) ? `Ex-GST Base: ₹${base}` : '';
    }
}

function handleMrpChange(groupId, packId, val) {
    const grp = groups.find(g => g.id === groupId);
    if (grp && grp.packs[packId]) {
        grp.packs[packId].mrp = val;
    }
}

function escapeHtml(text) {
    if (!text) return '';
    return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

let isSubmittingProduct = false;

function setUploadProgressUI(percent, stageText, savedSkus, totalSkus, etaText) {
    const pct = Math.max(0, Math.min(100, Math.round(percent)));
    const bar = document.getElementById('uploadProgressBar');
    const pctEl = document.getElementById('uploadProgressPercent');
    const stageEl = document.getElementById('uploadProgressStage');
    const skusEl = document.getElementById('uploadProgressSkus');
    const etaEl = document.getElementById('uploadProgressEta');

    if (bar) {
        bar.style.width = pct + '%';
        bar.setAttribute('aria-valuenow', pct);
    }
    if (pctEl) pctEl.textContent = pct + '%';
    if (stageEl && stageText) stageEl.textContent = stageText;
    if (skusEl) skusEl.textContent = `${savedSkus} / ${totalSkus} saved`;
    if (etaEl && etaText) etaEl.textContent = etaText;
}

function showUploadProgressError(message) {
    const errEl = document.getElementById('uploadProgressError');
    const footerEl = document.getElementById('uploadProgressErrorFooter');
    const bar = document.getElementById('uploadProgressBar');
    if (errEl) {
        errEl.textContent = message;
        errEl.classList.remove('d-none');
    }
    if (footerEl) footerEl.classList.remove('d-none');
    if (bar) {
        bar.classList.remove('progress-bar-animated', 'bg-success');
        bar.classList.add('bg-danger');
    }
    document.getElementById('uploadProgressEta').textContent = 'Failed';
    isSubmittingProduct = false;
    const submitBtn = document.getElementById('saveProductSubmitBtn');
    if (submitBtn) submitBtn.disabled = false;
}

function closeUploadProgressModal() {
    const el = document.getElementById('uploadProgressModal');
    if (!el) return;
    if (window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(el).hide();
    } else if (window.jQuery) {
        window.jQuery(el).modal('hide');
    }
}

async function parseApiJsonResponse(res, stepLabel) {
    const rawText = await res.text();
    const cleaned = (rawText || '').replace(/^\uFEFF/, '').trim();
    if (cleaned) {
        try {
            return JSON.parse(cleaned);
        } catch (e) {
            // Non-JSON response (e.g. HTML 413/419/500/504)
        }
    }

    if (res.status === 413) {
        throw new Error(`${stepLabel}: Uploaded file is too large for the server limit (HTTP 413). Please try smaller images.`);
    }
    if (res.status === 419) {
        throw new Error(`${stepLabel}: Your session/CSRF token expired (HTTP 419). Please refresh the page and try again.`);
    }
    if (res.status === 401 || res.status === 302) {
        throw new Error(`${stepLabel}: Your login session expired. Please refresh and sign in again.`);
    }
    if (res.status === 504 || res.status === 502) {
        throw new Error(`${stepLabel}: Server timed out while processing (HTTP ${res.status}). Please retry.`);
    }

    const titleMatch = cleaned.match(/<title[^>]*>([^<]+)<\/title>/i);
    const hint = titleMatch ? titleMatch[1].trim() : `Unexpected server response (HTTP ${res.status || 'unknown'})`;
    throw new Error(`${stepLabel}: ${hint}`);
}

function prepareImageFileForUpload(file, maxDim = 1600, maxBytes = 850 * 1024) {
    return new Promise((resolve) => {
        if (!file || !file.type || !file.type.startsWith('image/') || file.size <= maxBytes) {
            resolve(file);
            return;
        }

        const reader = new FileReader();
        reader.onerror = () => resolve(file);
        reader.onload = () => {
            const img = new Image();
            img.onerror = () => resolve(file);
            img.onload = () => {
                try {
                    const w = img.naturalWidth || img.width;
                    const h = img.naturalHeight || img.height;
                    if (!w || !h) {
                        resolve(file);
                        return;
                    }
                    const scale = Math.min(1, maxDim / Math.max(w, h));
                    const targetW = Math.max(1, Math.round(w * scale));
                    const targetH = Math.max(1, Math.round(h * scale));

                    const canvas = document.createElement('canvas');
                    canvas.width = targetW;
                    canvas.height = targetH;
                    const ctx = canvas.getContext('2d');
                    if (!ctx) {
                        resolve(file);
                        return;
                    }
                    ctx.drawImage(img, 0, 0, targetW, targetH);

                    const keepPng = file.type === 'image/png' || file.type === 'image/webp';
                    const outMime = keepPng ? 'image/png' : 'image/jpeg';
                    const outExt = keepPng ? '.png' : '.jpg';
                    const origBase = (file.name || 'image').replace(/\.[^.]+$/, '');

                    canvas.toBlob((blob) => {
                        if (!blob || blob.size >= file.size) {
                            resolve(file);
                            return;
                        }
                        try {
                            resolve(new File([blob], origBase + outExt, { type: outMime }));
                        } catch (e) {
                            resolve(blob);
                        }
                    }, outMime, 0.88);
                } catch (e) {
                    resolve(file);
                }
            };
            img.src = reader.result;
        };
        reader.readAsDataURL(file);
    });
}

// Chunked Asynchronous Submission Handler with Progress Loader & Live ETA
async function handleFormSubmit(event) {
    if (event) event.preventDefault();
    if (isSubmittingProduct) return false;

    let hasError = false;
    let errorMessage = '';
    const skuItems = [];
    let cleanGroups = [];

    if (isStructuredNonPaint) {
        if (!nonPaintVariants.length) {
            alert('Please configure at least one size / variant row.');
            return false;
        }
        nonPaintVariants.forEach((row, idx) => {
            if (!String(row.inch || '').trim() && !String(row.mm || '').trim()) {
                hasError = true;
                errorMessage = `Row #${idx + 1} requires a Size (Inch or mm).`;
                return;
            }
            if (!row.seller_price || parseFloat(row.seller_price) <= 0) {
                hasError = true;
                errorMessage = `Please enter a valid Factory Price for '${row.inch || row.mm}' (Row #${idx + 1}).`;
                return;
            }
            const label = [
                row.inch && row.mm ? `${row.inch} (${row.mm})` : (row.inch || row.mm),
                row.spec
            ].filter(Boolean).join(' • ');

            skuItems.push({
                pack_id: 0,
                color_id: 0,
                variant_label: label,
                size_inch: row.inch,
                size_mm: row.mm,
                pcs_per_box: parseInt(row.pcs || 1, 10) || 1,
                variant_spec: row.spec,
                item_code: row.code,
                seller_price: row.seller_price,
                price: calcDisplayPrice(row.seller_price, nonPaintGstIncluded, nonPaintGstRate),
                is_gst_included: nonPaintGstIncluded ? 1 : 0,
                gst_rate: nonPaintGstRate || defaultTaxRate,
                group_name: row.finish || 'Standard',
                mrp: row.mrp || ''
            });
        });
        document.getElementById('shadeGroupsDataInput').value = '';
    } else {
        groups.forEach(grp => {
            if (grp.shades.length > 0) {
                const gPackIds = (grp.pack_ids && grp.pack_ids.length > 0) ? grp.pack_ids.map(String) : packIds;
                gPackIds.forEach(pid => {
                    const sp = grp.packs[pid] ? grp.packs[pid].seller_price : '';
                    if (!sp || parseFloat(sp) <= 0) {
                        hasError = true;
                        errorMessage = `Please enter a valid Factory Price for '${allPacks[pid] || 'Pack #' + pid}' in '${grp.name}'.`;
                    }
                });
            }
        });

        cleanGroups = groups.map(g => ({
            group_id: g.id,
            name: g.name,
            shades: g.shades,
            pack_ids: g.pack_ids,
            is_gst_included: g.is_gst_included ? 1 : 0,
            gst_rate: g.gst_rate || defaultTaxRate,
            packs: g.packs
        }));
        document.getElementById('shadeGroupsDataInput').value = JSON.stringify(cleanGroups);

        // Flatten SKU items for fast chunked saving
        cleanGroups.forEach(grp => {
            const isGst = grp.is_gst_included ? 1 : 0;
            const gstRate = grp.gst_rate;
            const gName = grp.name;
            const gPackIds = (grp.pack_ids && grp.pack_ids.length > 0) ? grp.pack_ids.map(String) : packIds;

            (grp.shades || []).forEach(shadeId => {
                gPackIds.forEach(packId => {
                    const pData = (grp.packs && grp.packs[packId]) ? grp.packs[packId] : {};
                    const sPrice = pData.seller_price || 0;
                    const dPrice = pData.price || calcDisplayPrice(sPrice, grp.is_gst_included, grp.gst_rate);
                    const mrp = pData.mrp || '';

                    skuItems.push({
                        pack_id: packId,
                        color_id: shadeId,
                        seller_price: sPrice,
                        price: dPrice,
                        is_gst_included: isGst,
                        gst_rate: gstRate,
                        group_name: gName,
                        mrp: mrp
                    });
                });
            });
        });
    }

    if (hasError) {
        alert(errorMessage);
        return false;
    }

    const imgInput = document.querySelector('input[name="images[]"]');
    if (imgInput && imgInput.hasAttribute('required') && (!imgInput.files || imgInput.files.length === 0)) {
        alert('Please select at least one product image.');
        return false;
    }

    isSubmittingProduct = true;
    const submitBtn = document.getElementById('saveProductSubmitBtn');
    if (submitBtn) submitBtn.disabled = true;

    const totalSkus = skuItems.length;
    const chunkSize = 150;
    const totalBatches = Math.max(1, Math.ceil(totalSkus / chunkSize));
    const galleryFiles = (imgInput && imgInput.files) ? Array.from(imgInput.files) : [];
    const homeImgEl = document.getElementById('home_image');
    const homeFile = (homeImgEl && homeImgEl.files && homeImgEl.files[0]) ? homeImgEl.files[0] : null;
    const totalImageUploads = galleryFiles.length + (homeFile ? 1 : 0);
    const initEta = Math.max(2, Math.round((totalImageUploads * 1.2) + (totalBatches * 0.6)));

    // Reset & Open Progress Modal
    const errEl = document.getElementById('uploadProgressError');
    const footerEl = document.getElementById('uploadProgressErrorFooter');
    const bar = document.getElementById('uploadProgressBar');
    if (errEl) errEl.classList.add('d-none');
    if (footerEl) footerEl.classList.add('d-none');
    if (bar) {
        bar.classList.remove('bg-danger');
        bar.classList.add('progress-bar-animated', 'bg-success');
    }

    setUploadProgressUI(5, `Initializing product & preparing ${totalImageUploads} image(s)...`, 0, totalSkus, `~${initEta} sec left`);
    const modalEl = document.getElementById('uploadProgressModal');
    if (window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    } else if (window.jQuery) {
        window.jQuery(modalEl).modal('show');
    }

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    try {
        // Step 1: Create Product record with lightweight JSON payload (no binary files)
        const showOnHomeEl = document.getElementById('show_on_home');
        const initRes = await fetch('{{ route('seller.product.ajax-init') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': token
            },
            body: JSON.stringify({
                _token: token,
                previousdata: document.querySelector('input[name="previousdata"]')?.value || '{}',
                catalogue_type: document.getElementById('catalogueTypeField')?.value || 'paints',
                category_specifications: document.getElementById('categorySpecificationsField')?.value || '{}',
                shade_groups_data: JSON.stringify(cleanGroups),
                show_on_home: (showOnHomeEl && showOnHomeEl.checked) ? 1 : 0
            })
        });
        const initData = await parseApiJsonResponse(initRes, 'Product initialization');
        if (!initRes.ok || !initData.status || !initData.product_id) {
            throw new Error(initData.message || `Product creation failed (HTTP ${initRes.status}).`);
        }

        const productId = initData.product_id;

        // Step 2: Upload each image one-by-one to prevent multi-file body limits / timeouts
        const uploadQueue = galleryFiles.map((file, idx) => ({
            file,
            kind: 'gallery',
            isPrimary: idx === 0
        }));
        if (homeFile) {
            uploadQueue.push({
                file: homeFile,
                kind: 'home',
                isPrimary: false
            });
        }

        const imgStartTime = Date.now();
        for (let i = 0; i < uploadQueue.length; i++) {
            const task = uploadQueue[i];
            const pct = 10 + (((i + 1) / Math.max(1, uploadQueue.length)) * 30);
            const elapsedSec = Math.max(0.2, (Date.now() - imgStartTime) / 1000);
            const avgPerImg = i > 0 ? (elapsedSec / i) : 1.0;
            const remSec = Math.max(1, Math.ceil((uploadQueue.length - i) * avgPerImg + (totalBatches * 0.5)));

            setUploadProgressUI(
                pct - 5,
                `Uploading image ${i + 1} of ${uploadQueue.length}...`,
                0,
                totalSkus,
                `~${remSec} sec left`
            );

            const preparedFile = await prepareImageFileForUpload(task.file);
            const imgFormData = new FormData();
            imgFormData.append('_token', token);
            imgFormData.append('kind', task.kind);
            imgFormData.append('is_primary', task.isPrimary ? '1' : '0');
            imgFormData.append('image', preparedFile, preparedFile.name || task.file.name || 'image.png');

            const imgRes = await fetch(`/seller/product/${productId}/ajax-upload-image`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token
                },
                body: imgFormData
            });
            const imgData = await parseApiJsonResponse(imgRes, `Image ${i + 1} upload`);
            if (!imgRes.ok || !imgData.status) {
                throw new Error(imgData.message || `Failed uploading image ${i + 1} (HTTP ${imgRes.status}).`);
            }
        }

        let savedSkus = 0;
        setUploadProgressUI(42, 'Images saved! Saving shade & pack size pricing...', 0, totalSkus, `~${Math.max(1, Math.round(totalBatches * 0.6))} sec left`);

        // Step 3: Save SKU pricing in fast batches with real-time ETA
        const skuStartTime = Date.now();
        for (let b = 0; b < totalSkus; b += chunkSize) {
            const batchNum = Math.floor(b / chunkSize) + 1;
            const chunk = skuItems.slice(b, b + chunkSize);

            const batchRes = await fetch(`/seller/product/${productId}/ajax-save-skus`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify({ skus: chunk, _token: token })
            });
            const batchData = await parseApiJsonResponse(batchRes, `SKU batch ${batchNum}`);
            if (!batchRes.ok || !batchData.status) {
                throw new Error(batchData.message || `Failed saving batch ${batchNum} of ${totalBatches}.`);
            }

            savedSkus += chunk.length;
            const pct = 42 + ((savedSkus / Math.max(1, totalSkus)) * 52);
            const elapsedSec = Math.max(0.1, (Date.now() - skuStartTime) / 1000);
            const rate = savedSkus / elapsedSec;
            const remainingSec = Math.max(0, Math.ceil((totalSkus - savedSkus) / Math.max(1, rate)));
            const etaLabel = remainingSec > 0 ? `~${remainingSec} sec left` : 'Almost done...';

            setUploadProgressUI(
                pct,
                `Saving batch ${batchNum} of ${totalBatches} (multiple shades & sizes)...`,
                savedSkus,
                totalSkus,
                etaLabel
            );
        }

        // Step 4: Finalize product & redirect
        setUploadProgressUI(96, 'Finalizing product listing & review status...', totalSkus, totalSkus, '< 1 sec');
        const finRes = await fetch(`/seller/product/${productId}/ajax-finalize`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': token
            },
            body: JSON.stringify({ _token: token })
        });
        const finData = await parseApiJsonResponse(finRes, 'Product finalization');
        if (!finRes.ok || !finData.status) {
            throw new Error(finData.message || 'Finalization failed.');
        }

        setUploadProgressUI(100, 'Upload complete! Redirecting to Product List...', totalSkus, totalSkus, 'Done!');
        setTimeout(() => {
            window.location.href = finData.redirect_url || '/seller/product';
        }, 350);
    } catch (err) {
        showUploadProgressError(err && err.message ? err.message : 'Upload interrupted. Please check your connection and try again.');
    }

    return false;
}

// Initial render & Clipboard Paste / Drag-Drop Image Support
let __galleryFiles = [];
let __activePasteTarget = 'gallery';

function syncGalleryInputFromStore() {
    const imgInput = document.getElementById('galleryImagesInput') || document.querySelector('input[name="images[]"]');
    if (!imgInput || typeof DataTransfer === 'undefined') return;
    const dt = new DataTransfer();
    __galleryFiles.forEach(f => dt.items.add(f));
    imgInput.files = dt.files;
    updateSubmitEstimateSummary();
}

function setGalleryPasteFeedback(msg, isError = false) {
    const el = document.getElementById('galleryPasteStatus');
    if (!el) return;
    el.textContent = msg || '';
    el.className = 'ms-2 fw-semibold ' + (isError ? 'text-danger' : 'text-success');
}

function makeUniquePastedImageFile(fileOrBlob, prefix = 'pasted-image', index = 0) {
    const mime = (fileOrBlob && fileOrBlob.type && fileOrBlob.type.startsWith('image/')) ? fileOrBlob.type : 'image/png';
    const extMap = { 'image/jpeg': 'jpg', 'image/png': 'png', 'image/webp': 'webp', 'image/gif': 'gif' };
    const ext = extMap[mime] || 'png';
    const uniqueName = `${prefix}-${Date.now()}-${index + 1}.${ext}`;
    if (fileOrBlob instanceof File && fileOrBlob.name && fileOrBlob.name !== 'image.png' && fileOrBlob.name !== 'blob') {
        const dotIdx = fileOrBlob.name.lastIndexOf('.');
        const base = dotIdx > 0 ? fileOrBlob.name.slice(0, dotIdx) : fileOrBlob.name;
        const origExt = dotIdx > 0 ? fileOrBlob.name.slice(dotIdx + 1) : ext;
        return new File([fileOrBlob], `${base}-${Date.now()}.${origExt}`, { type: mime });
    }
    return new File([fileOrBlob], uniqueName, { type: mime });
}

function appendFilesToGallery(rawFiles) {
    const files = Array.from(rawFiles || []).filter(f => f && f.type && f.type.startsWith('image/'));
    if (files.length === 0) return 0;

    const imgWrap = document.querySelector('#productGalleryDropZone .upload__img-wrap');
    const maxLen = parseInt((document.getElementById('galleryImagesInput') || {}).dataset?.max_length || '20', 10) || 20;
    let added = 0;

    files.forEach((rawFile, idx) => {
        if (__galleryFiles.length >= maxLen) return;
        const f = makeUniquePastedImageFile(rawFile, 'pasted-product', idx);
        __galleryFiles.push(f);
        added++;

        if (imgWrap) {
            const reader = new FileReader();
            reader.onload = function (ev) {
                const countNow = imgWrap.querySelectorAll('.upload__img-close').length;
                const boxHtml = `<div class='upload__img-box'><div style='background-image: url(${ev.target.result})' data-number='${countNow}' data-file='${escapeHtml(f.name)}' class='img-bg'><div class='upload__img-close'></div></div></div>`;
                imgWrap.insertAdjacentHTML('beforeend', boxHtml);
            };
            reader.readAsDataURL(f);
        }
    });

    syncGalleryInputFromStore();
    if (added > 0) {
        setGalleryPasteFeedback(`Added ${added} image(s) (${__galleryFiles.length} total).`);
    }
    return added;
}

function setHomeImageFile(rawFile) {
    const homeEl = document.getElementById('home_image');
    if (!homeEl || !rawFile || !rawFile.type || !rawFile.type.startsWith('image/')) return false;
    const f = makeUniquePastedImageFile(rawFile, 'home-image', 0);
    if (typeof DataTransfer !== 'undefined') {
        const dt = new DataTransfer();
        dt.items.add(f);
        homeEl.files = dt.files;
    }
    renderHomeImagePreview(f);
    updateSubmitEstimateSummary();
    return true;
}

function renderHomeImagePreview(file) {
    const wrap = document.getElementById('homeImagePreviewWrap');
    const img = document.getElementById('homeImagePreviewImg');
    const nameEl = document.getElementById('homeImagePreviewName');
    if (!wrap || !img || !file) return;
    const reader = new FileReader();
    reader.onload = function (ev) {
        img.src = ev.target.result;
        if (nameEl) nameEl.textContent = file.name || 'Image selected';
        wrap.classList.remove('d-none');
        wrap.classList.add('d-flex');
    };
    reader.readAsDataURL(file);
}

function clearHomeImageSelection() {
    const homeEl = document.getElementById('home_image');
    const wrap = document.getElementById('homeImagePreviewWrap');
    if (homeEl) homeEl.value = '';
    if (wrap) {
        wrap.classList.add('d-none');
        wrap.classList.remove('d-flex');
    }
    updateSubmitEstimateSummary();
}

async function pasteImageFromClipboard(target = 'gallery') {
    __activePasteTarget = target;
    if (!navigator.clipboard || typeof navigator.clipboard.read !== 'function') {
        setGalleryPasteFeedback('Press Ctrl+V directly on this page to paste your copied image.', true);
        const hintEl = document.getElementById('galleryPasteDropHint');
        if (hintEl) hintEl.focus();
        return;
    }

    try {
        const items = await navigator.clipboard.read();
        const extracted = [];
        for (const item of items) {
            const imgType = (item.types || []).find(t => t.startsWith('image/'));
            if (imgType) {
                const blob = await item.getType(imgType);
                extracted.push(blob);
            }
        }
        if (extracted.length === 0) {
            setGalleryPasteFeedback('No image found in clipboard. Copy an image or take a screenshot, then click Paste.', true);
            return;
        }
        if (target === 'home') {
            setHomeImageFile(extracted[0]);
            setGalleryPasteFeedback('Pasted image into Home Screen Display Image!');
        } else {
            appendFilesToGallery(extracted);
        }
    } catch (err) {
        setGalleryPasteFeedback('Clipboard prompt blocked — click inside the dashed box and press Ctrl+V.', true);
        const hintEl = document.getElementById('galleryPasteDropHint');
        if (hintEl) hintEl.focus();
    }
}

document.addEventListener('DOMContentLoaded', function () {
    if (isStructuredNonPaint) {
        renderNonPaintVariantsTable();
    } else {
        renderGroups();
    }

    const imgInput = document.getElementById('galleryImagesInput') || document.querySelector('input[name="images[]"]');
    if (imgInput) {
        // Intercept native file picker selection so previously pasted images stay intact
        imgInput.addEventListener('change', function () {
            const picked = Array.from(this.files || []).filter(f => f && f.type && f.type.startsWith('image/'));
            picked.forEach(f => {
                const alreadyInStore = __galleryFiles.some(
                    existing => existing.name === f.name && existing.size === f.size && existing.lastModified === f.lastModified
                );
                if (!alreadyInStore) {
                    __galleryFiles.push(f);
                }
            });
            setTimeout(syncGalleryInputFromStore, 30);
        });
    }

    const homeInput = document.getElementById('home_image');
    if (homeInput) {
        homeInput.addEventListener('focus', () => { __activePasteTarget = 'home'; });
        homeInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                renderHomeImagePreview(this.files[0]);
            } else {
                clearHomeImageSelection();
            }
            updateSubmitEstimateSummary();
        });
    }

    // Remove deleted thumbnails from __galleryFiles so deleted files aren't uploaded
    document.body.addEventListener('click', function (e) {
        const closeBtn = e.target.closest('#productGalleryDropZone .upload__img-close');
        if (!closeBtn) return;
        const bgEl = closeBtn.closest('.img-bg');
        const fname = bgEl ? bgEl.getAttribute('data-file') : '';
        if (fname) {
            const idx = __galleryFiles.findIndex(f => f.name === fname);
            if (idx !== -1) {
                __galleryFiles.splice(idx, 1);
                syncGalleryInputFromStore();
            }
        }
    });

    // Global Ctrl+V / Paste handler for clipboard images
    document.addEventListener('paste', function (e) {
        const cd = e.clipboardData || window.clipboardData;
        if (!cd) return;
        const imageFiles = [];
        if (cd.items) {
            for (const item of cd.items) {
                if (item.type && item.type.startsWith('image/')) {
                    const blob = item.getAsFile();
                    if (blob) imageFiles.push(blob);
                }
            }
        } else if (cd.files && cd.files.length > 0) {
            for (const f of cd.files) {
                if (f.type && f.type.startsWith('image/')) imageFiles.push(f);
            }
        }

        if (imageFiles.length === 0) return;

        e.preventDefault();
        if (__activePasteTarget === 'home') {
            setHomeImageFile(imageFiles[0]);
            __activePasteTarget = 'gallery';
            setGalleryPasteFeedback('Pasted image into Home Screen Display Image!');
        } else {
            appendFilesToGallery(imageFiles);
        }
    });

    // Drag & Drop support on Product Gallery Card
    const dropZone = document.getElementById('productGalleryDropZone');
    const hintBox = document.getElementById('galleryPasteDropHint');
    if (dropZone) {
        ['dragenter', 'dragover'].forEach(evtName => {
            dropZone.addEventListener(evtName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                if (hintBox) hintBox.classList.add('border-primary', 'bg-white');
            });
        });
        ['dragleave', 'drop'].forEach(evtName => {
            dropZone.addEventListener(evtName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                if (hintBox) hintBox.classList.remove('border-primary', 'bg-white');
            });
        });
        dropZone.addEventListener('drop', function (e) {
            const dt = e.dataTransfer;
            if (dt && dt.files && dt.files.length > 0) {
                appendFilesToGallery(dt.files);
            }
        });
    }
});
</script>
@endsection
