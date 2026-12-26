@extends('layout')
@section('title',$title)
@section('content')
<style>
    .dot {
        height: 18px;
        width: 18px;
        border: 1px solid rgba(0,0,0,0.2);
        margin-right: 6px;
        border-radius: 50%;
        display: inline-block;
        vertical-align: middle;
    }
    div#shadecardbycategoryselected {
        max-height: 380px;
        overflow: auto;
    }
    tr.table-sticky {
        position: sticky;
        top: 0px;
        z-index: 111;
        background: #f9f9f9;
    }
    table.table.table-striped.table-bordered th {
        position: sticky;
        top: 0px;
        z-index: 111;
    }
    .table-col-sticky th {
        position: sticky;
        left: 0;
    }
    .step1-group-card {
        border-left: 4px solid #0d6efd;
        background: #ffffff;
        transition: all 0.2s ease-in-out;
    }
    .shade-check-chip {
        display: inline-flex;
        align-items: center;
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 4px 10px;
        margin: 3px 4px 3px 0;
        font-size: 0.82rem;
        cursor: pointer;
        user-select: none;
    }
    .shade-check-chip:hover {
        background: #e9ecef;
    }
    .shade-check-chip.disabled {
        opacity: 0.55;
        cursor: not-allowed;
        background: #f1f3f5;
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
                        <li class="breadcrumb-item"><a href="javascript:;">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ url('seller/product') }}">Products</a></li>
                        <li class="breadcrumb-item active" aria-current="page">{{$title}}</li>
                    </ol>
                </nav>
            </div>
        </div>
        <!--end breadcrumb-->

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h5 class="card-title fw-bold text-dark">Add New Product</h5>
                <hr/>
                <div class="form-body mt-4">
                    <div class="row">
                        <div class="col-lg-12">
                            <form method="post" enctype='multipart/form-data' id="productStep1Form" onsubmit="return validateStep1Form(event)">
                                @csrf
                                <input type="hidden" name="maincategory" id="maincategoryid" value="">
                                <input type="hidden" name="category" id="categoryid" value="">
                                <input type="hidden" name="catalogue_type" id="catalogueTypeInput" value="paints">
                                <input type="hidden" name="selected_groups_json" id="selectedGroupsJsonInput" value="">
                                <input type="hidden" name="category_specifications_json" id="categorySpecificationsJsonInput" value="{}">
                                <input type="hidden" name="category_variants_json" id="categoryVariantsJsonInput" value="[]">
                                
                                <div id="hiddenAttributesContainer"></div>

                                <div class="border border-3 p-4 rounded bg-white">
                                    <div class="row">
                                        <div class="mb-3 col-md-10">
                                            <label class="form-label fw-semibold">Product Name</label>
                                            <input type="text" class="form-control" name="name" placeholder="Enter product title" value="{{ old('name', $step1Data['name'] ?? '') }}" required>
                                        </div>
                                        <div class="mb-3 col-md-2">
                                            <label class="form-label fw-semibold">Status</label>
                                            <select class="form-select" id="inputProductType" name="status">
                                                <option value="1" {{ old('status', $step1Data['status'] ?? '') == '1' ? 'selected' : '' }}>Active</option>
                                                <option value="0" {{ old('status', $step1Data['status'] ?? '') == '0' ? 'selected' : '' }}>Deactive</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="mb-3 col-md-4">
                                            <label for="brand" class="form-label fw-semibold">Product Brand</label>
                                            <select class="form-select" id="brand" name="brand" required>
                                                <option value="">Select Brand</option>
                                                @foreach(Helper::getbrand() as $bid)
                                                    <option value="{{$bid->id}}" {{ old('brand', $step1Data['brand'] ?? '') == $bid->id ? 'selected' : '' }}>{{$bid->name}} ({{ Helper::getcatname($bid->category_id) }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-3 col-md-4">
                                            <label class="form-label fw-semibold">Main Category</label>
                                            <input type="text" class="form-control" id="maincategory_display" readonly placeholder="Auto-populated from Brand" style="background-color: #f8f9fa;">
                                        </div>
                                        <div class="mb-3 col-md-4">
                                            <label class="form-label fw-semibold">Category</label>
                                            <input type="text" class="form-control" id="category_display" readonly placeholder="Auto-populated from Brand" style="background-color: #f8f9fa;">
                                        </div>
                                        <div class="col-12 mb-3" id="selectedCategoryTemplateBanner" style="display: none;">
                                            <div class="alert alert-info py-2 px-3 mb-0 d-flex flex-wrap justify-content-between align-items-center gap-2 border">
                                                <div class="small">
                                                    <i class="fa-solid fa-layer-group me-1 text-primary"></i>
                                                    <strong>Active Category Process:</strong>
                                                    <span id="activeTemplateBadge" class="badge bg-primary ms-1">Paints &amp; Coatings</span>
                                                    <span id="activeTemplateHint" class="text-muted ms-2"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="mb-3 col-md-6">
                                            <label class="form-label fw-semibold">Product HSN Number</label>
                                            <input type="text" class="form-control" name="hsncode" value="{{ old('hsncode', $step1Data['hsncode'] ?? '') }}" placeholder="Enter product HSN" required>
                                        </div>
                                        <div class="mb-3 col-md-6">
                                            <label class="form-label fw-semibold d-block">Tax Rate (Default GST)</label>
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input" type="radio" id="tax5" name="tax" value="5" {{ old('tax', $step1Data['tax'] ?? '') == '5' ? 'checked' : '' }}>
                                                <label class="form-check-label" for="tax5">5%</label>
                                            </div>
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input" type="radio" id="tax12" name="tax" value="12" {{ old('tax', $step1Data['tax'] ?? '') == '12' ? 'checked' : '' }}>
                                                <label class="form-check-label" for="tax12">12%</label>
                                            </div>
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input" type="radio" id="tax18" name="tax" value="18" {{ old('tax', $step1Data['tax'] ?? '18') == '18' ? 'checked' : '' }}>
                                                <label class="form-check-label" for="tax18">18%</label>
                                            </div>
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input" type="radio" id="tax28" name="tax" value="28" {{ old('tax', $step1Data['tax'] ?? '') == '28' ? 'checked' : '' }}>
                                                <label class="form-check-label" for="tax28">28%</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Product Description</label>
                                        <div class="text-editor">
                                            <textarea name="details" class="nic-edit-p" rows="5" style="width:100%">{{ old('details', $step1Data['details'] ?? '') }}</textarea> 
                                        </div>
                                    </div>

                                    <!-- ======================================================== -->
                                    <!-- CATEGORY-SPECIFIC BUILDER (PARAS PIPES / SOLVENT / ETC.) -->
                                    <!-- ======================================================== -->
                                    <div id="categoryDynamicSection" style="display: none;">
                                        <div class="card border mb-4 shadow-sm">
                                            <div class="card-header bg-light py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                                                <h6 class="mb-0 fw-bold text-dark">
                                                    <i class="fa-solid fa-sliders text-primary me-2"></i>1. Category Technical Specifications
                                                </h6>
                                                <span class="badge bg-light text-primary border small">Shown to Buyers on App &amp; Web</span>
                                            </div>
                                            <div class="card-body p-3">
                                                <div class="row g-3" id="dynamicSpecFieldsGrid"></div>
                                            </div>
                                        </div>

                                        <div class="card border mb-4 shadow-sm">
                                            <div class="card-header bg-light py-2 px-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                <div>
                                                    <h6 class="mb-0 fw-bold text-dark">
                                                        <i class="fa-solid fa-ruler-combined text-primary me-2"></i><span id="dynamicVariantSectionTitle">2. Size &amp; Std. Pkg. Matrix</span>
                                                    </h6>
                                                    <small class="text-muted">Quick-add catalogue sizes (Inch / mm / Std. Pkg.) or enter custom rows below.</small>
                                                </div>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="addDynamicVariantRow()">
                                                        <i class="fa-solid fa-plus me-1"></i> Add Custom Row
                                                    </button>
                                                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="clearDynamicVariantRows()">
                                                        <i class="fa-solid fa-trash me-1"></i> Clear
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="card-body p-3">
                                                <div id="dynamicPresetButtonsBar" class="d-flex flex-wrap gap-2 mb-2"></div>
                                                <div id="dynamicIndividualSizesBar" class="d-flex flex-wrap gap-1 mb-3 p-2 bg-light rounded border"></div>

                                                <div class="table-responsive">
                                                    <table class="table table-bordered table-sm align-middle mb-0">
                                                        <thead class="table-light text-center small fw-bold">
                                                            <tr>
                                                                <th style="width: 40px;">#</th>
                                                                <th id="thSizeLabel" style="min-width: 120px;">Size (Inch)</th>
                                                                <th id="thSizeMmLabel" style="min-width: 110px;">Size (mm)</th>
                                                                <th id="thSpecLabel" style="min-width: 140px;">Series / Length / Spec</th>
                                                                <th id="thFinishLabel" style="min-width: 130px;">Finish / Color</th>
                                                                <th id="thPcsLabel" style="width: 115px;">Std. Pkg. (Pcs)</th>
                                                                <th id="thCodeLabel" style="width: 115px;">Catalog Code</th>
                                                                <th style="width: 55px;">Del</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody id="dynamicVariantTableBody"></tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- ======================================================== -->
                                    <!-- SHADE GROUP CREATOR SECTION (ASIAN PAINTS RATE CARD)     -->
                                    <!-- ======================================================== -->
                                    <div id="step1GroupSection" class="card border mb-4 shadow-sm" style="display: none;">
                                        <div class="card-header bg-light py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                                            <div>
                                                <h6 class="mb-1 fw-bold text-dark">
                                                    <i class="fa-solid fa-layer-group text-primary me-2"></i>Create & Configure Shade Groups (Asian Paints Style)
                                                </h6>
                                                <p class="text-muted small mb-0">
                                                    Create multiple shade groups (e.g. Gr-0 Whites, Gr-1 Standard, Gr-2 Accent). Checkmark the shades and pack sizes for each group, then proceed with the checkmarked groups to configure pricing.
                                                </p>
                                            </div>
                                            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm" onclick="addNewGroupStep1()">
                                                <i class="fa-solid fa-plus me-1"></i> Create Group
                                            </button>
                                        </div>
                                        <div class="card-body p-3">
                                            <!-- Container for groups -->
                                            <div id="step1GroupsContainer" class="space-y-4">
                                                <!-- Dynamic groups rendered here -->
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Collapsible raw matrix table fallback -->
                                    <div class="mb-4" id="tableWrapperSection" style="display: none;">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <a class="btn btn-link text-decoration-none p-0 text-muted small" data-bs-toggle="collapse" href="#collapseRawTable" role="button" aria-expanded="false">
                                                <i class="fa-solid fa-table-cells me-1"></i> Or view / edit full shade matrix table &raquo;
                                            </a>
                                        </div>
                                        <div class="collapse" id="collapseRawTable">
                                            <div class="table-responsive border rounded" id="shadecardbycategoryselected"></div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-primary py-2 fw-bold fs-6">
                                                PROCEED TO STEP 2: CONFIGURE PRICING &raquo;
                                            </button>
                                        </div>
                                    </div>

                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!--end page wrapper -->

<!-- Quick Create Size Modal (Step 1) -->
<div class="modal fade" id="quickCreateSizeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-light py-2">
                <h6 class="modal-title fw-bold mb-0"><i class="fa-solid fa-box-open me-1 text-primary"></i> Add New Size</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="quickSizeTargetGroupId" value="">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Size / Pack Name <span class="text-danger">*</span></label>
                    <input type="text" id="quickSizeName" class="form-control form-control-sm" placeholder="e.g. 4 Ltr (4 pcs)">
                </div>
                <div>
                    <label class="form-label small fw-semibold">Pcs / Box</label>
                    <input type="number" min="1" id="quickSizePcs" class="form-control form-control-sm" value="1">
                </div>
                <div id="quickSizeError" class="text-danger small mt-2 d-none"></div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm" id="quickSizeSaveBtn" onclick="saveQuickSizeStep1()">Save & Select</button>
            </div>
        </div>
    </div>
</div>

<script>
let categoryShades = [];
let categoryPackings = [];
let step1Groups = [];
let activePickerGroupId = null;
let currentCatalogueType = 'paints';
let currentTemplateConfig = {};
let dynamicVariants = [];

function parsePackNumExprJs(expr) {
    const clean = String(expr || '').trim();
    let m = clean.match(/^(\d+)\s+(\d+)\s*\/\s*(\d+)$/);
    if (m && parseInt(m[3], 10) > 0) return parseFloat(m[1]) + (parseFloat(m[2]) / parseFloat(m[3]));
    m = clean.match(/^(\d+)\s*\/\s*(\d+)$/);
    if (m && parseInt(m[2], 10) > 0) return parseFloat(m[1]) / parseFloat(m[2]);
    return parseFloat(clean) || 0;
}

function buildPackSortKeyJs(packObj) {
    const name = String((packObj && packObj.name) || '').trim();
    let pcs = parseInt((packObj && packObj.pcs) || '0', 10) || 0;
    if (pcs === 0) {
        const pm = name.match(/(?:x|\()\s*(\d+)\s*(?:pc|pcs)\b/i);
        if (pm) pcs = parseInt(pm[1], 10) || 0;
    }

    let family = 5;
    let prefix = '';
    let magnitude = Number.POSITIVE_INFINITY;
    const numRe = '(?:\\d+\\s+\\d+\\s*\\/\\s*\\d+|\\d+\\s*\\/\\s*\\d+|\\d+(?:\\.\\d+)?)';

    let m = name.match(new RegExp('^([^\\d\\(]+?)\\s*\\(\\s*(' + numRe + ')\\s*(mm|cm|inch|inches|in|ft|ml|l|ltr|ltrs|litre|litres|liter|liters|gm|g|gram|grams|kg|kilo|kilogram)?', 'i'));
    if (m) {
        family = 4;
        prefix = m[1].trim().replace(/\s+/g, ' ').toLowerCase();
        magnitude = parsePackNumExprJs(m[2]);
        const u = (m[3] || '').toLowerCase();
        if (u === 'l' || u.startsWith('lt') || u.startsWith('lit') || u === 'kg' || u.startsWith('kilo')) magnitude *= 1000;
        else if (u === 'inch' || u === 'inches' || u === 'in') magnitude *= 25.4;
        else if (u === 'cm') magnitude *= 10;
        else if (u === 'ft') magnitude *= 304.8;
    } else if ((m = name.match(new RegExp('^(' + numRe + ')\\s*(ml|millilitre|milliliter|l|ltr|ltrs|litre|litres|liter|liters)\\b', 'i')))) {
        family = 1;
        const val = parsePackNumExprJs(m[1]);
        const u = m[2].toLowerCase();
        magnitude = (u === 'ml' || u.startsWith('milli')) ? val : val * 1000;
    } else if ((m = name.match(new RegExp('^(' + numRe + ')\\s*(gm|g|gram|grams|kg|kilo|kilogram|kilograms)\\b', 'i')))) {
        family = 2;
        const val = parsePackNumExprJs(m[1]);
        const u = m[2].toLowerCase();
        magnitude = (u === 'kg' || u.startsWith('kilo')) ? val * 1000 : val;
    } else if ((m = name.match(new RegExp('^(' + numRe + ')\\s*(mm|cm|inch|inches|in|ft)\\b', 'i')))) {
        family = 3;
        const val = parsePackNumExprJs(m[1]);
        const u = m[2].toLowerCase();
        magnitude = (u === 'inch' || u === 'inches' || u === 'in') ? val * 25.4 : (u === 'cm' ? val * 10 : (u === 'ft' ? val * 304.8 : val));
    } else if ((m = name.match(/^(\d+(?:\.\d+)?)\s*x\s*(\d+(?:\.\d+)?)/i))) {
        family = 4;
        prefix = 'dim';
        magnitude = parseFloat(m[1]) * parseFloat(m[2]);
    } else if ((m = name.match(new RegExp('(' + numRe + ')')))) {
        family = 5;
        magnitude = parsePackNumExprJs(m[1]);
    }

    return [family, prefix, magnitude, pcs > 0 ? pcs : 999999999, name.toLowerCase()];
}

function sortPackingsSmallToHighJs(list) {
    return (list || []).slice().sort((a, b) => {
        const ka = buildPackSortKeyJs(a);
        const kb = buildPackSortKeyJs(b);
        for (let i = 0; i < 2; i++) {
            if (ka[i] < kb[i]) return -1;
            if (ka[i] > kb[i]) return 1;
        }
        if (ka[2] !== kb[2]) {
            if (!Number.isFinite(ka[2]) || !Number.isFinite(kb[2])) {
                return Number.isFinite(ka[2]) ? -1 : 1;
            }
            return kb[2] - ka[2]; // High-to-low size
        }
        if (ka[3] !== kb[3]) return ka[3] - kb[3];
        return String(a.name || '').localeCompare(String(b.name || ''), undefined, { numeric: true, sensitivity: 'base' });
    });
}

function sortShadesAlphaJs(list) {
    return (list || []).slice().sort((a, b) =>
        String(a.name || '').localeCompare(String(b.name || ''), undefined, { numeric: true, sensitivity: 'base' })
    );
}

$("document").ready(function(){
    $("#brand").change(function(){ 
        var bid = $(this).val();
        if (!bid) {
            $("#step1GroupSection").hide();
            $("#tableWrapperSection").hide();
            return;
        }

        var _token = $('meta[name="csrf-token"]').attr('content');
        $.ajax({
            type: 'POST',
            url: '../getmidcidbybid',
            data:{ bid: bid, _token: _token },
            success: function(response){
                let rawHtml = response.listdata; 
                $('#shadecardbycategoryselected').html(rawHtml);
                $("#maincategoryid").val(response.mid);
                $("#categoryid").val(response.cid);
                $("#maincategory_display").val(response.mid_name || 'Main Category #' + response.mid);
                $("#category_display").val(response.cid_name || 'Category #' + response.cid);

                // Store shades alphabetically & packings small-to-high
                categoryShades = sortShadesAlphaJs(response.shades || []);
                categoryPackings = sortPackingsSmallToHighJs(response.packings || []);
                currentCatalogueType = response.catalogue_type || 'paints';
                currentTemplateConfig = response.template_config || {};
                $("#catalogueTypeInput").val(currentCatalogueType);

                // Update Category Process banner
                const bannerEl = document.getElementById('selectedCategoryTemplateBanner');
                const badgeEl = document.getElementById('activeTemplateBadge');
                const hintEl = document.getElementById('activeTemplateHint');
                if (bannerEl && badgeEl && hintEl) {
                    badgeEl.textContent = currentTemplateConfig.label || 'Paints & Coatings';
                    hintEl.textContent = (currentCatalogueType === 'paints')
                        ? 'Shade Cards + Paint Pack Sizes (Group Matrix)'
                        : ((currentTemplateConfig.ui_labels && currentTemplateConfig.ui_labels.variant_section_title) || 'Category Sizes, Specs & Std. Pkg.');
                    bannerEl.style.display = 'block';
                }

                if (currentCatalogueType !== 'paints') {
                    $("#step1GroupSection").hide();
                    $("#tableWrapperSection").hide();
                    renderDynamicCategoryBuilder();
                    $("#categoryDynamicSection").show();
                } else {
                    $("#categoryDynamicSection").hide();
                    // Initialize Group 1: By default, pack sizes and color shades are UNCHECKED
                    step1Groups = [
                        {
                            id: 's1_grp_1',
                            name: 'Group 1',
                            enabled: true,
                            pack_ids: [],
                            shades: []
                        }
                    ];
                    activePickerGroupId = 's1_grp_1';

                    renderStep1Groups();
                    $("#step1GroupSection").show();
                    $("#tableWrapperSection").show();
                }
            }
        });
    });
});

function renderDynamicCategoryBuilder() {
    const cfg = currentTemplateConfig || {};
    const ui = cfg.ui_labels || {};

    const titleEl = document.getElementById('dynamicVariantSectionTitle');
    if (titleEl) titleEl.textContent = '2. ' + (ui.variant_section_title || 'Size & Std. Pkg. Matrix');
    if (document.getElementById('thSizeLabel')) document.getElementById('thSizeLabel').textContent = ui.size_label || 'Size (Inch)';
    if (document.getElementById('thSizeMmLabel')) document.getElementById('thSizeMmLabel').textContent = ui.size_mm_label || 'Size (mm)';
    if (document.getElementById('thSpecLabel')) document.getElementById('thSpecLabel').textContent = ui.spec_label || 'Series / Class';
    if (document.getElementById('thFinishLabel')) document.getElementById('thFinishLabel').textContent = ui.color_finish_label || 'Finish / Color';
    if (document.getElementById('thPcsLabel')) document.getElementById('thPcsLabel').textContent = ui.pcs_label || 'Std. Pkg. (Pcs)';
    if (document.getElementById('thCodeLabel')) document.getElementById('thCodeLabel').textContent = ui.code_label || 'Catalog Code';

    // Render Category Specification fields
    const specGrid = document.getElementById('dynamicSpecFieldsGrid');
    if (specGrid) {
        const fields = cfg.spec_fields || [];
        specGrid.innerHTML = fields.map(f => {
            const fid = 'spec_field_' + f.key;
            if (f.type === 'select' && Array.isArray(f.options) && f.options.length > 0) {
                return `
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold mb-1" for="${fid}">${escapeHtml(f.label)}</label>
                        <select class="form-select form-select-sm dynamic-spec-input" data-spec-key="${escapeHtml(f.key)}" id="${fid}">
                            <option value="">-- Select ${escapeHtml(f.label)} --</option>
                            ${f.options.map(opt => `<option value="${escapeHtml(opt)}">${escapeHtml(opt)}</option>`).join('')}
                        </select>
                    </div>
                `;
            }
            return `
                <div class="col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold mb-1" for="${fid}">${escapeHtml(f.label)}</label>
                    <input type="text" class="form-control form-control-sm dynamic-spec-input" data-spec-key="${escapeHtml(f.key)}" id="${fid}" placeholder="Enter ${escapeHtml(f.label)}">
                </div>
            `;
        }).join('');
    }

    // Render preset bulk group buttons
    const presetBar = document.getElementById('dynamicPresetButtonsBar');
    if (presetBar) {
        const groupsObj = cfg.preset_groups || {};
        presetBar.innerHTML = Object.keys(groupsObj).map(key => {
            const grp = groupsObj[key];
            return `<button type="button" class="btn btn-sm btn-outline-secondary fw-semibold" onclick="applyDynamicPresetGroup('${escapeHtml(key)}')">${escapeHtml(grp.label || key)}</button>`;
        }).join('');
    }

    // Render quick single-size pills
    const singleBar = document.getElementById('dynamicIndividualSizesBar');
    if (singleBar) {
        const items = cfg.individual_sizes || [];
        if (items.length === 0 && categoryPackings.length > 0) {
            singleBar.innerHTML = `<span class="small text-muted fw-semibold me-1 align-self-center">Quick Sizes:</span>` +
                categoryPackings.slice(0, 24).map(p =>
                    `<button type="button" class="btn btn-xs btn-light border py-0 px-2 small" onclick="addDynamicVariantPresetRow('${escapeHtml(p.name)}', '', ${parseInt(p.pcs || 1, 10)}, '')">+ ${escapeHtml(p.label || p.name)}</button>`
                ).join('');
        } else {
            singleBar.innerHTML = `<span class="small text-muted fw-semibold me-1 align-self-center">Quick Add Size:</span>` +
                items.map(it =>
                    `<button type="button" class="btn btn-xs btn-light border py-0 px-2 small" onclick="addDynamicVariantPresetRow('${escapeHtml(it.inch)}', '${escapeHtml(it.mm || '')}', ${parseInt(it.pcs || 1, 10)}, '')">+ ${escapeHtml(it.inch)}${it.mm ? ' (' + escapeHtml(it.mm) + ')' : ''}</button>`
                ).join('');
        }
    }

    // Seed 1 blank row by default if empty
    if (dynamicVariants.length === 0) {
        dynamicVariants = [{ inch: '', mm: '', spec: '', finish: '', pcs: 1, code: '' }];
    }
    renderDynamicVariantRows();
}

function applyDynamicPresetGroup(groupKey) {
    const groupsObj = (currentTemplateConfig && currentTemplateConfig.preset_groups) || {};
    const grp = groupsObj[groupKey];
    if (!grp || !Array.isArray(grp.items)) return;

    const finishDefault = document.getElementById('spec_field_finish_color')?.value || '';
    // Remove single initial blank row if untouched
    if (dynamicVariants.length === 1 && !dynamicVariants[0].inch && !dynamicVariants[0].mm) {
        dynamicVariants = [];
    }

    grp.items.forEach(item => {
        const exists = dynamicVariants.some(v =>
            String(v.inch || '').trim() === String(item.inch || '').trim() &&
            String(v.mm || '').trim() === String(item.mm || '').trim() &&
            String(v.spec || '').trim() === String(item.spec || '').trim()
        );
        if (!exists) {
            dynamicVariants.push({
                inch: item.inch || '',
                mm: item.mm || '',
                spec: item.spec || '',
                finish: finishDefault,
                pcs: parseInt(item.pcs || 1, 10) || 1,
                code: ''
            });
        }
    });
    renderDynamicVariantRows();
}

function addDynamicVariantPresetRow(inch, mm, pcs, spec) {
    const finishDefault = document.getElementById('spec_field_finish_color')?.value || '';
    if (dynamicVariants.length === 1 && !dynamicVariants[0].inch && !dynamicVariants[0].mm) {
        dynamicVariants = [];
    }
    dynamicVariants.push({
        inch: inch || '',
        mm: mm || '',
        spec: spec || '',
        finish: finishDefault,
        pcs: parseInt(pcs || 1, 10) || 1,
        code: ''
    });
    renderDynamicVariantRows();
}

function addDynamicVariantRow() {
    const finishDefault = document.getElementById('spec_field_finish_color')?.value || '';
    dynamicVariants.push({ inch: '', mm: '', spec: '', finish: finishDefault, pcs: 1, code: '' });
    renderDynamicVariantRows();
}

function removeDynamicVariantRow(idx) {
    if (dynamicVariants.length <= 1) {
        dynamicVariants = [{ inch: '', mm: '', spec: '', finish: '', pcs: 1, code: '' }];
    } else {
        dynamicVariants.splice(idx, 1);
    }
    renderDynamicVariantRows();
}

function clearDynamicVariantRows() {
    dynamicVariants = [{ inch: '', mm: '', spec: '', finish: '', pcs: 1, code: '' }];
    renderDynamicVariantRows();
}

function updateDynamicVariantField(idx, field, val) {
    if (dynamicVariants[idx]) {
        dynamicVariants[idx][field] = field === 'pcs' ? (parseInt(val, 10) || 1) : val;
    }
}

function renderDynamicVariantRows() {
    const tbody = document.getElementById('dynamicVariantTableBody');
    if (!tbody) return;

    const finishOptions = (currentTemplateConfig && Array.isArray(currentTemplateConfig.finish_options))
        ? currentTemplateConfig.finish_options
        : [];
    const finishListId = 'dynamicFinishDatalist';

    tbody.innerHTML = dynamicVariants.map((row, idx) => `
        <tr>
            <td class="text-center small text-muted">${idx + 1}</td>
            <td><input type="text" class="form-control form-control-sm" value="${escapeHtml(row.inch)}" placeholder="e.g. 1/2&quot;" oninput="updateDynamicVariantField(${idx}, 'inch', this.value)"></td>
            <td><input type="text" class="form-control form-control-sm" value="${escapeHtml(row.mm)}" placeholder="e.g. 15 mm" oninput="updateDynamicVariantField(${idx}, 'mm', this.value)"></td>
            <td><input type="text" class="form-control form-control-sm" value="${escapeHtml(row.spec)}" placeholder="e.g. SDR-11 (3m)" oninput="updateDynamicVariantField(${idx}, 'spec', this.value)"></td>
            <td>
                <input type="text" list="${finishListId}" class="form-control form-control-sm" value="${escapeHtml(row.finish)}" placeholder="Color/Finish" oninput="updateDynamicVariantField(${idx}, 'finish', this.value)">
            </td>
            <td><input type="number" min="1" class="form-control form-control-sm text-center" value="${parseInt(row.pcs || 1, 10)}" oninput="updateDynamicVariantField(${idx}, 'pcs', this.value)"></td>
            <td><input type="text" class="form-control form-control-sm" value="${escapeHtml(row.code)}" placeholder="Optional" oninput="updateDynamicVariantField(${idx}, 'code', this.value)"></td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeDynamicVariantRow(${idx})">&times;</button>
            </td>
        </tr>
    `).join('');

    let dl = document.getElementById(finishListId);
    if (!dl) {
        dl = document.createElement('datalist');
        dl.id = finishListId;
        tbody.parentElement.appendChild(dl);
    }
    dl.innerHTML = finishOptions.map(opt => `<option value="${escapeHtml(opt)}">`).join('');
}

// Helper: Get shades assigned to any group EXCEPT the given groupId
function getAssignedShadesAcrossGroups(excludeGroupId = null) {
    const assigned = new Map(); // shadeId => groupName
    step1Groups.forEach(g => {
        if (!excludeGroupId || g.id !== excludeGroupId) {
            (g.shades || []).forEach(sid => {
                assigned.set(parseInt(sid), g.name);
            });
        }
    });
    return assigned;
}

// "Create Group" action
function addNewGroupStep1() {
    const newId = 's1_grp_' + Date.now();
    const newName = 'Group ' + (step1Groups.length + 1);

    // Default unchecked sizes & shades for newly created group
    step1Groups.push({
        id: newId,
        name: newName,
        enabled: true,
        pack_ids: [],
        shades: []
    });

    activePickerGroupId = newId; // Open the shade picker for this newly created group
    renderStep1Groups();
}

function removeStep1Group(groupId) {
    if (step1Groups.length <= 1) {
        alert('At least one group must exist.');
        return;
    }
    const target = step1Groups.find(g => g.id === groupId);
    if (!target) return;

    if (!confirm(`Are you sure you want to remove '${target.name}'?`)) return;

    step1Groups = step1Groups.filter(g => g.id !== groupId);
    if (activePickerGroupId === groupId) activePickerGroupId = null;
    renderStep1Groups();
}

function updateStep1GroupName(groupId, nameVal) {
    const grp = step1Groups.find(g => g.id === groupId);
    if (grp) {
        grp.name = nameVal.trim() || 'Untitled Group';
    }
}

function toggleStep1GroupEnabled(groupId, isEnabled) {
    const grp = step1Groups.find(g => g.id === groupId);
    if (grp) {
        grp.enabled = isEnabled;
    }
}

function toggleStep1Pack(groupId, packId, isChecked) {
    packId = parseInt(packId);
    const grp = step1Groups.find(g => g.id === groupId);
    if (!grp) return;

    if (isChecked) {
        if (!grp.pack_ids.includes(packId)) grp.pack_ids.push(packId);
    } else {
        grp.pack_ids = grp.pack_ids.filter(pid => pid !== packId);
    }
}

function selectAllPacksForGroup(groupId) {
    const grp = step1Groups.find(g => g.id === groupId);
    if (grp) {
        grp.pack_ids = categoryPackings.map(p => p.id);
        renderStep1Groups();
    }
}

function clearAllPacksForGroup(groupId) {
    const grp = step1Groups.find(g => g.id === groupId);
    if (grp) {
        grp.pack_ids = [];
        renderStep1Groups();
    }
}

function openQuickCreateSizeModal(groupId) {
    document.getElementById('quickSizeTargetGroupId').value = groupId || '';
    document.getElementById('quickSizeName').value = '';
    document.getElementById('quickSizePcs').value = '1';
    const err = document.getElementById('quickSizeError');
    if (err) { err.textContent = ''; err.classList.add('d-none'); }
    const el = document.getElementById('quickCreateSizeModal');
    if (window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(el).show();
    } else if (window.jQuery) {
        window.jQuery(el).modal('show');
    }
}

function saveQuickSizeStep1() {
    const nameInput = document.getElementById('quickSizeName');
    const pcsInput = document.getElementById('quickSizePcs');
    const errEl = document.getElementById('quickSizeError');
    const btn = document.getElementById('quickSizeSaveBtn');
    const targetGroupId = document.getElementById('quickSizeTargetGroupId').value;

    const name = (nameInput.value || '').trim();
    const pcs = parseInt(pcsInput.value || '1', 10) || 1;
    if (!name) {
        errEl.textContent = 'Please enter a size name.';
        errEl.classList.remove('d-none');
        return;
    }

    btn.disabled = true;
    const origText = btn.textContent;
    btn.textContent = 'Saving...';

    const token = $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}';
    fetch('{{ route('seller.boxpacking.quick-create') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': token
        },
        body: JSON.stringify({
            name: name,
            pcs: pcs,
            maincategory_id: $('#maincategoryid').val() || 0
        })
    })
    .then(r => r.json())
    .then(res => {
        btn.disabled = false;
        btn.textContent = origText;
        if (res && res.status && res.packing) {
            const exists = categoryPackings.some(p => parseInt(p.id, 10) === parseInt(res.packing.id, 10));
            if (!exists) {
                categoryPackings.push({ id: parseInt(res.packing.id, 10), name: res.packing.name, pcs: res.packing.pcs, label: res.packing.label || res.packing.name });
                categoryPackings = sortPackingsSmallToHighJs(categoryPackings);
            }
            const grp = step1Groups.find(g => g.id === targetGroupId);
            if (grp && !grp.pack_ids.includes(parseInt(res.packing.id, 10))) {
                grp.pack_ids.push(parseInt(res.packing.id, 10));
            }
            renderStep1Groups();
            const el = document.getElementById('quickCreateSizeModal');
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
        errEl.textContent = 'Error connecting to server.';
        errEl.classList.remove('d-none');
    });
}

function toggleShadePicker(groupId) {
    activePickerGroupId = (activePickerGroupId === groupId ? null : groupId);
    renderStep1Groups();
}

function addShadeToGroup(groupId, shadeId) {
    shadeId = parseInt(shadeId);
    const grp = step1Groups.find(g => g.id === groupId);
    if (!grp) return;

    // Remove from any other group first (strict non-repetition)
    step1Groups.forEach(g => {
        if (g.id !== groupId) {
            g.shades = g.shades.filter(sid => parseInt(sid) !== shadeId);
        }
    });

    if (!grp.shades.includes(shadeId)) {
        grp.shades.push(shadeId);
    }
    renderStep1Groups();
}

function removeShadeFromGroup(groupId, shadeId) {
    shadeId = parseInt(shadeId);
    const grp = step1Groups.find(g => g.id === groupId);
    if (!grp) return;

    grp.shades = grp.shades.filter(sid => parseInt(sid) !== shadeId);
    renderStep1Groups();
}

function selectAllAvailableShadesForGroup(groupId) {
    const grp = step1Groups.find(g => g.id === groupId);
    if (!grp) return;

    const assignedToOthers = getAssignedShadesAcrossGroups(groupId);
    const available = categoryShades.filter(s => !assignedToOthers.has(s.id)).map(s => s.id);
    grp.shades = available;
    renderStep1Groups();
}

function clearAllShadesForGroup(groupId) {
    const grp = step1Groups.find(g => g.id === groupId);
    if (grp) {
        grp.shades = [];
        renderStep1Groups();
    }
}

function filterPickerShades(groupId, query) {
    const q = (query || '').toLowerCase().trim();
    const container = document.getElementById('picker_chips_' + groupId);
    if (!container) return;

    const chips = container.querySelectorAll('[data-shade-name]');
    chips.forEach(chip => {
        const name = chip.getAttribute('data-shade-name') || '';
        chip.style.display = (!q || name.includes(q)) ? 'inline-flex' : 'none';
    });
}

// Render Step 1 Group Cards
function renderStep1Groups() {
    const container = document.getElementById('step1GroupsContainer');
    if (!container) return;

    let html = '';

    step1Groups.forEach((group, gIdx) => {
        const assignedToOthers = getAssignedShadesAcrossGroups(group.id);

        // ONLY shades NOT in any other group are available to pick!
        const availableShades = categoryShades.filter(s => !assignedToOthers.has(s.id) && !group.shades.includes(s.id));

        // Shades included in this group
        const includedShades = categoryShades.filter(s => group.shades.includes(s.id));

        html += `
        <div class="card border step1-group-card mb-3 shadow-sm" id="card_${group.id}">
            <div class="card-header bg-white py-2 px-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="form-check me-2">
                        <input class="form-check-input" type="checkbox" id="chk_enabled_${group.id}" 
                            ${group.enabled ? 'checked' : ''} onchange="toggleStep1GroupEnabled('${group.id}', this.checked)">
                        <label class="form-check-label fw-bold text-dark small" for="chk_enabled_${group.id}">
                            Proceed with this Group
                        </label>
                    </div>

                    <span class="badge bg-primary px-2 py-1 fs-7">#${gIdx + 1}</span>

                    <div class="input-group input-group-sm" style="max-width: 260px;">
                        <span class="input-group-text fw-bold bg-light">Group Name:</span>
                        <input type="text" class="form-control fw-bold text-dark" value="${escapeHtml(group.name)}" 
                            placeholder="e.g. Gr-0 Whites, Gr-1 Deep..." onchange="updateStep1GroupName('${group.id}', this.value)" required>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-light text-dark border small">
                        ${group.shades.length} Shades &bull; ${group.pack_ids.length} Pack Sizes
                    </span>
                    ${step1Groups.length > 1 ? `
                        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="removeStep1Group('${group.id}')" title="Delete Group">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    ` : ''}
                </div>
            </div>

            <div class="card-body p-3">
                <!-- 1. Checkmark Pack Sizes for this Group (Unchecked by default) -->
                <div class="mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-1">
                        <label class="small fw-bold text-dark mb-0">
                            <i class="fa-solid fa-box text-secondary me-1"></i>Select Pack Sizes for this Group:
                        </label>
                        <div>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none me-2" onclick="selectAllPacksForGroup('${group.id}')">Select All</button>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-danger me-2" onclick="clearAllPacksForGroup('${group.id}')">Clear</button>
                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size:0.75rem;" onclick="openQuickCreateSizeModal('${group.id}')">
                                <i class="fa-solid fa-plus me-1"></i>New Size
                            </button>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 p-2 bg-light rounded border">
                        ${categoryPackings.map(p => `
                            <div class="form-check form-check-inline mb-0">
                                <input class="form-check-input" type="checkbox" id="pack_${group.id}_${p.id}" 
                                    value="${p.id}" ${group.pack_ids.includes(p.id) ? 'checked' : ''} 
                                    onchange="toggleStep1Pack('${group.id}', ${p.id}, this.checked)">
                                <label class="form-check-label small fw-semibold" for="pack_${group.id}_${p.id}">
                                    ${escapeHtml(p.label || p.name)}
                                </label>
                            </div>
                        `).join('')}
                    </div>
                </div>

                <!-- 2. Color Shades in this Group: ONLY SHOWS INCLUDED SHADES -->
                <div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                        <label class="small fw-bold text-dark mb-0">
                            <i class="fa-solid fa-palette text-primary me-1"></i>Included Color Shades in ${escapeHtml(group.name)} (${group.shades.length}):
                        </label>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 0.78rem;" 
                                onclick="toggleShadePicker('${group.id}')">
                                <i class="fa-solid fa-plus me-1"></i> Add / Pick Shades (${availableShades.length} Available)
                            </button>
                            ${group.shades.length > 0 ? `
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-danger" style="font-size: 0.78rem;" 
                                    onclick="clearAllShadesForGroup('${group.id}')">Remove All</button>
                            ` : ''}
                        </div>
                    </div>

                    <!-- List of Included Shades Only (Does not show unincluded shades) -->
                    <div class="p-2 bg-white rounded border mb-2" style="min-height: 48px;">
                        ${includedShades.length === 0 ? `
                            <div class="text-muted small fst-italic py-2 text-center">
                                No color shades included yet. Click <strong>"+ Add / Pick Shades"</strong> to select shades for ${escapeHtml(group.name)}.
                            </div>
                        ` : `
                            <div class="d-flex flex-wrap gap-1 align-items-center">
                                ${includedShades.map(s => `
                                    <span class="shade-pill d-inline-flex align-items-center bg-light border rounded-pill px-2 py-1 shadow-sm small">
                                        <span class="dot rounded-circle me-1" style="width: 12px; height: 12px; background-color: ${s.hexcode}; display: inline-block; border: 1px solid rgba(0,0,0,0.15);"></span>
                                        <span class="fw-semibold text-dark me-1">${escapeHtml(s.name)}</span>
                                        <button type="button" class="btn-close" style="font-size: 0.65rem;" onclick="removeShadeFromGroup('${group.id}', ${s.id})" title="Remove from group"></button>
                                    </span>
                                `).join('')}
                            </div>
                        `}
                    </div>

                    <!-- Expandable Shade Picker: ONLY SHOWS SHADES NOT IN ANY OTHER GROUP -->
                    <div id="picker_${group.id}" class="shade-picker-box p-3 bg-light rounded border mb-2" style="${activePickerGroupId === group.id ? 'display:block;' : 'display:none;'}">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom">
                            <div class="small fw-bold text-dark">
                                Select Available Shades for ${escapeHtml(group.name)}:
                                <span class="badge bg-secondary ms-1">${availableShades.length} Available</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <input type="text" class="form-control form-control-sm" placeholder="Search available shades..." 
                                    style="max-width: 180px;" oninput="filterPickerShades('${group.id}', this.value)">
                                ${availableShades.length > 0 ? `
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="selectAllAvailableShadesForGroup('${group.id}')">Add All Available</button>
                                ` : ''}
                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="toggleShadePicker('${group.id}')">Close</button>
                            </div>
                        </div>

                        ${availableShades.length === 0 ? `
                            <div class="text-muted small fst-italic py-2 text-center">
                                All category shades are already assigned to other groups. Remove shades from other groups to make them available here.
                            </div>
                        ` : `
                            <div class="d-flex flex-wrap gap-1" id="picker_chips_${group.id}" style="max-height: 200px; overflow-y: auto;">
                                ${availableShades.map(s => `
                                    <label class="shade-check-chip cursor-pointer" data-shade-name="${escapeHtml(s.name).toLowerCase()}">
                                        <input type="checkbox" class="form-check-input me-1" value="${s.id}" 
                                            onchange="addShadeToGroup('${group.id}', ${s.id})">
                                        <span class="dot" style="background-color: ${s.hexcode};"></span>
                                        <span>${escapeHtml(s.name)}</span>
                                    </label>
                                `).join('')}
                            </div>
                        `}
                    </div>
                </div>
            </div>
        </div>
        `;
    });

    container.innerHTML = html;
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

// Validate and populate on submit
function validateStep1Form(event) {
    if (currentCatalogueType !== 'paints') {
        const specsObj = {};
        document.querySelectorAll('.dynamic-spec-input').forEach(el => {
            const key = el.getAttribute('data-spec-key');
            const val = (el.value || '').trim();
            if (key && val) {
                specsObj[key] = val;
            }
        });

        const validRows = dynamicVariants
            .map(r => ({
                inch: String(r.inch || '').trim(),
                mm: String(r.mm || '').trim(),
                spec: String(r.spec || '').trim(),
                finish: String(r.finish || '').trim(),
                pcs: Math.max(1, parseInt(r.pcs || 1, 10) || 1),
                code: String(r.code || '').trim()
            }))
            .filter(r => r.inch !== '' || r.mm !== '');

        if (validRows.length === 0) {
            alert('Please add at least one size / variant row (Inch or mm).');
            return false;
        }

        document.getElementById('categorySpecificationsJsonInput').value = JSON.stringify(specsObj);
        document.getElementById('categoryVariantsJsonInput').value = JSON.stringify(validRows);
        document.getElementById('selectedGroupsJsonInput').value = '';
        document.getElementById('hiddenAttributesContainer').innerHTML = '';
        return true;
    }

    const enabledGroups = step1Groups.filter(g => g.enabled);

    if (enabledGroups.length === 0) {
        alert('Please checkmark at least one group to proceed.');
        return false;
    }

    let hasEmptyGroup = false;
    let emptyGroupName = '';

    enabledGroups.forEach(grp => {
        if (grp.shades.length === 0) {
            hasEmptyGroup = true;
            emptyGroupName = `${grp.name} has no color shades selected. Please add at least one shade.`;
        }
        if (grp.pack_ids.length === 0) {
            hasEmptyGroup = true;
            emptyGroupName = `${grp.name} has no pack sizes selected. Please select at least one pack size.`;
        }
    });

    if (hasEmptyGroup) {
        alert(emptyGroupName);
        return false;
    }

    // Serialize groups into JSON
    const cleanGroups = enabledGroups.map(g => ({
        id: g.id,
        name: g.name,
        shades: g.shades,
        pack_ids: g.pack_ids
    }));

    document.getElementById('selectedGroupsJsonInput').value = JSON.stringify(cleanGroups);

    // Populate attributes[] container
    const attrContainer = document.getElementById('hiddenAttributesContainer');
    attrContainer.innerHTML = '';

    enabledGroups.forEach(g => {
        g.shades.forEach(shadeId => {
            g.pack_ids.forEach(packId => {
                attrContainer.innerHTML += `
                    <input type="hidden" name="attributes[]" value="${packId}-&-${shadeId}">
                `;
            });
        });
    });

    return true;
}
</script>
@endsection
