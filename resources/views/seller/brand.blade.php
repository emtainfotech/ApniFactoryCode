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
                <div class="table-responsive">
                    <table id="example2" class="table table-striped table-bordered align-middle" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 60px;">S.no</th>
                                <th style="width: 150px;">Image</th>
                                <th style="width: 180px;">Name</th>
                                <th style="width: 160px;">Status</th>
                                <th style="width: 160px;">Main Category</th>
                                <th>Categories</th>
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
                                                 style="width: 72px; height: 72px; object-fit: contain; background: #fafafa;" />
                                            <form action="{{ route('seller.brand.update-image') }}" method="POST" enctype="multipart/form-data" class="brand-image-form mt-1">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="old_image_name" value="{{ $lt->image }}">
                                                <input type="hidden" name="brand_name" value="{{ $lt->name }}">
                                                <input type="hidden" name="mid" value="{{ $lt->mid }}">
                                                <label for="file-{{ $key }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 11px; cursor: pointer;">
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
                                        <strong>{{ $lt->name }}</strong>
                                        @if(!empty($lt->adminresponse))
                                            <div class="small text-info mt-1">{{ $lt->adminresponse }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="text-muted small">{{ $lt->type ?: 'Brand' }}</span> /
                                        @if($isActive)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-danger">Deactive</span>
                                        @endif
                                    </td>
                                    <td>{{ Helper::getmaincatname($lt->mid) }}</td>
                                    <td>
                                        @forelse($categoryNames as $catName)
                                            <span class="badge bg-light text-dark border me-1 mb-1">{{ $catName }}</span>
                                        @empty
                                            <span class="text-muted">—</span>
                                        @endforelse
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

<script>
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
