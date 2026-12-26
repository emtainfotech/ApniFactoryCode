@extends('layout')
@section('title',$title)
@section('content')
@php
    $effectiveCommission = isset($commissionRate) ? (float)$commissionRate : 0.00;
    $defaultTax = isset($detail->tax) ? (float)$detail->tax : 18.00;
    $groupsList = $shadeGroups ?? [];
    $resolvedCatType = $catalogueType ?? 'paints';
    $resolvedTemplateCfg = $templateConfig ?? \App\Services\CategoryTemplateService::getTemplateConfig($resolvedCatType);
    $resolvedSpecs = is_array($categorySpecifications ?? null) ? $categorySpecifications : [];
    $isNonPaintProduct = ($resolvedCatType !== 'paints');

    // Find all assigned shade IDs across all groups to prevent duplicates
    $allAssignedShadeIds = [];
    foreach ($groupsList as $grp) {
        foreach ((array)($grp['shades'] ?? []) as $sid) {
            $allAssignedShadeIds[] = (int)$sid;
        }
    }
    $allAssignedShadeIds = array_unique($allAssignedShadeIds);

    // Unassigned shades in this product's category
    $unassignedCategoryShades = $shadecard->filter(function($colr) use ($allAssignedShadeIds) {
        return !in_array((int)$colr->id, $allAssignedShadeIds);
    });

    // Available pack sizes for this product
    $distinctPackIds = !empty($distinctPackIds) ? $distinctPackIds : (!empty($attributelist) ? $attributelist->pluck('quantity')->unique()->filter()->values()->all() : []);
    if (empty($distinctPackIds) && !empty($boxPackings)) {
        $distinctPackIds = $boxPackings->pluck('id')->take(6)->all();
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
    .shade-pill .remove-shade-btn {
        background: none;
        border: none;
        color: #dc3545;
        font-weight: bold;
        padding: 0 0 0 5px;
        line-height: 1;
        cursor: pointer;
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
                        <li class="breadcrumb-item active" aria-current="page">{{$title}}</li>
                    </ol>
                </nav>
            </div>
            <div class="ms-auto d-flex gap-2">
                <a href="{{ route('seller.paint-pricing.index', ['product_id' => $detail->id]) }}" class="btn btn-outline-primary btn-sm shadow-sm">
                    <i class="fa-solid fa-paint-roller me-1"></i> Smart Paint Pricing
                </a>
            </div>
        </div>
        <!--end breadcrumb-->

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <div>
                        <h5 class="card-title mb-1 fw-bold text-dark">Edit Product Details</h5>
                        <p class="text-muted small mb-0">Update core product specifications, branding, category and images.</p>
                    </div>
                    <div>
                        <span class="badge {{ $detail->approval_status === 'approved' ? 'bg-success' : 'bg-warning text-dark' }} px-3 py-2 rounded-pill">
                            Status: {{ ucfirst(str_replace('_', ' ', $detail->approval_status ?? 'draft')) }}
                        </span>
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success border-0 bg-light-success text-success alert-dismissible fade show mb-3" role="alert">
                        <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                
                @if(session('error'))
                    <div class="alert alert-danger border-0 bg-light-danger text-danger alert-dismissible fade show mb-3" role="alert">
                        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <form method="post" enctype='multipart/form-data'>
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Product Name</label>
                            <input type="text" class="form-control" name="name" value="{{$detail->name}}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Product Brand</label>
                            <select class="form-select" name="brand">
                                @foreach(Helper::getbrand() as $bid)
                                    <option value="{{$bid->id}}" {{ $detail->brand_id == $bid->id ? 'selected' : '' }}>{{$bid->name}}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Main Category</label>
                            <select class="form-select" id="maincategoryforajaxforproduct" name="maincategory">
                                @foreach(Helper::getmaincat() as $mid)
                                    <option value="{{$mid->id}}" {{ $detail->maincategory_id == $mid->id ? 'selected' : '' }}>{{$mid->name}}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Category</label>
                            <select class="form-select" id="subcatforajax" name="category">
                                @php
                                    $catsForMain = Helper::getcatbymid($detail->maincategory_id) ?: [];
                                @endphp
                                @if(!empty($catsForMain) && count($catsForMain) > 0)
                                    @foreach($catsForMain as $catItem)
                                        <option value="{{$catItem->id}}" {{ $detail->category_id == $catItem->id ? 'selected' : '' }}>{{$catItem->name}}</option>
                                    @endforeach
                                @else
                                    <option value="{{$detail->category_id}}">{{Helper::getcatname($detail->category_id)}}</option>
                                @endif
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Product Status</label>
                            <select class="form-select" name="status">
                                <option value="Active" {{ $detail->status == 'Active' || $detail->status == '1' ? 'selected' : '' }}>Active</option>
                                <option value="Deactive" {{ $detail->status == 'Deactive' || $detail->status == '0' ? 'selected' : '' }}>Deactive</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Product HSN Code</label>
                            <input type="text" class="form-control" name="hsncode" value="{{$detail->hsncode}}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tax Rate</label>
                            <input type="text" class="form-control" readonly value="{{ $detail->tax ?: 18 }}% (Default GST)" style="background: #f8f9fa;">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Product Description</label>
                            <div class="text-editor">
                                <textarea name="details" class="form-control" rows="4">{{$detail->description}}</textarea> 
                            </div>
                        </div>

                        <input type="hidden" name="catalogue_type" value="{{ $resolvedCatType }}">

                        <!-- Product Images -->
                        <div class="col-12">
                            <label class="form-label fw-semibold">Product Images</label>
                            <div id="existing-images-container" class="d-flex flex-wrap gap-3 mb-2">
                                @if(!empty($detail->multipleimages))
                                    @php
                                        $imgList = is_string($detail->multipleimages) ? (json_decode($detail->multipleimages, true) ?: []) : (is_array($detail->multipleimages) ? $detail->multipleimages : []);
                                    @endphp
                                    @foreach($imgList as $index => $dmtp)
                                        <div class="image-preview-card" style="position: relative; display: inline-block;">
                                            <input type="hidden" name="current_images[]" value="{{ $dmtp }}">
                                            <img src="{{ Helper::imageUrl($dmtp) }}" onerror="this.onerror=null;this.src='{{ asset('img/Apni-Factory-3.png') }}';" width="110px" height="110px" style="object-fit: cover; border: 1px solid #ddd; padding: 3px; border-radius: 6px;"/>
                                            <button type="button" class="btn btn-danger btn-sm" onclick="this.parentElement.remove()" style="position: absolute; top: -6px; right: -6px; border-radius: 50%; width: 22px; height: 22px; padding: 0; line-height: 20px; font-weight: bold;">
                                                &times;
                                            </button>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                            <div class="row g-2 mt-2">
                                <div class="col-md-6">
                                    <label for="new_images" class="form-label small text-muted">Add More Gallery Images (or Paste with Ctrl+V):</label>
                                    <div class="input-group input-group-sm">
                                        <input type="file" name="new_images[]" id="new_images" class="form-control form-control-sm" multiple accept="image/*">
                                        <button type="button" class="btn btn-outline-primary" onclick="editPasteClipboardImages('gallery')" title="Paste copied image into Gallery">
                                            <i class="fa-regular fa-paste me-1"></i> Paste Image
                                        </button>
                                    </div>
                                    <div id="editNewImagesPreview" class="d-flex flex-wrap gap-2 mt-2"></div>
                                    <small id="editPasteStatus" class="text-muted d-block mt-1">Supports Copy &amp; Paste (Ctrl+V) or Drag-Drop onto this box.</small>
                                </div>
                                <div class="col-md-6">
                                    <label for="home_image" class="form-label small text-muted">Custom Home Screen Display Image (Optional):</label>
                                    <div class="input-group input-group-sm">
                                        <input type="file" name="home_image" id="home_image" class="form-control form-control-sm" accept="image/*">
                                        <button type="button" class="btn btn-outline-primary" onclick="editPasteClipboardImages('home')" title="Paste copied image into Home Image">
                                            <i class="fa-regular fa-paste me-1"></i> Paste
                                        </button>
                                    </div>
                                    <div id="editHomePreviewWrap" class="mt-2 d-none align-items-center gap-2">
                                        <img id="editHomePreviewImg" src="" width="36" height="36" class="rounded border" style="object-fit: cover;">
                                        <span id="editHomePreviewName" class="small text-success fw-semibold"></span>
                                    </div>
                                    @if(!empty($detail->home_image))
                                        <div class="mt-1 d-flex align-items-center gap-2">
                                            <span class="small text-muted">Current Home Image:</span>
                                            <img src="{{ Helper::imageUrl($detail->home_image) }}" width="36" height="36" class="rounded border" style="object-fit: cover;">
                                        </div>
                                    @endif
                                </div>
                                <div class="col-12 mt-2">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="show_on_home" value="1" id="show_on_home" {{ ($detail->show_on_home ?? 1) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold text-dark small" for="show_on_home">
                                            <i class="fa-solid fa-house-chimney text-primary me-1"></i> Feature & display this product on Customer Mobile App Home Screen
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-primary px-4 fw-bold">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Update Product Info
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- SECTION 1: CATEGORY PRICING MATRIX (PIPES / PAINTS)      -->
        <!-- ======================================================== -->
        @if(!$isNonPaintProduct || !empty($groupsList))
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center pb-3 border-bottom mb-4">
                    <div>
                        <h5 class="card-title mb-1 fw-bold text-dark">
                            <i class="fa-solid fa-layer-group text-primary me-2"></i>{{ $isNonPaintProduct ? ($resolvedTemplateCfg['ui_labels']['variant_section_title'] ?? 'Category Pricing Matrix') : 'Shade Groups Pricing Matrix (Asian Paints Style)' }}
                        </h5>
                        <p class="text-muted small mb-0">
                            Color shades are organized into pricing groups (Gr-0, Gr-1, etc.). Enter Factory Price once per group; display prices calculate automatically directly below.
                        </p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" data-bs-toggle="collapse" data-bs-target="#newGroupCollapse" aria-expanded="false">
                            <i class="fa-solid fa-plus me-1"></i> Add New Shade Group
                        </button>
                    </div>
                </div>

                <!-- Collapse: Create New Shade Group -->
                <div class="collapse mb-4" id="newGroupCollapse">
                    <div class="card card-body bg-light border">
                        <h6 class="fw-bold mb-3 text-primary"><i class="fa-solid fa-folder-plus me-2"></i>Create New Shade Group</h6>
                        <form method="POST" action="{{ route('seller.product.create-shade-group', $detail->id) }}">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Group Name</label>
                                    <input type="text" name="group_name" class="form-control form-control-sm" placeholder="e.g. Gr-2 Accent, Metallic..." required>
                                </div>
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label small fw-bold mb-0">Select Pack Sizes for New Group:</label>
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size:0.75rem;" onclick="openEditQuickCreateSizeModal('new_group')">
                                            <i class="fa-solid fa-plus me-1"></i> Create New Size
                                        </button>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2 p-2 bg-white rounded border" id="newGroupPackCheckboxes">
                                        @foreach($boxPackings as $bp)
                                            @php $isInitChecked = in_array((int)$bp->id, array_map('intval', $distinctPackIds), true); @endphp
                                            <div class="form-check form-check-inline mb-0">
                                                <input class="form-check-input new-grp-pack-toggle" type="checkbox" value="{{ $bp->id }}" id="new_grp_pack_chk_{{ $bp->id }}" {{ $isInitChecked ? 'checked' : '' }} onchange="toggleNewGroupPackCol('{{ $bp->id }}', this.checked)">
                                                <label class="form-check-label small" for="new_grp_pack_chk_{{ $bp->id }}">{{ Helper::formatBoxPackingWithPcs($bp->name, $bp->pcs) }}</label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                        <label class="form-label small fw-bold mb-0">Assign Shades (Only unassigned shades shown):</label>
                                        @if($unassignedCategoryShades->count() > 0)
                                            <div class="input-group input-group-sm" style="max-width: 240px;">
                                                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                                                <input type="text" class="form-control form-control-sm" id="newGroupShadeSearch" placeholder="Search shades..." oninput="filterEditNewGroupShades(this.value)">
                                            </div>
                                        @endif
                                    </div>
                                    <div id="newGroupShadesContainer" class="d-flex flex-wrap gap-2 p-2 bg-white rounded border" style="max-height: 160px; overflow-y: auto;">
                                        @forelse($unassignedCategoryShades as $ushade)
                                            <div class="form-check form-check-inline mb-0 new-grp-shade-item" data-shade-name="{{ strtolower($ushade->name) }}">
                                                <input class="form-check-input" type="checkbox" name="shades[]" value="{{ $ushade->id }}" id="ushade_{{ $ushade->id }}">
                                                <label class="form-check-label small" for="ushade_{{ $ushade->id }}">
                                                    <span class="shade-dot" style="background-color: {{ $ushade->hexcode ?: '#6c757d' }};"></span>
                                                    {{ $ushade->name }}
                                                </label>
                                            </div>
                                        @empty
                                            <span class="text-muted small fst-italic">All category shades are already assigned to existing groups.</span>
                                        @endforelse
                                        <span id="newGroupShadeNoMatch" class="text-muted small fst-italic d-none">No shades match your search.</span>
                                    </div>
                                </div>

                                <!-- Pack Sizes Pricing Matrix for New Group -->
                                <div class="col-12">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <label class="form-label small fw-bold mb-0">Base Factory Prices for Pack Sizes:</label>
                                        <div class="d-flex flex-wrap align-items-center gap-2 bg-white px-2 py-1 rounded border">
                                            <input type="checkbox" class="btn-check" name="is_gst_included" value="1" id="new_grp_gst" autocomplete="off" onchange="toggleNewGroupGst(this.checked)">
                                            <label class="btn btn-sm btn-outline-warning text-dark fw-semibold py-0 px-2" for="new_grp_gst">
                                                <i class="fa-solid fa-percent me-1"></i>GST Included
                                            </label>
                                            <div id="new_grp_gst_rate_wrap" style="display: none; align-items: center; gap: 4px;">
                                                <label class="small text-muted mb-0 text-nowrap">GST %:</label>
                                                <div class="input-group input-group-sm" style="width: 86px;">
                                                    <input type="number" step="0.01" min="0" max="100" name="gst_rate" id="new_grp_gst_rate" class="form-control form-control-sm text-center fw-bold" value="{{ $detail->tax ?: 18 }}" placeholder="18" oninput="recalcNewGroupAll()">
                                                    <span class="input-group-text p-1">%</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered bg-white text-center mb-0" id="newGroupMatrixTable">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Tier</th>
                                                    @foreach($boxPackings as $bp)
                                                        @php $isInitCol = in_array((int)$bp->id, array_map('intval', $distinctPackIds), true); @endphp
                                                        <th class="new-grp-col-{{ $bp->id }}" style="{{ $isInitCol ? '' : 'display:none;' }}">
                                                            <div>{{ $bp->name }}</div>
                                                            @if(!empty($bp->pcs) && (int)$bp->pcs > 0)
                                                                <div class="small text-muted fw-normal" style="font-size: 10px;">({{ (int)$bp->pcs }} {{ (int)$bp->pcs === 1 ? 'pc' : 'pcs' }}/ box)</div>
                                                            @endif
                                                        </th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td class="text-start ps-2 fw-bold text-dark">Factory Price (₹)</td>
                                                    @foreach($boxPackings as $bp)
                                                        @php $isInitCol = in_array((int)$bp->id, array_map('intval', $distinctPackIds), true); @endphp
                                                        <td class="new-grp-col-{{ $bp->id }}" style="{{ $isInitCol ? '' : 'display:none;' }}">
                                                            <input type="number" step="0.01" min="0" name="packs[{{ $bp->id }}][seller_price]" id="new_grp_fact_{{ $bp->id }}" oninput="calcNewGroupDisplayPrice('{{ $bp->id }}')" class="form-control form-control-sm text-end new-grp-fact-input" data-pack-id="{{ $bp->id }}" placeholder="0.00" {{ $isInitCol ? '' : 'disabled' }}>
                                                            <div class="small text-success mt-1" id="new_grp_exgst_{{ $bp->id }}" style="font-size:10px;"></div>
                                                        </td>
                                                    @endforeach
                                                </tr>
                                                <tr>
                                                    <td class="text-start ps-2 fw-bold text-primary">
                                                        Display Price (₹)
                                                        <div class="small text-muted fw-normal" style="font-size: 10px;">(Locked)</div>
                                                    </td>
                                                    @foreach($boxPackings as $bp)
                                                        @php $isInitCol = in_array((int)$bp->id, array_map('intval', $distinctPackIds), true); @endphp
                                                        <td class="new-grp-col-{{ $bp->id }}" style="{{ $isInitCol ? '' : 'display:none;' }}">
                                                            <input type="number" step="0.01" min="0" name="packs[{{ $bp->id }}][price]" id="new_grp_disp_{{ $bp->id }}" class="form-control form-control-sm text-end text-primary fw-bold" placeholder="Auto" readonly tabindex="-1" style="background-color: #e9ecef !important; cursor: not-allowed; color: #495057 !important;" {{ $isInitCol ? '' : 'disabled' }}>
                                                        </td>
                                                    @endforeach
                                                </tr>
                                                <tr>
                                                    <td class="text-start ps-2 text-muted">MRP (₹)</td>
                                                    @foreach($boxPackings as $bp)
                                                        @php $isInitCol = in_array((int)$bp->id, array_map('intval', $distinctPackIds), true); @endphp
                                                        <td class="new-grp-col-{{ $bp->id }}" style="{{ $isInitCol ? '' : 'display:none;' }}">
                                                            <input type="number" step="0.01" min="0" name="packs[{{ $bp->id }}][mrp]" id="new_grp_mrp_{{ $bp->id }}" class="form-control form-control-sm text-end text-muted" placeholder="Optional" {{ $isInitCol ? '' : 'disabled' }}>
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="col-12 text-end">
                                    <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold">
                                        <i class="fa-solid fa-floppy-disk me-1"></i> Save
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Existing Groups Loop -->
                @forelse($groupsList as $gIdx => $group)
                    @php
                        $groupId = $group['group_id'] ?? ('group_' . ($gIdx + 1));
                        $groupName = $group['name'] ?? ('Group ' . ($gIdx + 1));
                        $isGst = !empty($group['is_gst_included']) && ($group['is_gst_included'] === 1 || $group['is_gst_included'] === '1' || $group['is_gst_included'] === true);
                        $gstRate = !empty($group['gst_rate']) ? (float)$group['gst_rate'] : $defaultTax;
                        $shadesInfo = $group['shades_info'] ?? [];
                        $groupShadeIds = (array)($group['shades'] ?? []);
                        $packs = $group['packs'] ?? [];

                        // Pack IDs present in this group or product
                        $groupPackIds = array_keys($packs);
                        if (empty($groupPackIds)) {
                            $groupPackIds = $distinctPackIds;
                        }
                    @endphp

                    <div class="card border group-card mb-4 shadow-sm" id="edit_group_card_{{ $groupId }}">
                        <form method="POST" action="{{ route('seller.product.update-group-pricing', $detail->id) }}">
                            @csrf
                            <input type="hidden" name="group_id" value="{{ $groupId }}">

                            <div class="card-header bg-white py-3 border-bottom">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-primary px-2 py-1 fs-6">
                                            #{{ $gIdx + 1 }}
                                        </span>
                                        <div class="input-group input-group-sm" style="max-width: 300px;">
                                            <span class="input-group-text fw-bold bg-light">Group:</span>
                                            <input type="text" name="group_name" class="form-control fw-bold text-dark" value="{{ $groupName }}" required>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" onclick="openAddGroupSizeModal('{{ $groupId }}', '{{ addslashes($groupName) }}', @json(array_map('intval', $groupPackIds)))">
                                            <i class="fa-solid fa-plus me-1"></i> Add Size
                                        </button>

                                        <button type="submit" class="btn btn-success btn-sm px-3 fw-bold shadow-sm">
                                            <i class="fa-solid fa-check me-1"></i> Update Group Pricing
                                        </button>
                                    </div>
                                </div>

                                <!-- Assigned Shades Chips & Add Shade Dropdown -->
                                <div class="mt-3 pt-2 border-top">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <div class="small fw-bold text-secondary">
                                            <i class="fa-solid fa-palette me-1 text-primary"></i> Assigned Shades ({{ count($shadesInfo) }}):
                                        </div>

                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            @if(count($shadesInfo) > 0)
                                                <div class="input-group input-group-sm" style="width: 190px;">
                                                    <span class="input-group-text bg-white px-2"><i class="fa-solid fa-magnifying-glass text-muted" style="font-size: 11px;"></i></span>
                                                    <input type="text" class="form-control form-control-sm" placeholder="Search shades..." oninput="filterGroupAssignedShades('{{ $groupId }}', this.value)">
                                                </div>
                                            @endif

                                            <!-- Add Shade to this Group Dropdown -->
                                            @if($unassignedCategoryShades->count() > 0)
                                                <div class="dropdown">
                                                    <button class="btn btn-outline-primary btn-sm dropdown-toggle py-0 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.78rem;">
                                                        <i class="fa-solid fa-plus me-1"></i> Add Shade ({{ $unassignedCategoryShades->count() }} Available)
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end shadow p-0" style="max-height: 270px; overflow-y: auto; min-width: 240px;">
                                                        <li class="sticky-top bg-white p-2 border-bottom">
                                                            <input type="text" class="form-control form-control-sm" placeholder="Search available shade..." onclick="event.stopPropagation()" oninput="filterDropdownShades(this)">
                                                        </li>
                                                        <li><h6 class="dropdown-header py-1">Select shade to assign to {{ $groupName }}</h6></li>
                                                        @foreach($unassignedCategoryShades as $availShade)
                                                            <li data-shade-name="{{ strtolower($availShade->name) }}">
                                                                <a class="dropdown-item d-flex align-items-center small py-1" href="javascript:;" onclick="submitAddShade('{{ $detail->id }}', '{{ $groupName }}', '{{ $availShade->id }}')">
                                                                    <span class="shade-dot" style="background-color: {{ $availShade->hexcode ?: '#6c757d' }};"></span>
                                                                    {{ $availShade->name }}
                                                                </a>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @else
                                                <span class="badge bg-light text-muted border" style="font-size: 0.72rem;">All category shades assigned</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="d-flex flex-wrap align-items-center" id="assigned_shades_wrap_{{ $groupId }}">
                                        @forelse($shadesInfo as $sInfo)
                                            <span class="shade-pill" data-shade-name="{{ strtolower($sInfo['name'] ?? '') }}">
                                                <span class="shade-dot" style="background-color: {{ $sInfo['hexcode'] ?? '#6c757d' }};"></span>
                                                {{ $sInfo['name'] ?? 'Shade #' . $sInfo['id'] }}
                                                <button type="button" class="remove-shade-btn" onclick="submitRemoveShade('{{ $detail->id }}', '{{ $groupName }}', '{{ $sInfo['id'] }}')" title="Remove shade from group">&times;</button>
                                            </span>
                                        @empty
                                            <span class="text-danger small fst-italic py-1">No shades assigned to this group.</span>
                                        @endforelse
                                    </div>
                                </div>
                            </div>

                            <!-- Asian Paints Rate Matrix Table -->
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle mb-0 text-center" style="width: 100%;">
                                        <thead class="table-dark">
                                            <tr>
                                                <th style="width: 200px; text-align: left;" class="ps-3">Pricing Tier</th>
                                                @foreach($groupPackIds as $pid)
                                                    @php
                                                        $packName = Helper::getboxpackingnamebyid($pid);
                                                        $packPcs = Helper::getboxpackingpcsbyid($pid);
                                                        $packFullLabel = Helper::getboxpackinglabelbyid($pid);
                                                    @endphp
                                                    <th style="min-width: 145px;">
                                                        <div class="fw-bold">{{ $packName }}</div>
                                                        @if($packPcs)
                                                            <div class="text-white-50 fw-normal mb-1" style="font-size: 11px;">({{ $packPcs }} {{ $packPcs === 1 ? 'pc' : 'pcs' }}/ box)</div>
                                                        @endif
                                                        <div class="d-flex justify-content-center align-items-center gap-1 mt-1">
                                                            <button type="button" class="btn btn-sm btn-outline-light py-0 px-2" style="font-size: 11px; line-height: 1.5;" onclick="openEditGroupSizeModal('{{ $groupId }}', '{{ addslashes($groupName) }}', '{{ $pid }}', '{{ addslashes($packFullLabel ?: $packName) }}', @json(array_map('intval', $groupPackIds)))" title="Edit / change pack size">
                                                                <i class="fa-solid fa-pen me-1" style="font-size: 10px;"></i>Edit Size
                                                            </button>
                                                            @if(count($groupPackIds) > 1)
                                                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 11px; line-height: 1.5;" onclick="submitRemoveGroupSize('{{ $groupId }}', '{{ addslashes($groupName) }}', '{{ $pid }}', '{{ addslashes($packFullLabel ?: $packName) }}')" title="Remove size from group">&times;</button>
                                                            @endif
                                                        </div>
                                                    </th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- ROW 1: Factory Price (₹) -->
                                            <tr class="table-light">
                                                <td class="text-start ps-3 fw-bold text-dark">
                                                    <span class="badge bg-secondary me-1 tier-badge">1. Factory Price</span>
                                                    <div class="small text-muted fw-normal">Amount seller receives</div>
                                                    <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                                                        <input type="checkbox" class="btn-check" name="is_gst_included" value="1" id="edit_gst_{{ $groupId }}" autocomplete="off" {{ $isGst ? 'checked' : '' }} onchange="toggleEditGroupGst('{{ $groupId }}', this.checked)">
                                                        <label class="btn btn-sm btn-outline-warning text-dark fw-semibold py-0 px-2" for="edit_gst_{{ $groupId }}" style="font-size: 11px;">
                                                            <i class="fa-solid fa-percent me-1"></i>GST Included
                                                        </label>
                                                        <div id="edit_gst_rate_{{ $groupId }}" style="{{ $isGst ? 'display: inline-flex;' : 'display: none;' }} align-items: center; gap: 3px;">
                                                            <div class="input-group input-group-sm" style="width: 78px;">
                                                                <input type="number" step="0.01" min="0" max="100" name="gst_rate" id="edit_gst_rate_input_{{ $groupId }}" class="form-control form-control-sm text-center fw-bold px-1" style="font-size: 11px;" value="{{ $gstRate }}" oninput="recalcEditGroupAll('{{ $groupId }}')">
                                                                <span class="input-group-text p-1" style="font-size: 10px;">%</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                @foreach($groupPackIds as $pid)
                                                    @php
                                                        $pData = $packs[$pid] ?? [];
                                                        $sellerP = isset($pData['seller_price']) ? $pData['seller_price'] : ($pData['price'] ?? '');
                                                        $exGstInit = ($isGst && is_numeric($sellerP) && (float)$sellerP > 0 && $gstRate > 0)
                                                            ? number_format((float)$sellerP / (1 + ($gstRate / 100)), 2, '.', '')
                                                            : '';
                                                    @endphp
                                                    <td>
                                                        <div class="input-group input-group-sm">
                                                            <span class="input-group-text">₹</span>
                                                            <input type="number" step="0.01" min="0" 
                                                                name="packs[{{ $pid }}][seller_price]" 
                                                                id="fact_edit_{{ $groupId }}_{{ $pid }}"
                                                                data-edit-pack-for="{{ $groupId }}"
                                                                data-pack-id="{{ $pid }}"
                                                                class="form-control form-control-sm text-end fw-semibold" 
                                                                value="{{ $sellerP }}" 
                                                                oninput="calcEditDisplayPrice('{{ $groupId }}', '{{ $pid }}')" 
                                                                placeholder="0.00" required>
                                                        </div>
                                                        <div class="small text-success fw-semibold mt-1" id="exgst_edit_{{ $groupId }}_{{ $pid }}" style="font-size: 11px;">{{ $exGstInit ? 'Ex-GST: ₹' . $exGstInit : '' }}</div>
                                                    </td>
                                                @endforeach
                                            </tr>

                                            <!-- ROW 2: Display Price (Auto-calculated, Placed JUST BELOW Factory Price - Locked/Blocked from Manual Edit) -->
                                            <tr style="background-color: #f0f7ff;">
                                                <td class="text-start ps-3 fw-bold text-primary">
                                                    <span class="badge bg-primary me-1 tier-badge">2. Display Price</span>
                                                    <div class="small text-muted fw-normal">Auto-Calculated (Locked)</div>
                                                </td>
                                                @foreach($groupPackIds as $pid)
                                                    @php
                                                        $pData = $packs[$pid] ?? [];
                                                        $dispP = isset($pData['price']) ? $pData['price'] : '';
                                                    @endphp
                                                    <td>
                                                        <div class="input-group input-group-sm">
                                                            <span class="input-group-text bg-light-primary text-primary fw-bold">₹</span>
                                                            <input type="number" step="0.01" min="0" 
                                                                name="packs[{{ $pid }}][price]" 
                                                                id="disp_edit_{{ $groupId }}_{{ $pid }}"
                                                                class="form-control form-control-sm text-end fw-bold text-primary" 
                                                                value="{{ $dispP }}" 
                                                                placeholder="Auto" required readonly tabindex="-1"
                                                                style="background-color: #e9ecef !important; cursor: not-allowed; color: #495057 !important;">
                                                        </div>
                                                    </td>
                                                @endforeach
                                            </tr>

                                            <!-- ROW 3: MRP Price (₹) Optional -->
                                            <tr>
                                                <td class="text-start ps-3 text-muted">
                                                    <span class="badge bg-light text-dark border me-1 tier-badge">3. MRP Price</span>
                                                    <div class="small text-muted fw-normal">Maximum Retail Price</div>
                                                </td>
                                                @foreach($groupPackIds as $pid)
                                                    @php
                                                        $pData = $packs[$pid] ?? [];
                                                        $mrpP = isset($pData['mrp']) ? $pData['mrp'] : '';
                                                    @endphp
                                                    <td>
                                                        <div class="input-group input-group-sm">
                                                            <span class="input-group-text">₹</span>
                                                            <input type="number" step="0.01" min="0" 
                                                                name="packs[{{ $pid }}][mrp]" 
                                                                class="form-control form-control-sm text-end text-muted" 
                                                                value="{{ $mrpP }}" 
                                                                placeholder="Optional">
                                                        </div>
                                                    </td>
                                                @endforeach
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </form>
                    </div>
                @empty
                    <div class="text-center py-4 text-muted bg-light rounded border">
                        <i class="fa-solid fa-layer-group fs-3 mb-2 text-secondary"></i>
                        <h6>No Shade Groups Configured</h6>
                        <p class="small mb-3">Click "+ Add New Shade Group" above to group shades and price them in a single field.</p>
                    </div>
                @endforelse
            </div>
        </div>
        @endif

        <!-- ======================================================== -->
        <!-- SECTION 2: PRODUCT PRICE REVISION & REVIEW AUDIT HISTORY (MOVED TO TOP OF SHADES TABLE) -->
        <!-- ======================================================== -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center pb-2 border-bottom mb-3">
                    <div>
                        <h5 class="card-title mb-1 fw-bold text-dark">
                            <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Product Price Revision & Review Audit History
                        </h5>
                        <p class="text-muted small mb-0">Complete historical timeline of pricing adjustments, shade group changes, and admin approvals for this product.</p>
                    </div>
                    <span class="badge bg-light text-dark border px-3 py-2">
                        Total Logs: <strong>{{ count($reviewHistories ?? []) }}</strong>
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0 text-left small">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 160px;">Date & Time</th>
                                <th style="width: 180px;">Action</th>
                                <th style="width: 150px;">Performed By</th>
                                <th style="width: 140px;">Status Change</th>
                                <th>Notes & Price Change Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reviewHistories ?? [] as $hist)
                                @php
                                    $actionLabel = match($hist->action) {
                                        'submitted_for_gst_review' => 'Submitted for GST Review',
                                        'pricing_adjusted_by_admin' => 'Pricing Adjusted by Admin',
                                        'approved', 'approved_and_published' => 'Approved & Published Live',
                                        'seller_updated_group_pricing' => 'Seller Updated Group Pricing',
                                        'seller_added_shade_to_group' => 'Added Shade to Group',
                                        'seller_removed_shade_from_group' => 'Removed Shade from Group',
                                        'seller_created_shade_group' => 'Created Shade Group',
                                        'variant_price_updated' => 'Variant Price Updated',
                                        default => ucfirst(str_replace('_', ' ', $hist->action)),
                                    };
                                    $actionBadgeClass = match($hist->action) {
                                        'approved', 'approved_and_published' => 'bg-success text-white',
                                        'pricing_adjusted_by_admin' => 'bg-info text-dark',
                                        'submitted_for_gst_review' => 'bg-warning text-dark',
                                        default => 'bg-light text-dark border',
                                    };
                                @endphp
                                <tr>
                                    <td class="text-muted whitespace-nowrap">
                                        {{ $hist->created_at ? $hist->created_at->format('d M Y, h:i A') : 'N/A' }}
                                    </td>
                                    <td>
                                        <span class="badge {{ $actionBadgeClass }} px-2 py-1">
                                            {{ $actionLabel }}
                                        </span>
                                    </td>
                                    <td class="fw-semibold">
                                        {{ $hist->reviewer?->name ?? ($hist->seller?->name ?? 'System') }}
                                    </td>
                                    <td>
                                        <span class="small text-muted">{{ $hist->previous_status ?: 'draft' }}</span> 
                                        &rarr; 
                                        <span class="fw-bold text-dark">{{ $hist->new_status ?: 'pending' }}</span>
                                    </td>
                                    <td>
                                        <div class="text-dark">{{ $hist->notes }}</div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        No revision history logs recorded for this product yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- SECTION 3: INDIVIDUAL VARIANTS & FILTERABLE TABLE       -->
        <!-- ======================================================== -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="card-title mb-1 fw-bold text-dark">Individual Variant SKU List</h5>
                        <p class="text-muted small mb-0">View or fine-tune individual variant SKUs. Use the quick add form on top to add custom pack/color combinations.</p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="copyFirstPriceToAll()" title="Copy first factory price to all shades of matching pack size">
                            <i class="fa fa-copy me-1"></i> Copy First Price to All Shades
                        </button>
                    </div>
                </div>

                <!-- ADD NEW VARIANT / SKU (MOVED TO TOP) -->
                <div class="card border border-primary border-opacity-25 bg-light mb-4 shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="fw-bold text-primary small">
                                <i class="fa fa-plus-circle me-1"></i>
                                {{ $isNonPaintProduct ? ('Add New ' . ($resolvedTemplateCfg['ui_labels']['size_label'] ?? 'Size') . ' & Std. Pkg. Variant') : 'Add New Shade / SKU Combination (Top Form)' }}
                            </div>
                            <span class="badge bg-light-primary text-primary border border-primary small" style="font-size: 11px;">
                                Display Price Auto-Calculated & Locked
                            </span>
                        </div>
                        <form method="post" action="{{route('product.addproductattribute')}}">
                            @csrf
                            <input type="hidden" name="productid" value="{{$detail->id}}">
                            <div class="row g-2 align-items-end">
                                @if($isNonPaintProduct)
                                    <div class="col-md-2 col-6">
                                        <label class="form-label small fw-semibold mb-1">{{ $resolvedTemplateCfg['ui_labels']['size_label'] ?? 'Size (Inch)' }} <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm" name="size_inch" placeholder="e.g. 1/2&quot;, 3/4&quot;, 4&quot;" required>
                                    </div>
                                    <div class="col-md-2 col-6">
                                        <label class="form-label small fw-semibold mb-1">{{ $resolvedTemplateCfg['ui_labels']['size_mm_label'] ?? 'Size (mm)' }}</label>
                                        <input type="text" class="form-control form-control-sm" name="size_mm" placeholder="e.g. 15 mm, 110 mm">
                                    </div>
                                    <div class="col-md-2 col-6">
                                        <label class="form-label small fw-semibold mb-1">{{ $resolvedTemplateCfg['ui_labels']['spec_label'] ?? 'Series / Spec' }}</label>
                                        <input type="text" class="form-control form-control-sm" name="variant_spec" placeholder="e.g. SDR-11 (3m)">
                                    </div>
                                    <div class="col-md-1 col-6">
                                        <label class="form-label small fw-semibold mb-1">Std. Pkg.</label>
                                        <input type="number" min="1" class="form-control form-control-sm" name="pcs_per_box" value="1">
                                    </div>
                                    <div class="col-md-1 col-6">
                                        <label class="form-label small fw-semibold mb-1">Code</label>
                                        <input type="text" class="form-control form-control-sm" name="item_code" placeholder="Opt.">
                                    </div>
                                @else
                                    <div class="col-md-2 col-6">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="form-label small fw-semibold mb-0">Packing <span class="text-danger">*</span></label>
                                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size:11px;" onclick="openEditQuickCreateSizeModal('new_sku')">+ New Size</button>
                                        </div>
                                        <select class="form-select form-select-sm pack-size-select" name="packingid" id="new_packingid" required>
                                            <option value="">Choose Packing</option>
                                            @foreach($boxPackings as $boxpck)
                                                <option value="{{$boxpck->id}}">{{ Helper::formatBoxPackingWithPcs($boxpck->name, $boxpck->pcs) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2 col-6">
                                        <label class="form-label small fw-semibold mb-1">Color / Shade <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm mb-1" placeholder="Search shade..." oninput="filterSelectByText(this.value, 'new_colorid')">
                                        <select class="form-select form-select-sm" name="colorid" id="new_colorid" required>
                                            <option value="">Choose Shade</option>
                                            @foreach($shadecard as $colr)
                                                <option value="{{$colr->id}}" data-hex="{{ $colr->hexcode }}">{{$colr->name}} {{ $colr->hexcode ? "({$colr->hexcode})" : '' }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                                <div class="col-md-3 col-6">
                                    <label class="form-label small fw-semibold mb-1">Factory Price (₹) <span class="text-danger">*</span></label>
                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                        <div class="input-group input-group-sm" style="flex: 1 1 100px;">
                                            <span class="input-group-text">₹</span>
                                            <input type="number" step="0.01" min="0" name="seller_price" id="new_factory_price" class="form-control" placeholder="0.00" required oninput="calculateNewDisplayPrice()">
                                        </div>
                                        <input type="checkbox" name="is_gst_included" id="new_gst_included" value="1" class="btn-check" autocomplete="off" onchange="toggleNewSkuGstRate(this.checked)">
                                        <label class="btn btn-sm btn-outline-warning text-dark fw-semibold py-1 px-2 text-nowrap" for="new_gst_included" style="font-size: 11px;">
                                            <i class="fa-solid fa-percent me-1"></i>Incl. GST
                                        </label>
                                        <div id="new_gst_rate_wrap" class="input-group input-group-sm" style="width: 72px; display: none;">
                                            <input type="number" step="0.01" min="0" max="100" name="gst_rate" id="new_gst_rate" class="form-control form-control-sm text-center px-1" value="{{ $detail->tax ?: 18 }}" oninput="calculateNewDisplayPrice()">
                                            <span class="input-group-text p-1">%</span>
                                        </div>
                                    </div>
                                    <div class="small text-success fw-semibold" id="new_exgst_hint" style="font-size: 10px;"></div>
                                </div>
                                <div class="col-md-2 col-6">
                                    <label class="form-label small fw-semibold mb-1">Display Price (₹) <span class="text-muted">(Locked)</span></label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light-primary text-primary fw-bold">₹</span>
                                        <input type="number" step="0.01" min="0" name="price" id="new_display_price" class="form-control fw-bold text-primary" placeholder="Auto" required readonly tabindex="-1" style="background-color: #e9ecef !important; cursor: not-allowed; color: #495057 !important;">
                                    </div>
                                </div>
                                <div class="col-md-1 col-6">
                                    <label class="form-label small fw-semibold mb-1">MRP (₹)</label>
                                    <input type="number" step="0.01" min="0" name="mrp" id="new_mrp" class="form-control form-control-sm" placeholder="Optional">
                                </div>
                                <div class="col-md-2 col-6">
                                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold w-100">
                                        <i class="fa fa-plus me-1"></i> Add SKU
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- FILTER BAR & PAGINATION CONTROLS -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 bg-light p-3 rounded border">
                    <form method="GET" class="d-flex flex-wrap align-items-center gap-2 mb-0">
                        <div class="d-flex align-items-center gap-1">
                            <label for="srchshade" class="form-label small fw-semibold mb-0 text-nowrap">Shade:</label>
                            <input type="text" class="form-control form-control-sm" placeholder="Search shade..." style="width: 120px;" oninput="filterSelectByText(this.value, 'srchshade')">
                            <select class="form-select form-select-sm" id="srchshade" name="srchshade" style="min-width: 140px;">
                                <option value="">All Shades</option>
                                @foreach($shadecard as $colr)
                                    <option value="{{$colr->id}}" {{ request('srchshade') == $colr->id ? 'selected' : '' }}>{{$colr->name}}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="d-flex align-items-center gap-1">
                            <label for="srchpack" class="form-label small fw-semibold mb-0 text-nowrap">Pack Size:</label>
                            <select class="form-select form-select-sm" id="srchpack" name="srchpack" style="min-width: 130px;">
                                <option value="">All Packs</option>
                                @foreach(Helper::getboxpacking() as $bp)
                                    <option value="{{$bp->id}}" {{ request('srchpack') == $bp->id ? 'selected' : '' }}>{{$bp->name}}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="d-flex align-items-center gap-1">
                            <label for="per_page" class="form-label small fw-semibold mb-0 text-nowrap">Show:</label>
                            <select class="form-select form-select-sm" id="per_page" name="per_page" onchange="this.form.submit()" style="width: 75px;">
                                <option value="15" {{ ($perPage ?? 25) == 15 ? 'selected' : '' }}>15</option>
                                <option value="25" {{ ($perPage ?? 25) == 25 ? 'selected' : '' }}>25</option>
                                <option value="50" {{ ($perPage ?? 25) == 50 ? 'selected' : '' }}>50</option>
                                <option value="100" {{ ($perPage ?? 25) == 100 ? 'selected' : '' }}>100</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-warning btn-sm px-3 fw-semibold">
                            <i class="fa fa-filter me-1"></i> Filter
                        </button>

                        @if(request('srchshade') || request('srchpack') || request('per_page'))
                            <a href="{{ route('product.edit', $detail->id) }}" class="btn btn-outline-secondary btn-sm">
                                <i class="fa fa-times me-1"></i> Reset
                            </a>
                        @endif
                    </form>

                    <div class="d-flex align-items-center gap-2">
                        @if($attributelist instanceof \Illuminate\Pagination\LengthAwarePaginator)
                            <span class="badge bg-white text-dark border px-3 py-2 small">
                                Showing <strong>{{ $attributelist->firstItem() ?? 0 }}</strong> - <strong>{{ $attributelist->lastItem() ?? 0 }}</strong> of <strong>{{ $attributelist->total() }}</strong> Variants
                            </span>
                        @endif
                    </div>
                </div>

                @if($attributelist instanceof \Illuminate\Pagination\LengthAwarePaginator && $attributelist->hasPages())
                    <div class="d-flex justify-content-end mb-2">
                        {{ $attributelist->links('pagination::bootstrap-4') }}
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-hover table-striped table-bordered align-middle mb-0" style="width:100%" id="variantsPricingTable">
                        <thead class="table-dark">
                            <tr>
                                @if($isNonPaintProduct)
                                    <th>{{ $resolvedTemplateCfg['ui_labels']['size_label'] ?? 'Size (Inch)' }} &amp; {{ $resolvedTemplateCfg['ui_labels']['size_mm_label'] ?? 'mm' }}</th>
                                    <th>{{ $resolvedTemplateCfg['ui_labels']['spec_label'] ?? 'Series / Spec' }}</th>
                                    <th>Std. Pkg. &amp; Finish</th>
                                @else
                                    <th>Packing</th>
                                    <th>Color / Shade</th>
                                    <th>Group</th>
                                @endif
                                <th style="min-width: 190px;">Factory Price (₹) &amp; GST</th>
                                <th style="min-width: 140px;">Display Price (₹)</th>
                                <th style="min-width: 115px;">MRP Price (₹)</th>
                                <th style="min-width: 130px;" class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if(!empty($attributelist) && count($attributelist) > 0)
                            @foreach($attributelist as $bxp)
                                @php
                                    $packName = Helper::getboxpackingnamebyid($bxp->quantity);
                                    $colorName = Helper::getcolorsnamebyid($bxp->color);
                                    $factPrice = $bxp->seller_price ?: $bxp->price;
                                    $isGst = (int)($bxp->is_gst_included ?? 0);
                                    $gRate = $bxp->gst_rate ?: $defaultTax;

                                    $hex = trim(Helper::getcolorshexcodebyid($bxp->color) ?: '');
                                    if (!empty($hex) && !str_starts_with($hex, '#')) {
                                        $hex = '#' . $hex;
                                    }
                                @endphp
                                <tr data-row-id="{{ $bxp->id }}" data-pack-id="{{ $bxp->quantity }}" data-pack-name="{{ $packName }}">
                                    @if($isNonPaintProduct)
                                        <td>
                                            <div class="row g-1">
                                                <div class="col-6">
                                                    <input type="text" class="form-control form-control-sm fw-semibold" id="size_inch{{$bxp->id}}" value="{{ $bxp->size_inch ?? $packName }}" placeholder="Inch">
                                                </div>
                                                <div class="col-6">
                                                    <input type="text" class="form-control form-control-sm" id="size_mm{{$bxp->id}}" value="{{ $bxp->size_mm ?? '' }}" placeholder="mm">
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="row g-1">
                                                <div class="col-7">
                                                    <input type="text" class="form-control form-control-sm" id="variant_spec{{$bxp->id}}" value="{{ $bxp->variant_spec ?? '' }}" placeholder="Series / SDR / Class">
                                                </div>
                                                <div class="col-5">
                                                    <input type="text" class="form-control form-control-sm" id="item_code{{$bxp->id}}" value="{{ $bxp->item_code ?? '' }}" placeholder="Code">
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-1">
                                                <input type="number" min="1" class="form-control form-control-sm text-center" style="width: 72px;" id="pcs_per_box{{$bxp->id}}" value="{{ $bxp->pcs_per_box ?: Helper::getboxpackingpcsbyid($bxp->quantity) ?: 1 }}">
                                                <span class="badge bg-light-primary text-primary border text-nowrap">{{ $bxp->group_name ?: 'Standard' }}</span>
                                            </div>
                                        </td>
                                    @else
                                        <td>
                                            <select class="form-select form-select-sm pack-size-select fw-semibold" id="packing_id{{$bxp->id}}" style="min-width: 155px;">
                                                @foreach($boxPackings as $bpOpt)
                                                    <option value="{{ $bpOpt->id }}" {{ (int)$bxp->quantity === (int)$bpOpt->id ? 'selected' : '' }}>{{ Helper::formatBoxPackingWithPcs($bpOpt->name, $bpOpt->pcs) }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                @if(!empty($hex))
                                                    @php
                                                        $cleanHex = ltrim($hex, '#');
                                                        $r = hexdec(substr($cleanHex, 0, 2) ?: 'ff');
                                                        $g = hexdec(substr($cleanHex, 2, 2) ?: 'ff');
                                                        $b = hexdec(substr($cleanHex, 4, 2) ?: 'ff');
                                                        $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;
                                                        $textColor = ($yiq >= 140) ? '#111827' : '#ffffff';
                                                    @endphp
                                                    <div class="d-inline-flex align-items-center gap-2 px-2 py-1 rounded shadow-sm border" style="background-color: {{ $hex }}; color: {{ $textColor }}; min-width: 140px;">
                                                        <span class="fw-bold">{{ $colorName }}</span>
                                                        <span class="badge" style="background: rgba(0,0,0,0.22); color: inherit; font-family: monospace; font-size: 11px;">{{ $hex }}</span>
                                                    </div>
                                                @else
                                                    <span class="fw-semibold text-dark">{{ $colorName }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light-primary text-primary border">
                                                {{ $bxp->group_name ?: 'Default' }}
                                            </span>
                                        </td>
                                    @endif
                                    <td>
                                        @php
                                            $exGstRowHint = ($isGst === 1 && is_numeric($factPrice) && (float)$factPrice > 0 && $gRate > 0)
                                                ? number_format((float)$factPrice / (1 + ($gRate / 100)), 2, '.', '')
                                                : '';
                                        @endphp
                                        <div class="d-flex flex-wrap align-items-center gap-1">
                                            <div class="input-group input-group-sm" style="flex: 1 1 95px;">
                                                <span class="input-group-text">₹</span>
                                                <input type="number" step="0.01" min="0" value="{{ $factPrice }}" name="seller_price" id="factory_price{{$bxp->id}}" class="form-control factory-price-input" oninput="calculateDisplayPrice('{{$bxp->id}}')" placeholder="Factory Price">
                                            </div>
                                            <input type="checkbox" class="btn-check gst-checkbox" id="gst_included{{$bxp->id}}" value="1" autocomplete="off" {{ $isGst === 1 ? 'checked' : '' }} onchange="toggleRowGstRate('{{$bxp->id}}', this.checked)">
                                            <label class="btn btn-sm btn-outline-warning text-dark fw-semibold py-0 px-2 text-nowrap" for="gst_included{{$bxp->id}}" style="font-size: 11px;">
                                                Incl. GST
                                            </label>
                                            <div id="gst_rate_wrap{{$bxp->id}}" class="input-group input-group-sm" style="width: 72px; {{ $isGst === 1 ? '' : 'display:none;' }}">
                                                <input type="number" step="0.01" min="0" max="100" id="gst_rate{{$bxp->id}}" class="form-control form-control-sm text-center px-1" value="{{ $gRate }}" oninput="calculateDisplayPrice('{{$bxp->id}}')">
                                                <span class="input-group-text p-1">%</span>
                                            </div>
                                        </div>
                                        <div class="small text-success fw-semibold mt-1" id="exgst_row_{{$bxp->id}}" style="font-size: 10px;">{{ $exGstRowHint ? 'Ex-GST: ₹' . $exGstRowHint : '' }}</div>
                                    </td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-light-primary text-primary fw-bold">₹</span>
                                            <input type="number" step="0.01" min="0" value="{{ $bxp->price }}" name="price" id="display_price{{$bxp->id}}" class="form-control display-price-input fw-bold text-primary" placeholder="Display Price" readonly tabindex="-1" style="background-color: #e9ecef !important; cursor: not-allowed; color: #495057 !important;">
                                        </div>
                                    </td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">₹</span>
                                            <input type="number" step="0.01" min="0" value="{{ $bxp->mrp ?? $bxp->oldprice ?? '' }}" name="mrp" id="mrp{{$bxp->id}}" class="form-control mrp-input" placeholder="Optional">
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm" role="group">
                                            <button type="button" class="btn btn-success" onClick="updateattributeprice('{{$bxp->id}}')" title="Save updated pricing for this variant">
                                                <i class="fa fa-save me-1"></i> Update
                                            </button>
                                            <form action="{{ route('product.filter.delete', $bxp->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this variant?');" style="display:inline;">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="attributid" value="{{$bxp->id}}">
                                                <button type="submit" class="btn btn-danger" title="Delete variant">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            @else
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">No variants found matching criteria. Use the quick add form above to add variants.</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                @if($attributelist instanceof \Illuminate\Pagination\LengthAwarePaginator && $attributelist->hasPages())
                    <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                        <div class="text-muted small">
                            Showing page {{ $attributelist->currentPage() }} of {{ $attributelist->lastPage() }} (Total {{ $attributelist->total() }} variants)
                        </div>
                        <div>
                            {{ $attributelist->links('pagination::bootstrap-4') }}
                        </div>
                    </div>
                @endif
            </div>
        </div>

    </div>
</div>
<!--end page wrapper -->

<!-- Hidden Forms for Add/Remove Shade AJAX/POST -->
<form id="addShadeForm" method="POST" action="{{ route('seller.product.add-shade-to-group', $detail->id) }}" style="display:none;">
    @csrf
    <input type="hidden" name="group_name" id="addShadeGroupName">
    <input type="hidden" name="color_id" id="addShadeColorId">
</form>

<form id="removeShadeForm" method="POST" action="{{ route('seller.product.remove-shade-from-group', $detail->id) }}" style="display:none;">
    @csrf
    <input type="hidden" name="group_name" id="removeShadeGroupName">
    <input type="hidden" name="color_id" id="removeShadeColorId">
</form>

<!-- Hidden Form for Remove Size -->
<form id="removeGroupSizeForm" method="POST" action="{{ route('seller.product.manage-group-size', $detail->id) }}" style="display:none;">
    @csrf
    <input type="hidden" name="action" value="remove_size">
    <input type="hidden" name="group_id" id="rmSizeGroupId">
    <input type="hidden" name="group_name" id="rmSizeGroupName">
    <input type="hidden" name="pack_id" id="rmSizePackId">
</form>

<!-- Modal: Add Size to Existing Shade Group -->
<div class="modal fade" id="addGroupSizeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('seller.product.manage-group-size', $detail->id) }}">
                @csrf
                <input type="hidden" name="action" value="add_size">
                <input type="hidden" name="group_id" id="addSizeGroupId">
                <input type="hidden" name="group_name" id="addSizeGroupName">

                <div class="modal-header bg-light py-2">
                    <h6 class="modal-title fw-bold mb-0"><i class="fa-solid fa-plus-circle text-primary me-1"></i> Add Pack Size to <span id="addSizeGroupLabel">Group</span></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-semibold mb-0">Select Size / Packing <span class="text-danger">*</span></label>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size:12px;" onclick="openEditQuickCreateSizeModal('add_group_size')">+ Create New Size</button>
                        </div>
                        <select class="form-select form-select-sm pack-size-select" name="new_pack_id" id="addGroupNewPackId" required>
                            <option value="">Choose Size</option>
                            @foreach($boxPackings as $bpOpt)
                                <option value="{{ $bpOpt->id }}">{{ Helper::formatBoxPackingWithPcs($bpOpt->name, $bpOpt->pcs) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Factory Price (₹)</label>
                            <input type="number" step="0.01" min="0" name="seller_price" class="form-control form-control-sm" placeholder="0.00" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">MRP (₹)</label>
                            <input type="number" step="0.01" min="0" name="mrp" class="form-control form-control-sm" placeholder="Optional">
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3">Add Size to Group</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit / Swap Pack Size in Existing Shade Group -->
<div class="modal fade" id="editGroupSizeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('seller.product.manage-group-size', $detail->id) }}">
                @csrf
                <input type="hidden" name="action" value="edit_size">
                <input type="hidden" name="group_id" id="editSizeGroupId">
                <input type="hidden" name="group_name" id="editSizeGroupName">
                <input type="hidden" name="old_pack_id" id="editSizeOldPackId">

                <div class="modal-header bg-light py-2">
                    <h6 class="modal-title fw-bold mb-0"><i class="fa-solid fa-pen-to-square text-primary me-1"></i> Edit Size (<span id="editSizeOldLabel">Size</span>)</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-semibold mb-0">Change To Size <span class="text-danger">*</span></label>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size:12px;" onclick="openEditQuickCreateSizeModal('edit_group_size')">+ Create New Size</button>
                        </div>
                        <select class="form-select form-select-sm pack-size-select" name="new_pack_id" id="editGroupNewPackId" required>
                            @foreach($boxPackings as $bpOpt)
                                <option value="{{ $bpOpt->id }}">{{ Helper::formatBoxPackingWithPcs($bpOpt->name, $bpOpt->pcs) }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted">Applies to all shades in <strong id="editSizeGroupLabel">Group</strong> while preserving their existing pricing.</small>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm px-3">Save New Size</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Quick Create BoxPacking Size -->
<div class="modal fade" id="editQuickCreateSizeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-light py-2">
                <h6 class="modal-title fw-bold mb-0"><i class="fa-solid fa-box-open me-1 text-primary"></i> Create New Size</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="editQuickSizeTarget" value="">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Size / Pack Name <span class="text-danger">*</span></label>
                    <input type="text" id="editQuickSizeName" class="form-control form-control-sm" placeholder="e.g. 4 Ltr (4 pcs)">
                </div>
                <div>
                    <label class="form-label small fw-semibold">Pcs / Box</label>
                    <input type="number" min="1" id="editQuickSizePcs" class="form-control form-control-sm" value="1">
                </div>
                <div id="editQuickSizeErr" class="text-danger small mt-2 d-none"></div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm" id="editQuickSizeSaveBtn" onclick="saveEditQuickCreateSize()">Create Size</button>
            </div>
        </div>
    </div>
</div>

<script>
    const categoryCommissionRate = parseFloat("{{ $commissionRate ?? 0 }}") || 0;
    const defaultProductTax = parseFloat("{{ $defaultTax ?? 18 }}") || 18;

    // Proper GST back-calculation + commission helper:
    // Base Ex-GST = isGst ? entered / (1 + gstRate/100) : entered
    // Display = round(Base * (1 + commissionRate/100), 2)
    function computeGstAndCommissionPricing(enteredPrice, isGstIncluded, gstRate) {
        const val = parseFloat(enteredPrice);
        if (isNaN(val) || val <= 0) {
            return { exGst: '', display: '' };
        }
        const gstPct = parseFloat(gstRate) || 0;
        const base = (isGstIncluded && gstPct > 0) ? (val / (1 + (gstPct / 100))) : val;
        const disp = base * (1 + (categoryCommissionRate / 100));
        return {
            exGst: base.toFixed(2),
            display: (Math.round(disp * 100) / 100).toFixed(2)
        };
    }

    function showBsModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(el).show();
        } else if (window.jQuery && typeof window.jQuery(el).modal === 'function') {
            window.jQuery(el).modal('show');
        }
    }

    function hideBsModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(el).hide();
        } else if (window.jQuery && typeof window.jQuery(el).modal === 'function') {
            window.jQuery(el).modal('hide');
        }
    }

    // Shade search helpers for Edit Product page
    function filterEditNewGroupShades(query) {
        const q = (query || '').toLowerCase().trim();
        const items = document.querySelectorAll('#newGroupShadesContainer .new-grp-shade-item');
        let visibleCount = 0;
        items.forEach(item => {
            const name = item.getAttribute('data-shade-name') || '';
            const show = !q || name.includes(q);
            item.style.display = show ? '' : 'none';
            if (show) visibleCount++;
        });
        const noMatch = document.getElementById('newGroupShadeNoMatch');
        if (noMatch) {
            noMatch.classList.toggle('d-none', visibleCount > 0 || items.length === 0);
        }
    }

    function filterGroupAssignedShades(groupId, query) {
        const q = (query || '').toLowerCase().trim();
        const wrap = document.getElementById('assigned_shades_wrap_' + groupId);
        if (!wrap) return;
        wrap.querySelectorAll('.shade-pill').forEach(pill => {
            const name = pill.getAttribute('data-shade-name') || '';
            pill.style.display = (!q || name.includes(q)) ? 'inline-flex' : 'none';
        });
    }

    function filterDropdownShades(inputEl) {
        const q = (inputEl.value || '').toLowerCase().trim();
        const menu = inputEl.closest('.dropdown-menu');
        if (!menu) return;
        menu.querySelectorAll('li[data-shade-name]').forEach(li => {
            const name = li.getAttribute('data-shade-name') || '';
            li.style.display = (!q || name.includes(q)) ? '' : 'none';
        });
    }

    function filterSelectByText(query, selectId) {
        const q = (query || '').toLowerCase().trim();
        const selectEl = document.getElementById(selectId);
        if (!selectEl) return;
        Array.from(selectEl.options).forEach(opt => {
            if (!opt.value) {
                opt.hidden = false;
                return;
            }
            const match = !q || (opt.text || '').toLowerCase().includes(q);
            opt.hidden = !match;
        });
    }

    // Group Matrix: GST toggle & Display Price calculation
    function toggleEditGroupGst(groupId, isChecked) {
        const wrap = document.getElementById('edit_gst_rate_' + groupId);
        if (wrap) {
            wrap.style.display = isChecked ? 'inline-flex' : 'none';
        }
        recalcEditGroupAll(groupId);
    }

    function recalcEditGroupAll(groupId) {
        document.querySelectorAll(`[data-edit-pack-for="${groupId}"]`).forEach(inp => {
            const packId = inp.getAttribute('data-pack-id');
            if (packId) calcEditDisplayPrice(groupId, packId);
        });
    }

    function calcEditDisplayPrice(groupId, packId) {
        const factInput = document.getElementById(`fact_edit_${groupId}_${packId}`);
        const dispInput = document.getElementById(`disp_edit_${groupId}_${packId}`);
        const exGstEl = document.getElementById(`exgst_edit_${groupId}_${packId}`);
        const gstChk = document.getElementById(`edit_gst_${groupId}`);
        const gstRateEl = document.getElementById(`edit_gst_rate_input_${groupId}`);
        if (!factInput || !dispInput) return;

        const isGst = !!(gstChk && gstChk.checked);
        const gstRate = gstRateEl ? gstRateEl.value : defaultProductTax;
        const res = computeGstAndCommissionPricing(factInput.value, isGst, gstRate);

        dispInput.value = res.display;
        if (exGstEl) {
            exGstEl.textContent = (isGst && res.exGst) ? ('Ex-GST: ₹' + res.exGst) : '';
        }
    }

    // New Shade Group: Pack Size Toggles, GST toggle & Display Price calculation
    function toggleNewGroupPackCol(packId, isChecked) {
        document.querySelectorAll('.new-grp-col-' + packId).forEach(cell => {
            cell.style.display = isChecked ? '' : 'none';
            cell.querySelectorAll('input').forEach(inp => {
                inp.disabled = !isChecked;
            });
        });
    }

    function toggleNewGroupGst(isChecked) {
        const wrap = document.getElementById('new_grp_gst_rate_wrap');
        if (wrap) wrap.style.display = isChecked ? 'inline-flex' : 'none';
        recalcNewGroupAll();
    }

    function recalcNewGroupAll() {
        document.querySelectorAll('.new-grp-fact-input').forEach(inp => {
            const pid = inp.getAttribute('data-pack-id');
            if (pid && !inp.disabled) calcNewGroupDisplayPrice(pid);
        });
    }

    function calcNewGroupDisplayPrice(packId) {
        const factInput = document.getElementById(`new_grp_fact_${packId}`);
        const dispInput = document.getElementById(`new_grp_disp_${packId}`);
        const exGstEl = document.getElementById(`new_grp_exgst_${packId}`);
        const gstChk = document.getElementById('new_grp_gst');
        const gstRateEl = document.getElementById('new_grp_gst_rate');
        if (!factInput || !dispInput) return;

        const isGst = !!(gstChk && gstChk.checked);
        const gstRate = gstRateEl ? gstRateEl.value : defaultProductTax;
        const res = computeGstAndCommissionPricing(factInput.value, isGst, gstRate);

        dispInput.value = res.display;
        if (exGstEl) {
            exGstEl.textContent = (isGst && res.exGst) ? ('Ex-GST: ₹' + res.exGst) : '';
        }
    }

    // Individual Variant Row: GST toggle & Display Price calculation
    function toggleRowGstRate(id, isChecked) {
        const wrap = document.getElementById('gst_rate_wrap' + id);
        if (wrap) wrap.style.display = isChecked ? '' : 'none';
        calculateDisplayPrice(id);
    }

    function calculateDisplayPrice(id) {
        const factoryInput = document.getElementById('factory_price' + id);
        const displayInput = document.getElementById('display_price' + id);
        const gstChk = document.getElementById('gst_included' + id);
        const gstRateEl = document.getElementById('gst_rate' + id);
        const exGstEl = document.getElementById('exgst_row_' + id);
        if (!factoryInput || !displayInput) return;

        const isGst = !!(gstChk && gstChk.checked);
        const gstRate = gstRateEl ? gstRateEl.value : defaultProductTax;
        const res = computeGstAndCommissionPricing(factoryInput.value, isGst, gstRate);

        displayInput.value = res.display;
        if (exGstEl) {
            exGstEl.textContent = (isGst && res.exGst) ? ('Ex-GST: ₹' + res.exGst) : '';
        }
    }

    // Top Quick-Add SKU Form: GST toggle & Display Price calculation
    function toggleNewSkuGstRate(isChecked) {
        const wrap = document.getElementById('new_gst_rate_wrap');
        if (wrap) wrap.style.display = isChecked ? '' : 'none';
        calculateNewDisplayPrice();
    }

    function calculateNewDisplayPrice() {
        const factoryInput = document.getElementById('new_factory_price');
        const displayInput = document.getElementById('new_display_price');
        const gstChk = document.getElementById('new_gst_included');
        const gstRateEl = document.getElementById('new_gst_rate');
        const exGstHint = document.getElementById('new_exgst_hint');
        if (!factoryInput || !displayInput) return;

        const isGst = !!(gstChk && gstChk.checked);
        const gstRate = gstRateEl ? gstRateEl.value : defaultProductTax;
        const res = computeGstAndCommissionPricing(factoryInput.value, isGst, gstRate);

        displayInput.value = res.display;
        if (exGstHint) {
            exGstHint.textContent = (isGst && res.exGst) ? ('Ex-GST Base: ₹' + res.exGst) : '';
        }
    }

    // Group Size Management Modals
    function openAddGroupSizeModal(groupId, groupName, existingPackIds) {
        document.getElementById('addSizeGroupId').value = groupId;
        document.getElementById('addSizeGroupName').value = groupName;
        document.getElementById('addSizeGroupLabel').textContent = groupName;

        const select = document.getElementById('addGroupNewPackId');
        const existingSet = new Set((existingPackIds || []).map(Number));
        Array.from(select.options).forEach(opt => {
            if (!opt.value) return;
            opt.disabled = existingSet.has(parseInt(opt.value, 10));
        });
        select.value = '';
        showBsModal('addGroupSizeModal');
    }

    function openEditGroupSizeModal(groupId, groupName, oldPackId, oldPackName, existingPackIds) {
        document.getElementById('editSizeGroupId').value = groupId;
        document.getElementById('editSizeGroupName').value = groupName;
        document.getElementById('editSizeGroupLabel').textContent = groupName;
        document.getElementById('editSizeOldPackId').value = oldPackId;
        document.getElementById('editSizeOldLabel').textContent = oldPackName;

        const select = document.getElementById('editGroupNewPackId');
        const existingSet = new Set((existingPackIds || []).map(Number));
        Array.from(select.options).forEach(opt => {
            const val = parseInt(opt.value, 10);
            opt.disabled = existingSet.has(val) && val !== parseInt(oldPackId, 10);
        });
        select.value = String(oldPackId);
        showBsModal('editGroupSizeModal');
    }

    function submitRemoveGroupSize(groupId, groupName, packId, packName) {
        if (!confirm(`Remove size '${packName}' from '${groupName}'?`)) return;
        document.getElementById('rmSizeGroupId').value = groupId;
        document.getElementById('rmSizeGroupName').value = groupName;
        document.getElementById('rmSizePackId').value = packId;
        document.getElementById('removeGroupSizeForm').submit();
    }

    function openEditQuickCreateSizeModal(targetContext) {
        document.getElementById('editQuickSizeTarget').value = targetContext || '';
        document.getElementById('editQuickSizeName').value = '';
        document.getElementById('editQuickSizePcs').value = '1';
        const err = document.getElementById('editQuickSizeErr');
        if (err) { err.textContent = ''; err.classList.add('d-none'); }
        showBsModal('editQuickCreateSizeModal');
    }

    function appendNewSizeColumnToNewGroup(pId, pName) {
        const chkWrap = document.getElementById('newGroupPackCheckboxes');
        if (chkWrap && !document.getElementById('new_grp_pack_chk_' + pId)) {
            const div = document.createElement('div');
            div.className = 'form-check form-check-inline mb-0';
            div.innerHTML = `<input class="form-check-input new-grp-pack-toggle" type="checkbox" value="${pId}" id="new_grp_pack_chk_${pId}" checked onchange="toggleNewGroupPackCol('${pId}', this.checked)"><label class="form-check-label small" for="new_grp_pack_chk_${pId}"></label>`;
            div.querySelector('label').textContent = pName;
            chkWrap.appendChild(div);
        } else if (document.getElementById('new_grp_pack_chk_' + pId)) {
            document.getElementById('new_grp_pack_chk_' + pId).checked = true;
            toggleNewGroupPackCol(pId, true);
        }

        const tbl = document.getElementById('newGroupMatrixTable');
        if (tbl && !document.getElementById('new_grp_fact_' + pId)) {
            const th = document.createElement('th');
            th.className = 'new-grp-col-' + pId;
            th.textContent = pName;
            tbl.querySelector('thead tr').appendChild(th);

            const bodyRows = tbl.querySelectorAll('tbody tr');
            const tdFact = document.createElement('td');
            tdFact.className = 'new-grp-col-' + pId;
            tdFact.innerHTML = `<input type="number" step="0.01" min="0" name="packs[${pId}][seller_price]" id="new_grp_fact_${pId}" oninput="calcNewGroupDisplayPrice('${pId}')" class="form-control form-control-sm text-end new-grp-fact-input" data-pack-id="${pId}" placeholder="0.00"><div class="small text-success mt-1" id="new_grp_exgst_${pId}" style="font-size:10px;"></div>`;
            bodyRows[0].appendChild(tdFact);

            const tdDisp = document.createElement('td');
            tdDisp.className = 'new-grp-col-' + pId;
            tdDisp.innerHTML = `<input type="number" step="0.01" min="0" name="packs[${pId}][price]" id="new_grp_disp_${pId}" class="form-control form-control-sm text-end text-primary fw-bold" placeholder="Auto" readonly tabindex="-1" style="background-color: #e9ecef !important; cursor: not-allowed; color: #495057 !important;">`;
            bodyRows[1].appendChild(tdDisp);

            const tdMrp = document.createElement('td');
            tdMrp.className = 'new-grp-col-' + pId;
            tdMrp.innerHTML = `<input type="number" step="0.01" min="0" name="packs[${pId}][mrp]" id="new_grp_mrp_${pId}" class="form-control form-control-sm text-end text-muted" placeholder="Optional">`;
            bodyRows[2].appendChild(tdMrp);
        }
    }

    function saveEditQuickCreateSize() {
        const nameEl = document.getElementById('editQuickSizeName');
        const pcsEl = document.getElementById('editQuickSizePcs');
        const errEl = document.getElementById('editQuickSizeErr');
        const btn = document.getElementById('editQuickSizeSaveBtn');
        const ctxTarget = document.getElementById('editQuickSizeTarget').value;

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
            body: JSON.stringify({
                name: name,
                pcs: pcs,
                maincategory_id: {{ (int)($detail->maincategory_id ?? 0) }}
            })
        })
        .then(r => r.json())
        .then(res => {
            btn.disabled = false;
            btn.textContent = origText;
            if (res && res.status && res.packing) {
                const pId = String(res.packing.id);
                const pName = res.packing.label || res.packing.name;
                document.querySelectorAll('select.pack-size-select').forEach(sel => {
                    if (!Array.from(sel.options).some(o => o.value === pId)) {
                        const opt = new Option(pName, pId);
                        sel.add(opt);
                    }
                });
                appendNewSizeColumnToNewGroup(pId, pName);

                if (ctxTarget === 'add_group_size') {
                    document.getElementById('addGroupNewPackId').value = pId;
                } else if (ctxTarget === 'edit_group_size') {
                    document.getElementById('editGroupNewPackId').value = pId;
                } else if (ctxTarget === 'new_sku') {
                    document.getElementById('new_packingid').value = pId;
                }
                hideBsModal('editQuickCreateSizeModal');
            } else {
                errEl.textContent = (res && res.message) || 'Failed to create size.';
                errEl.classList.remove('d-none');
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.textContent = origText;
            errEl.textContent = 'Connection error while creating size.';
            errEl.classList.remove('d-none');
        });
    }

    // Submit Add Shade to Group
    function submitAddShade(productId, groupName, colorId) {
        document.getElementById('addShadeGroupName').value = groupName;
        document.getElementById('addShadeColorId').value = colorId;
        document.getElementById('addShadeForm').submit();
    }

    // Submit Remove Shade from Group
    function submitRemoveShade(productId, groupName, colorId) {
        if (!confirm('Remove this shade from ' + groupName + '?')) return;
        document.getElementById('removeShadeGroupName').value = groupName;
        document.getElementById('removeShadeColorId').value = colorId;
        document.getElementById('removeShadeForm').submit();
    }

    // Copy first price
    function copyFirstPriceToAll() {
        const packPriceMap = {};
        const packGstMap = {};
        const packMrpMap = {};

        const rows = document.querySelectorAll('#variantsPricingTable tbody tr[data-row-id]');
        
        rows.forEach(function(row) {
            const rowId = row.getAttribute('data-row-id');
            const packId = row.getAttribute('data-pack-id');
            const factInput = document.getElementById('factory_price' + rowId);
            const gstCheckbox = document.getElementById('gst_included' + rowId);
            const mrpInput = document.getElementById('mrp' + rowId);

            if (factInput && packId && !packPriceMap[packId]) {
                const val = parseFloat(factInput.value);
                if (!isNaN(val) && val > 0) {
                    packPriceMap[packId] = val;
                    packGstMap[packId] = gstCheckbox ? gstCheckbox.checked : false;
                    packMrpMap[packId] = mrpInput ? mrpInput.value : '';
                }
            }
        });

        let appliedCount = 0;
        rows.forEach(function(row) {
            const rowId = row.getAttribute('data-row-id');
            const packId = row.getAttribute('data-pack-id');
            const factInput = document.getElementById('factory_price' + rowId);
            const gstCheckbox = document.getElementById('gst_included' + rowId);
            const mrpInput = document.getElementById('mrp' + rowId);

            if (packId && packPriceMap[packId] !== undefined) {
                if (factInput) {
                    factInput.value = packPriceMap[packId].toFixed(2);
                    calculateDisplayPrice(rowId);
                }
                if (gstCheckbox && packGstMap[packId] !== undefined) {
                    gstCheckbox.checked = packGstMap[packId];
                }
                if (mrpInput && packMrpMap[packId]) {
                    mrpInput.value = packMrpMap[packId];
                }
                appliedCount++;
            }
        });

        alert("Copied base prices across " + appliedCount + " variant shade rows! Click [Update] on rows or submit to save.");
    }

    // AJAX: Update single attribute variant pricing + packing size with robust validation and feedback
    function updateattributeprice(id) {
        const btn = (typeof event !== 'undefined' && event) ? (event.currentTarget || event.target) : null;
        let origHtml = '';
        if (btn) {
            origHtml = btn.innerHTML;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';
            btn.disabled = true;
        }

        const packingSelect = document.getElementById('packing_id' + id);
        const factoryInput = document.getElementById('factory_price' + id);
        const displayInput = document.getElementById('display_price' + id);
        const gstCheckbox = document.getElementById('gst_included' + id);
        const gstRateInput = document.getElementById('gst_rate' + id);
        const mrpInput = document.getElementById('mrp' + id);

        const packingId = packingSelect ? packingSelect.value : null;
        const sizeInchEl = document.getElementById('size_inch' + id);
        const sizeMmEl = document.getElementById('size_mm' + id);
        const variantSpecEl = document.getElementById('variant_spec' + id);
        const itemCodeEl = document.getElementById('item_code' + id);
        const pcsPerBoxEl = document.getElementById('pcs_per_box' + id);
        const factoryVal = factoryInput ? factoryInput.value.trim() : '';
        const isGst = gstCheckbox && gstCheckbox.checked ? 1 : 0;
        const gstRate = gstRateInput ? gstRateInput.value : defaultProductTax;
        const computed = computeGstAndCommissionPricing(factoryVal, isGst === 1, gstRate);
        let displayVal = computed.display || (displayInput ? displayInput.value.trim() : '');
        const mrpVal = mrpInput ? mrpInput.value.trim() : '';

        if (!factoryVal || parseFloat(factoryVal) <= 0) {
            alert('Please enter a valid Factory Price greater than 0.');
            if (btn) { btn.innerHTML = origHtml; btn.disabled = false; }
            return;
        }

        if (displayInput && displayVal) {
            displayInput.value = displayVal;
        }

        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

        const payload = {
            aid: id,
            packing_id: packingId,
            seller_price: factoryVal,
            price: displayVal,
            is_gst_included: isGst,
            gst_rate: gstRate,
            mrp: mrpVal,
            _token: token
        };
        if (sizeInchEl) payload.size_inch = sizeInchEl.value;
        if (sizeMmEl) payload.size_mm = sizeMmEl.value;
        if (variantSpecEl) payload.variant_spec = variantSpecEl.value;
        if (itemCodeEl) payload.item_code = itemCodeEl.value;
        if (pcsPerBoxEl) payload.pcs_per_box = pcsPerBoxEl.value;

        fetch('/seller/updateattributeprice', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
            if (btn) { btn.innerHTML = origHtml; btn.disabled = false; }
            if (data.status) {
                let msg = 'Pricing successfully updated!';
                if (isGst == 1) {
                    msg += '\n\n(Product routed to Admin Review Bucket for display price verification)';
                }
                alert(msg);
                if (displayInput && data.price) {
                    displayInput.value = parseFloat(data.price).toFixed(2);
                }
            } else {
                alert('Update failed: ' + (data.message || 'Something went wrong'));
            }
        })
        .catch(err => {
            if (btn) { btn.innerHTML = origHtml; btn.disabled = false; }
            console.error(err);
            alert('Error updating pricing. Please check connection and try again.');
        });
    }

    // Clipboard Paste & Drag-Drop support for Edit Product images
    let __editGalleryFiles = [];
    let __editPasteTarget = 'gallery';

    function editUniqueImageFile(blob, prefix = 'pasted-edit', idx = 0) {
        const mime = (blob && blob.type && blob.type.startsWith('image/')) ? blob.type : 'image/png';
        const ext = mime === 'image/jpeg' ? 'jpg' : (mime === 'image/webp' ? 'webp' : 'png');
        return new File([blob], `${prefix}-${Date.now()}-${idx + 1}.${ext}`, { type: mime });
    }

    function editRenderGalleryPreviews() {
        const input = document.getElementById('new_images');
        const preview = document.getElementById('editNewImagesPreview');
        if (!input || !preview) return;
        if (typeof DataTransfer !== 'undefined') {
            const dt = new DataTransfer();
            __editGalleryFiles.forEach(f => dt.items.add(f));
            input.files = dt.files;
        }
        preview.innerHTML = '';
        __editGalleryFiles.forEach((file, idx) => {
            const reader = new FileReader();
            reader.onload = function (ev) {
                const badge = document.createElement('div');
                badge.className = 'position-relative d-inline-block';
                badge.innerHTML = `<img src="${ev.target.result}" width="60" height="60" class="rounded border" style="object-fit:cover;"><button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0" style="width:18px;height:18px;line-height:16px;border-radius:50%;font-size:11px;" onclick="editRemoveStagedGallery(${idx})">&times;</button>`;
                preview.appendChild(badge);
            };
            reader.readAsDataURL(file);
        });
    }

    function editRemoveStagedGallery(idx) {
        __editGalleryFiles.splice(idx, 1);
        editRenderGalleryPreviews();
    }

    function editAppendGalleryFiles(rawFiles) {
        const files = Array.from(rawFiles || []).filter(f => f && f.type && f.type.startsWith('image/'));
        if (files.length === 0) return;
        files.forEach((f, idx) => {
            __editGalleryFiles.push(editUniqueImageFile(f, 'pasted-edit', idx));
        });
        editRenderGalleryPreviews();
        const st = document.getElementById('editPasteStatus');
        if (st) {
            st.textContent = `Staged ${__editGalleryFiles.length} new image(s). Click "Update Product Info" to save.`;
            st.className = 'text-success fw-semibold d-block mt-1';
        }
    }

    function editSetHomeFile(rawFile) {
        const homeEl = document.getElementById('home_image');
        const wrap = document.getElementById('editHomePreviewWrap');
        const img = document.getElementById('editHomePreviewImg');
        const nameEl = document.getElementById('editHomePreviewName');
        if (!homeEl || !rawFile || !rawFile.type || !rawFile.type.startsWith('image/')) return;
        const f = editUniqueImageFile(rawFile, 'pasted-home', 0);
        if (typeof DataTransfer !== 'undefined') {
            const dt = new DataTransfer();
            dt.items.add(f);
            homeEl.files = dt.files;
        }
        if (wrap && img) {
            const reader = new FileReader();
            reader.onload = ev => {
                img.src = ev.target.result;
                if (nameEl) nameEl.textContent = f.name;
                wrap.classList.remove('d-none');
                wrap.classList.add('d-flex');
            };
            reader.readAsDataURL(f);
        }
    }

    async function editPasteClipboardImages(target = 'gallery') {
        __editPasteTarget = target;
        const st = document.getElementById('editPasteStatus');
        if (!navigator.clipboard || typeof navigator.clipboard.read !== 'function') {
            if (st) { st.textContent = 'Press Ctrl+V directly to paste your copied image.'; st.className = 'text-warning fw-semibold d-block mt-1'; }
            return;
        }
        try {
            const items = await navigator.clipboard.read();
            const blobs = [];
            for (const item of items) {
                const t = (item.types || []).find(x => x.startsWith('image/'));
                if (t) blobs.push(await item.getType(t));
            }
            if (blobs.length === 0) {
                if (st) { st.textContent = 'No image in clipboard. Copy an image first, then click Paste.'; st.className = 'text-danger fw-semibold d-block mt-1'; }
                return;
            }
            if (target === 'home') {
                editSetHomeFile(blobs[0]);
            } else {
                editAppendGalleryFiles(blobs);
            }
        } catch (err) {
            if (st) { st.textContent = 'Clipboard permission blocked — press Ctrl+V directly on the page.'; st.className = 'text-warning fw-semibold d-block mt-1'; }
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const newImg = document.getElementById('new_images');
        if (newImg) {
            newImg.addEventListener('change', function () {
                const picked = Array.from(this.files || []).filter(f => f && f.type && f.type.startsWith('image/'));
                picked.forEach(f => {
                    const dup = __editGalleryFiles.some(x => x.name === f.name && x.size === f.size && x.lastModified === f.lastModified);
                    if (!dup) __editGalleryFiles.push(f);
                });
                editRenderGalleryPreviews();
            });
        }
        const homeImg = document.getElementById('home_image');
        if (homeImg) {
            homeImg.addEventListener('focus', () => { __editPasteTarget = 'home'; });
        }
        document.addEventListener('paste', function (e) {
            const cd = e.clipboardData || window.clipboardData;
            if (!cd) return;
            const imgs = [];
            if (cd.items) {
                for (const item of cd.items) {
                    if (item.type && item.type.startsWith('image/')) {
                        const b = item.getAsFile();
                        if (b) imgs.push(b);
                    }
                }
            } else if (cd.files) {
                for (const f of cd.files) {
                    if (f.type && f.type.startsWith('image/')) imgs.push(f);
                }
            }
            if (imgs.length === 0) return;
            e.preventDefault();
            if (__editPasteTarget === 'home') {
                editSetHomeFile(imgs[0]);
                __editPasteTarget = 'gallery';
            } else {
                editAppendGalleryFiles(imgs);
            }
        });
    });
</script>
@endsection
