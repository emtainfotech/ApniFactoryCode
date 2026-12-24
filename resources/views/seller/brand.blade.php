@extends('layout')
@section('title', $title)
@section('content')
<!--start page wrapper -->
<div class="page-wrapper">
    <div class="page-content">

        <!--breadcrumb-->
        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="breadcrumb-title pe-3">Apnifactory</div>
            <div class="ps-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item"><a href="{{ url('seller/dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
                    </ol>
                </nav>
            </div>
        </div>
        <!--end breadcrumb-->

        {{-- Unified Alert Banner --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('warning'))
            <div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('warning') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2"></i>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Add Brand Card -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h5 class="card-title mb-0">Add Your {{ $title }}</h5>
                        <small class="text-muted">Register a brand with sub-categories and upload its logo.</small>
                    </div>
                    <a href="{{ url('seller/category') }}" class="btn btn-sm btn-outline-primary">
                        <i class="fa-solid fa-plus me-1"></i>Add New Category Request
                    </a>
                </div>
                <hr />
                <form action="{{ url('seller/brand') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="maincategoryforajax" class="form-label fw-semibold">Main Category <span class="text-danger">*</span></label>
                            <select class="form-select" name="maincategory" id="maincategoryforajax" required>
                                <option value="">Select Main Category</option>
                                @foreach(Helper::getmaincat() as $midItem)
                                    <option value="{{ $midItem->id }}" {{ old('maincategory', $maincatid) == $midItem->id ? 'selected' : '' }}>
                                        {{ $midItem->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="inputBrandName" class="form-label fw-semibold">{{ $title }} Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" id="inputBrandName" value="{{ old('name') }}" placeholder="Enter {{ $title }} Name" required>
                        </div>

                        <div class="col-md-6">
                            <label for="subcatforajax" class="form-label fw-semibold">Sub Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="subcatforajax" name="category[]" multiple size="5" required>
                                @foreach($categorylist as $caatid)
                                    <option value="{{ $caatid->id }}" {{ collect(old('category', []))->contains($caatid->id) ? 'selected' : '' }}>
                                        {{ $caatid->name }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">Hold Ctrl (Windows) or Cmd (Mac) to select multiple sub-categories.</small>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="inputTrademark" class="form-label fw-semibold">Trademark Number</label>
                                <input type="text" class="form-control" name="tno" id="inputTrademark" value="{{ old('tno') }}" placeholder="Enter {{ $title }} Trademark Number">
                            </div>

                            <div>
                                <label for="addBrandLogoInput" class="form-label fw-semibold">Brand Logo</label>
                                <div class="d-flex align-items-center gap-3">
                                    <img id="addBrandLogoPreview"
                                         src="{{ asset('img/Apni-Factory-3.png') }}"
                                         alt="Brand Logo Preview"
                                         class="rounded border"
                                         style="width: 60px; height: 60px; object-fit: contain; background: #fafafa;" />
                                    <div class="flex-grow-1">
                                        <input type="file" name="image" id="addBrandLogoInput" class="form-control" accept="image/*">
                                        <small class="text-muted">PNG, JPG, WEBP up to 4 MB</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 d-flex justify-content-end mt-2">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fa-solid fa-floppy-disk me-1"></i>Save {{ $title }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Brand Filter -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <h5 class="card-title mb-0">{{ $title }} Filter</h5>
                <hr />
                <form method="GET" action="{{ url('seller/brand') }}" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="filterBrandName" class="form-label fw-semibold">Brand Name</label>
                        <input type="text" class="form-control" id="filterBrandName" name="brand" value="{{ request('brand') }}" placeholder="Enter Brand Name">
                    </div>
                    <div class="col-md-4">
                        <label for="filterCategory" class="form-label fw-semibold">Category</label>
                        <select class="form-select" id="filterCategory" name="srchcategory">
                            <option value="">All Categories</option>
                            @foreach($categorylist as $ctid)
                                <option value="{{ $ctid->id }}" {{ (string) request('srchcategory') === (string) $ctid->id ? 'selected' : '' }}>
                                    {{ $ctid->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-warning px-4">
                            <i class="fa-solid fa-magnifying-glass me-1"></i>Search
                        </button>
                        @if(request()->filled('brand') || request()->filled('srchcategory'))
                            <a href="{{ url('seller/brand') }}" class="btn btn-outline-secondary">Reset</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <!-- Brand List -->
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h5 class="card-title mb-0">{{ $title }} List</h5>
                <hr />
                <style>
                    .brand-list-table {
                        width: 100% !important;
                        table-layout: fixed;
                    }
                    .brand-list-table th,
                    .brand-list-table td {
                        white-space: normal !important;
                        word-wrap: break-word;
                        overflow-wrap: break-word;
                        vertical-align: middle;
                    }
                    .brand-cat-badges {
                        display: flex;
                        flex-wrap: wrap;
                        gap: 4px;
                        max-width: 100%;
                    }
                    .brand-cat-badges .badge {
                        white-space: normal;
                        text-align: left;
                        line-height: 1.25;
                        font-weight: 500;
                    }
                    .brand-action-stack {
                        display: flex;
                        flex-direction: column;
                        gap: 6px;
                        min-width: 118px;
                    }
                    .brand-action-stack form {
                        margin: 0;
                    }
                    .brand-action-stack .btn {
                        width: 100%;
                        font-size: 12px;
                        padding: 5px 10px;
                    }
                </style>
                <div class="table-responsive">
                    <table id="example2" class="table table-striped table-bordered align-middle brand-list-table" style="width:100%; min-width: 820px;">
                        <thead>
                            <tr>
                                <th style="width: 5%;">S.no</th>
                                <th style="width: 12%;">Image</th>
                                <th style="width: 18%;">Name</th>
                                <th style="width: 13%;">Status</th>
                                <th style="width: 12%;">Main Category</th>
                                <th style="width: 24%;">Categories</th>
                                <th style="width: 16%;" class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($list as $key => $lt)
                                @php
                                    $isActive = in_array(strtolower((string) ($lt->status ?? '')), ['1', 'active'], true);
                                    $categories = array_filter(array_map('trim', explode(',', (string) ($lt->categories ?? ''))));
                                    $categoryNames = array_filter(array_map(function ($id) {
                                        return Helper::getcatname($id);
                                    }, $categories));
                                @endphp
                                <tr>
                                    <td>{{ $key + 1 }}</td>
                                    <td class="text-center">
                                        <div class="d-flex flex-column align-items-center gap-1">
                                            <img src="{{ Helper::imageUrl($lt->image) }}"
                                                 onerror="this.onerror=null;this.src='{{ asset('img/Apni-Factory-3.png') }}';"
                                                 alt="{{ $lt->name }}"
                                                 class="rounded border"
                                                 style="width: 64px; height: 64px; object-fit: contain; background: #fafafa;" />
                                            <form action="{{ route('seller.brand.update-image') }}" method="POST" enctype="multipart/form-data" class="brand-image-form mt-1">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="old_image_name" value="{{ $lt->image }}">
                                                <input type="hidden" name="brand_name" value="{{ $lt->name }}">
                                                <input type="hidden" name="mid" value="{{ $lt->mid }}">
                                                <label for="file-{{ $key }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 11px; cursor: pointer; white-space: nowrap;">
                                                    <i class="fa fa-camera me-1"></i><span>Change Image</span>
                                                </label>
                                                <input type="file"
                                                       name="brand_image"
                                                       id="file-{{ $key }}"
                                                       accept="image/*"
                                                       class="d-none"
                                                       onchange="handleBrandImageUpload(this)">
                                            </form>
                                        </div>
                                    </td>
                                    <td>
                                        <strong class="d-block">{{ $lt->name }}</strong>
                                        @if(!empty(trim((string) ($lt->trademarkno ?? ''))) && !in_array(strtolower(trim((string) $lt->trademarkno)), ['na', 'n/a', 'null', '-', 'none', 'nil'], true))
                                            <div class="small text-muted">TM: {{ $lt->trademarkno }}</div>
                                        @else
                                            <div class="small text-danger fw-semibold">Unregistered (No Trademark No.)</div>
                                        @endif
                                        @if(!empty($lt->adminresponse))
                                            <div class="small text-info mt-1">{{ $lt->adminresponse }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @php
                                            $hasTrademark = !empty(trim((string) ($lt->trademarkno ?? '')))
                                                && !in_array(strtolower(trim((string) $lt->trademarkno)), ['na', 'n/a', 'null', '-', 'none', 'nil'], true);
                                            $brandType = (!$hasTrademark && $lt->type !== 'Processing')
                                                ? 'Unregistred'
                                                : ($lt->type ?: ($hasTrademark ? 'Processing' : 'Unregistred'));
                                            $typeBadgeClass = $brandType === 'Registered'
                                                ? 'bg-primary'
                                                : ($brandType === 'Processing' ? 'bg-warning text-dark' : 'bg-danger');
                                        @endphp
                                        <div class="d-flex flex-wrap gap-1 align-items-center">
                                            <span class="badge {{ $typeBadgeClass }}">{{ $brandType === 'Unregistred' ? 'Unregistered' : $brandType }}</span>
                                            @if($isActive)
                                                <span class="badge bg-success">Active</span>
                                            @else
                                                <span class="badge bg-danger">Deactive</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>{{ Helper::getmaincatname($lt->mid) }}</td>
                                    <td>
                                        <div class="brand-cat-badges">
                                            @forelse($categoryNames as $catName)
                                                <span class="badge bg-light text-dark border">{{ $catName }}</span>
                                            @empty
                                                <span class="text-muted">—</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="brand-action-stack">
                                            <button type="button"
                                                    class="btn btn-sm btn-primary btn-edit-brand text-nowrap"
                                                    data-name="{{ $lt->name }}"
                                                    data-mid="{{ $lt->mid }}"
                                                    data-categories="{{ $lt->categories }}"
                                                    data-brand-ids="{{ $lt->brand_ids ?? '' }}"
                                                    data-tno="{{ $lt->trademarkno ?? '' }}"
                                                    data-type="{{ $lt->type ?? 'Processing' }}"
                                                    data-image-url="{{ Helper::imageUrl($lt->image) }}">
                                                <i class="fa-solid fa-pen-to-square me-1"></i>Edit
                                            </button>

                                            <form action="{{ route('seller.brand.toggle-status') }}"
                                                  method="POST"
                                                  data-brand-name="{{ $lt->name }}"
                                                  data-action-label="{{ $isActive ? 'deactivate' : 'activate' }}"
                                                  onsubmit="return confirm('Are you sure you want to ' + this.dataset.actionLabel + ' brand &quot;' + this.dataset.brandName + '&quot;?');">
                                                @csrf
                                                <input type="hidden" name="brand_ids" value="{{ $lt->brand_ids ?? '' }}">
                                                <input type="hidden" name="brand_name" value="{{ $lt->name }}">
                                                <input type="hidden" name="mid" value="{{ $lt->mid }}">
                                                <input type="hidden" name="target_status" value="{{ $isActive ? '0' : '1' }}">
                                                <button type="submit"
                                                        class="btn btn-sm {{ $isActive ? 'btn-warning text-dark' : 'btn-success' }} text-nowrap">
                                                    <i class="fa-solid {{ $isActive ? 'fa-ban' : 'fa-circle-check' }} me-1"></i>{{ $isActive ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>

                                            <form action="{{ route('seller.brand.delete') }}"
                                                  method="POST"
                                                  data-brand-name="{{ $lt->name }}"
                                                  onsubmit="return confirm('Are you sure you want to permanently delete brand &quot;' + this.dataset.brandName + '&quot;? This cannot be undone.');">
                                                @csrf
                                                <input type="hidden" name="brand_ids" value="{{ $lt->brand_ids ?? '' }}">
                                                <input type="hidden" name="brand_name" value="{{ $lt->name }}">
                                                <input type="hidden" name="mid" value="{{ $lt->mid }}">
                                                <button type="submit" class="btn btn-sm btn-danger text-nowrap">
                                                    <i class="fa-solid fa-trash-can me-1"></i>Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>
<!--end page wrapper -->

<!-- Edit Brand Modal -->
<div class="modal fade" id="editBrandModal" tabindex="-1" aria-labelledby="editBrandModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="editBrandForm" action="{{ route('seller.brand.edit') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="original_name" id="editOriginalName">
                <input type="hidden" name="original_mid" id="editOriginalMid">
                <input type="hidden" name="brand_ids" id="editBrandIds">

                <div class="modal-header bg-light">
                    <div>
                        <h5 class="modal-title mb-0" id="editBrandModalLabel">Edit {{ $title }}</h5>
                        <small class="text-muted">Update brand details or categories. Saved edits require Admin approval.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        Editing any field or image sets brand status back to <strong>Processing</strong> until Admin approves it.
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="editMainCategory" class="form-label fw-semibold">Main Category <span class="text-danger">*</span></label>
                            <select class="form-select" name="maincategory" id="editMainCategory" required>
                                <option value="">Select Main Category</option>
                                @foreach(Helper::getmaincat() as $midItem)
                                    <option value="{{ $midItem->id }}">{{ $midItem->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="editBrandName" class="form-label fw-semibold">{{ $title }} Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" id="editBrandName" required placeholder="Enter Brand Name">
                        </div>

                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-semibold mb-0">Sub Categories <span class="text-danger">*</span></label>
                                <div class="small">
                                    <a href="#" id="editSelectAllCats" class="text-decoration-none me-2">Select All</a>
                                    <a href="#" id="editClearCats" class="text-decoration-none text-secondary">Clear</a>
                                </div>
                            </div>
                            <div id="editSubCategoryChecklist"
                                 class="border rounded p-2 bg-light"
                                 style="max-height: 185px; overflow-y: auto;">
                            </div>
                            <div id="editSubcatError" class="text-danger small mt-1 d-none">
                                Please select at least one sub-category.
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="editTrademarkNo" class="form-label fw-semibold">Trademark Number</label>
                                <input type="text" class="form-control" name="tno" id="editTrademarkNo" placeholder="Enter Trademark Number">
                            </div>

                            <div>
                                <label for="editBrandLogoInput" class="form-label fw-semibold">Brand Logo</label>
                                <div class="d-flex align-items-center gap-3">
                                    <img id="editBrandLogoPreview"
                                         src="{{ asset('img/Apni-Factory-3.png') }}"
                                         onerror="this.onerror=null;this.src='{{ asset('img/Apni-Factory-3.png') }}';"
                                         alt="Brand Logo Preview"
                                         class="rounded border"
                                         style="width: 60px; height: 60px; object-fit: contain; background: #fafafa;" />
                                    <div class="flex-grow-1">
                                        <input type="file" name="image" id="editBrandLogoInput" class="form-control" accept="image/*">
                                        <small class="text-muted">Leave blank to keep existing logo (max 4 MB).</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fa-solid fa-paper-plane me-1"></i>Save Changes &amp; Send for Approval
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
var allCategoriesByMainCat = @json($allCategoriesByMainCat ?? []);

document.addEventListener('DOMContentLoaded', function () {
    var addInput = document.getElementById('addBrandLogoInput');
    var addPreview = document.getElementById('addBrandLogoPreview');
    if (addInput && addPreview) {
        addInput.addEventListener('change', function (e) {
            var file = e.target.files && e.target.files[0];
            if (file) {
                addPreview.src = URL.createObjectURL(file);
            }
        });
    }

    var editLogoInput = document.getElementById('editBrandLogoInput');
    var editLogoPreview = document.getElementById('editBrandLogoPreview');
    if (editLogoInput && editLogoPreview) {
        editLogoInput.addEventListener('change', function (e) {
            var file = e.target.files && e.target.files[0];
            if (file) {
                editLogoPreview.src = URL.createObjectURL(file);
            }
        });
    }

    var editMainCategory = document.getElementById('editMainCategory');
    if (editMainCategory) {
        editMainCategory.addEventListener('change', function () {
            renderEditSubCategories(this.value, []);
        });
    }

    var selectAllBtn = document.getElementById('editSelectAllCats');
    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function (e) {
            e.preventDefault();
            document.querySelectorAll('#editSubCategoryChecklist input[type="checkbox"]').forEach(function (cb) {
                cb.checked = true;
            });
        });
    }

    var clearBtn = document.getElementById('editClearCats');
    if (clearBtn) {
        clearBtn.addEventListener('click', function (e) {
            e.preventDefault();
            document.querySelectorAll('#editSubCategoryChecklist input[type="checkbox"]').forEach(function (cb) {
                cb.checked = false;
            });
        });
    }

    var editForm = document.getElementById('editBrandForm');
    if (editForm) {
        editForm.addEventListener('submit', function (e) {
            var checkedCount = document.querySelectorAll('#editSubCategoryChecklist input[type="checkbox"]:checked').length;
            var errEl = document.getElementById('editSubcatError');
            if (checkedCount === 0) {
                e.preventDefault();
                if (errEl) errEl.classList.remove('d-none');
                return false;
            }
            if (errEl) errEl.classList.add('d-none');
        });
    }
});

function renderEditSubCategories(mainCatId, selectedIds) {
    var container = document.getElementById('editSubCategoryChecklist');
    var errEl = document.getElementById('editSubcatError');
    if (errEl) errEl.classList.add('d-none');
    if (!container) return;

    var list = allCategoriesByMainCat[String(mainCatId)] || allCategoriesByMainCat[Number(mainCatId)] || [];
    var selectedSet = {};
    (selectedIds || []).forEach(function (id) {
        var trimmed = String(id).trim();
        if (trimmed) selectedSet[trimmed] = true;
    });

    container.innerHTML = '';
    if (!list.length) {
        container.innerHTML = '<div class="text-muted small py-2 px-1">No sub-categories found for selected main category.</div>';
        return;
    }

    list.forEach(function (cat) {
        var idStr = String(cat.id);
        var wrapper = document.createElement('div');
        wrapper.className = 'form-check mb-1';

        var input = document.createElement('input');
        input.type = 'checkbox';
        input.className = 'form-check-input';
        input.name = 'category[]';
        input.value = idStr;
        input.id = 'editCat_' + idStr;
        input.checked = !!selectedSet[idStr];

        var label = document.createElement('label');
        label.className = 'form-check-label small';
        label.htmlFor = input.id;
        label.textContent = cat.name;

        wrapper.appendChild(input);
        wrapper.appendChild(label);
        container.appendChild(wrapper);
    });
}

document.addEventListener('click', function (e) {
    var btn = e.target.closest('.btn-edit-brand');
    if (!btn) return;

    var name = btn.getAttribute('data-name') || '';
    var mid = btn.getAttribute('data-mid') || '';
    var categoriesRaw = btn.getAttribute('data-categories') || '';
    var brandIds = btn.getAttribute('data-brand-ids') || '';
    var tno = btn.getAttribute('data-tno') || '';
    var imageUrl = btn.getAttribute('data-image-url') || "{{ asset('img/Apni-Factory-3.png') }}";

    document.getElementById('editOriginalName').value = name;
    document.getElementById('editOriginalMid').value = mid;
    document.getElementById('editBrandIds').value = brandIds;
    document.getElementById('editBrandName').value = name;
    document.getElementById('editMainCategory').value = mid;
    document.getElementById('editTrademarkNo').value = tno;
    document.getElementById('editBrandLogoPreview').src = imageUrl;
    document.getElementById('editBrandLogoInput').value = '';

    var selectedCats = categoriesRaw.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
    renderEditSubCategories(mid, selectedCats);

    var modalEl = document.getElementById('editBrandModal');
    if (window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    } else if (window.jQuery && typeof window.jQuery(modalEl).modal === 'function') {
        window.jQuery(modalEl).modal('show');
    }
});

function handleBrandImageUpload(input) {
    if (!input.files || !input.files[0]) {
        return;
    }
    var form = input.form;
    var label = form.querySelector('label span');
    if (label) {
        label.textContent = 'Uploading...';
    }
    form.submit();
}
</script>
@endsection
