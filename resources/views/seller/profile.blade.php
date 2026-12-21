@extends('layout')
@section('title', $title ?? 'Company Profile')
@section('content')

@php
    $user = Auth::user();
    $logoRaw = trim((string) ($detail->logo ?? ($user->profilephoto ?? '')));
    $logoUrl = $logoRaw !== '' ? \App\Helper\Helper::imageUrl($logoRaw) : asset('public/img/Apni-Factory-3.png');
    $bannerRaw = trim((string) ($detail->photo ?? ''));
    $bannerUrl = $bannerRaw !== '' ? \App\Helper\Helper::imageUrl($bannerRaw) : '';
    $isActiveCompany = in_array(strtolower(trim((string) ($detail->status ?? 'Active'))), ['1', 'active', 'true'], true);
    $isPurchasable = $detail->allow_purchase === null ? true : (bool) $detail->allow_purchase;
    $locationSummary = collect([
        $detail->city ?? '',
        (($detail->state ?? '') !== 'NA' ? ($detail->state ?? '') : ''),
        (!empty($detail->pincode) && (string) $detail->pincode !== '0' ? (string) $detail->pincode : ''),
    ])->filter()->implode(', ');
    $gstAddrDetails = is_array($detail->gst_address_details ?? null) ? $detail->gst_address_details : [];
@endphp

<style>
    .sp-wrap { max-width: 1180px; margin: 0 auto 48px; }
    .sp-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 55%, #0284c7 100%);
        border-radius: 18px;
        padding: 26px 28px;
        color: #ffffff;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16);
        margin-bottom: 24px;
    }
    .sp-hero-logo {
        width: 92px;
        height: 92px;
        border-radius: 16px;
        background: #ffffff;
        padding: 6px;
        object-fit: contain;
        border: 2px solid rgba(255, 255, 255, 0.35);
        flex-shrink: 0;
    }
    .sp-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 600;
        background: rgba(255, 255, 255, 0.14);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.22);
    }
    .sp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
        margin-bottom: 22px;
        overflow: hidden;
    }
    .sp-card-header {
        padding: 15px 22px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .sp-card-title {
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 9px;
    }
    .sp-icon-badge {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        flex-shrink: 0;
    }
    .sp-card-body { padding: 22px; }
    .sp-info-tile {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 14px;
        height: 100%;
    }
    .sp-info-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 3px;
    }
    .sp-info-val {
        font-size: 13.5px;
        font-weight: 600;
        color: #0f172a;
        word-break: break-word;
    }
    .sp-media-preview-square {
        width: 150px;
        height: 150px;
        border-radius: 14px;
        border: 2px dashed #cbd5e1;
        background: #ffffff;
        padding: 6px;
        object-fit: contain;
    }
    .sp-media-preview-banner {
        width: 100%;
        aspect-ratio: 2 / 1;
        border-radius: 14px;
        border: 1px solid #cbd5e1;
        background: #0f172a;
        object-fit: cover;
    }
    .sp-note-box {
        font-size: 12px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e3a8a;
        border-radius: 10px;
        padding: 10px 12px;
        line-height: 1.5;
    }
</style>

<div class="page-wrapper">
    <div class="page-content">
        <div class="sp-wrap">

            <!-- Breadcrumb -->
            <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
                <div class="breadcrumb-title pe-3">Seller Portal</div>
                <div class="ps-3">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 p-0">
                            <li class="breadcrumb-item"><a href="{{ url('seller/dashboard') }}"><i class="bx bx-home-alt"></i></a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $title ?? 'Company Profile' }}</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <!-- Alerts -->
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3">
                    <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3">
                    @foreach($errors->all() as $error)
                        <div><i class="fa-solid fa-triangle-exclamation me-2"></i>{{ $error }}</div>
                    @endforeach
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <!-- ── TOP COMPANY HERO SUMMARY ── -->
            <div class="sp-hero">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
                    <div class="d-flex align-items-center gap-3">
                        <img src="{{ $logoUrl }}" alt="{{ $detail->name ?? 'Company Logo' }}" class="sp-hero-logo">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <h3 class="mb-0 text-white fw-bold">{{ $detail->name ?: ($user->name ?? 'Seller Company') }}</h3>
                                <span class="badge {{ $isActiveCompany ? 'bg-success' : 'bg-danger' }}">
                                    {{ $isActiveCompany ? 'Active Store' : 'Inactive Store' }}
                                </span>
                                @if(!empty($detail->gst_status))
                                    <span class="badge bg-info text-dark">GST: {{ $detail->gst_status }}</span>
                                @endif
                            </div>
                            <div class="small opacity-90 mb-2">
                                @if(!empty($detail->gst_legal_name))
                                    <span><strong>Legal Name:</strong> {{ $detail->gst_legal_name }}</span> &bull;
                                @endif
                                <span><strong>Owner:</strong> {{ $user->name ?? 'N/A' }}</span> &bull;
                                <span><strong>Category:</strong> {{ $mainCategoryName ?? 'N/A' }}</span>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="sp-pill"><i class="fa-solid fa-percent"></i> Commission: {{ number_format((float) ($detail->comission ?? 0), 2) }}%</span>
                                <span class="sp-pill"><i class="fa-solid fa-indian-rupee-sign"></i> Min Order: ₹{{ number_format((float) ($detail->minordervalue ?? 0), 2) }}</span>
                                <span class="sp-pill">
                                    <i class="fa-solid {{ $isPurchasable ? 'fa-bag-shopping' : 'fa-eye' }}"></i>
                                    {{ $isPurchasable ? 'Live Purchases Enabled' : 'Demo / Preview Mode' }}
                                </span>
                                @if(!empty($detail->created_at))
                                    <span class="sp-pill"><i class="fa-regular fa-calendar"></i> Joined {{ \App\Helper\Helper::formatIndianDateTime($detail->created_at, 'd M Y', '', false) }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- ── LEFT COLUMN (7 COLS): BUSINESS IDENTITY, GST & ADDRESS, MOV & PASSWORD ── -->
                <div class="col-lg-7">

                    <!-- Card 1: Registered Business & Contact Details -->
                    <div class="sp-card">
                        <div class="sp-card-header">
                            <h5 class="sp-card-title">
                                <span class="sp-icon-badge" style="background:#dbeafe;color:#1d4ed8;"><i class="fa-solid fa-building"></i></span>
                                Business &amp; Contact Information
                            </h5>
                            <span class="badge bg-light text-secondary border">Read-Only Identity</span>
                        </div>
                        <div class="sp-card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="sp-info-tile">
                                        <div class="sp-info-label">Company / Trade Name</div>
                                        <div class="sp-info-val">{{ $detail->name ?: 'N/A' }}</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="sp-info-tile">
                                        <div class="sp-info-label">Authorized Person</div>
                                        <div class="sp-info-val">{{ $user->name ?? 'N/A' }}</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="sp-info-tile">
                                        <div class="sp-info-label">Registered Email</div>
                                        <div class="sp-info-val">{{ $detail->email ?: ($user->email ?? 'N/A') }}</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="sp-info-tile">
                                        <div class="sp-info-label">Primary Mobile / WhatsApp</div>
                                        <div class="sp-info-val">{{ $detail->mobile ?: 'N/A' }}</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="sp-info-tile">
                                        <div class="sp-info-label">PAN Number</div>
                                        <div class="sp-info-val font-monospace">{{ $extractedPan !== '' ? $extractedPan : 'N/A' }}</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="sp-info-tile">
                                        <div class="sp-info-label">CRN Number</div>
                                        <div class="sp-info-val font-monospace">{{ !empty($detail->crn) && $detail->crn !== '0' ? $detail->crn : 'NA' }}</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="sp-info-tile">
                                        <div class="sp-info-label">Location</div>
                                        <div class="sp-info-val">{{ $locationSummary !== '' ? $locationSummary : 'N/A' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card 2: Verified WhatsApp, GSTIN & Official Taxpayer Profile -->
                    <div class="sp-card">
                        <div class="sp-card-header">
                            <h5 class="sp-card-title">
                                <span class="sp-icon-badge" style="background:#dcfce7;color:#15803d;"><i class="fa-solid fa-shield-check"></i></span>
                                Verified WhatsApp, GSTIN &amp; Taxpayer Profile
                            </h5>
                            @if(!empty($detail->gst_verified_at))
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    Verified {{ \App\Helper\Helper::formatIndianDateTime($detail->gst_verified_at, 'd M Y', '', false) }}
                                </span>
                            @endif
                        </div>
                        <div class="sp-card-body">
                            @if(!empty($detail->gst_legal_name) || !empty($detail->address))
                                <div class="p-3 mb-4 rounded-3 border bg-light">
                                    <div class="fw-bold text-dark small text-uppercase mb-2">
                                        <i class="fa-solid fa-file-invoice me-1 text-primary"></i> Official GSTN &amp; Registered Principal Address
                                    </div>
                                    <div class="row g-2 small">
                                        @if(!empty($detail->gst_legal_name))<div class="col-md-6"><strong>Legal Name:</strong> {{ $detail->gst_legal_name }}</div>@endif
                                        @if(!empty($detail->gst_trade_name))<div class="col-md-6"><strong>Trade Name:</strong> {{ $detail->gst_trade_name }}</div>@endif
                                        @if(!empty($detail->gst_status))<div class="col-md-4"><strong>GSTIN Status:</strong> {{ $detail->gst_status }}</div>@endif
                                        @if(!empty($detail->gst_taxpayer_type))<div class="col-md-4"><strong>Taxpayer Type:</strong> {{ $detail->gst_taxpayer_type }}</div>@endif
                                        @if(!empty($detail->gst_registration_date))<div class="col-md-4"><strong>Reg. Date:</strong> {{ $detail->gst_registration_date }}</div>@endif
                                        @if(!empty($detail->gst_constitution))<div class="col-md-6"><strong>Constitution:</strong> {{ $detail->gst_constitution }}</div>@endif
                                        @if(!empty($detail->gst_einvoice_status))<div class="col-md-6"><strong>E-Invoice Status:</strong> {{ $detail->gst_einvoice_status }}</div>@endif
                                        @if(!empty($detail->gst_nature_of_business))<div class="col-12"><strong>Nature of Business:</strong> {{ $detail->gst_nature_of_business }}</div>@endif
                                        @if(!empty($detail->gst_state_jurisdiction))<div class="col-md-6"><strong>State Jurisdiction:</strong> {{ $detail->gst_state_jurisdiction }}</div>@endif
                                        @if(!empty($detail->gst_central_jurisdiction))<div class="col-md-6"><strong>Central Jurisdiction:</strong> {{ $detail->gst_central_jurisdiction }}</div>@endif
                                        @if(!empty($detail->address))<div class="col-12 pt-1 border-top mt-2"><strong>Principal Address:</strong> {{ $detail->address }}</div>@endif
                                    </div>
                                </div>
                            @endif

                            <form method="post" action="{{ url('seller/profile', $detail->id ?? 0) }}">
                                @csrf
                                <input type="hidden" name="action" value="contact_gst_update">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small">WhatsApp / Mobile Number</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" name="mobile" id="sellerProfileMobile" value="{{ $detail->mobile ?? '' }}" placeholder="10-digit WhatsApp mobile">
                                            <button type="button" class="btn btn-outline-success" id="btnSendProfileWaOtp">Send OTP</button>
                                        </div>
                                        <small id="profileWaOtpMsg" class="d-block mt-1"></small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small">GSTIN Number</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control text-uppercase font-monospace" name="gst" id="sellerProfileGst" value="{{ $detail->gst ?? '' }}" placeholder="15-digit GSTIN">
                                            <button type="button" class="btn btn-outline-primary" id="btnVerifyProfileGst">Verify GST</button>
                                        </div>
                                        <small id="profileGstMsg" class="d-block mt-1"></small>
                                    </div>
                                    <div class="col-12 d-none" id="profileWaOtpBox">
                                        <label class="form-label fw-semibold small">Enter WhatsApp OTP (Required when changing mobile)</label>
                                        <input type="text" class="form-control" name="otp" placeholder="Enter 4-digit OTP">
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary btn-sm px-3">
                                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Contact / GST Details
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Card 3: Minimum Order Value & Account Security -->
                    <div class="row g-4">
                        <div class="col-md-5">
                            <div class="sp-card h-100">
                                <div class="sp-card-header">
                                    <h5 class="sp-card-title">
                                        <span class="sp-icon-badge" style="background:#fef3c7;color:#92400e;"><i class="fa-solid fa-cart-shopping"></i></span>
                                        Min Order Value
                                    </h5>
                                </div>
                                <div class="sp-card-body">
                                    <form method="post" action="{{ url('seller/profile', $detail->id ?? 0) }}">
                                        @csrf
                                        <input type="hidden" name="action" value="minordervalue">
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold small">Minimum Order Threshold (₹)</label>
                                            <input type="number" step="0.01" min="0" class="form-control" name="minvalue" value="{{ $detail->minordervalue ?? 0 }}" required>
                                            <small class="text-muted">Buyers must meet this order value before checkout.</small>
                                        </div>
                                        <button type="submit" class="btn btn-dark btn-sm w-100">Update Min Order Value</button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-7">
                            <div class="sp-card h-100">
                                <div class="sp-card-header">
                                    <h5 class="sp-card-title">
                                        <span class="sp-icon-badge" style="background:#fee2e2;color:#b91c1c;"><i class="fa-solid fa-key"></i></span>
                                        Change Account Password
                                    </h5>
                                </div>
                                <div class="sp-card-body">
                                    <form method="post" action="{{ url('seller/profile', $detail->id ?? 0) }}">
                                        @csrf
                                        <input type="hidden" name="action" value="passwordupdate">
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold small">Current Password</label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="spOldPwd" name="currentpassword" placeholder="Enter current password" autocomplete="current-password" required>
                                                <button type="button" class="btn btn-outline-secondary" onclick="togglePwdVisibility('spOldPwd', this)"><i class="fa-regular fa-eye"></i></button>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold small">New Password</label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="spNewPwd" name="newpassword" placeholder="Enter new password (min 6 chars)" autocomplete="new-password" minlength="6" required>
                                                <button type="button" class="btn btn-outline-secondary" onclick="togglePwdVisibility('spNewPwd', this)"><i class="fa-regular fa-eye"></i></button>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm w-100">Update Password</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ── RIGHT COLUMN (5 COLS): COMPANY LOGO (500x500) & STORE BANNER (ADMIN ONLY OR OCR-MODERATED) ── -->
                <div class="col-lg-5">

                    <!-- Card 4: Company Logo / Profile Photo (500x500 + Contact Info Check) -->
                    <div class="sp-card">
                        <div class="sp-card-header">
                            <h5 class="sp-card-title">
                                <span class="sp-icon-badge" style="background:#ede9fe;color:#5b21b6;"><i class="fa-solid fa-image"></i></span>
                                Company Logo / Profile Photo
                            </h5>
                            <span class="badge bg-primary">500 &times; 500 px</span>
                        </div>
                        <div class="sp-card-body">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <img src="{{ $logoUrl }}" id="logoPreviewImg" alt="Company Logo" class="sp-media-preview-square">
                                <div class="small text-muted">
                                    <div class="fw-bold text-dark mb-1">Logo Specifications</div>
                                    <ul class="ps-3 mb-0">
                                        <li>Dimensions: <strong>Strictly 500 &times; 500 px</strong> (1:1 Square)</li>
                                        <li>Format: JPG, PNG, or WEBP (Max 2 MB)</li>
                                        <li>Displayed in Portal Header, Invoices &amp; Admin Directory</li>
                                    </ul>
                                </div>
                            </div>

                            <div class="sp-note-box mb-3">
                                <i class="fa-solid fa-ban text-danger me-1"></i>
                                <strong>Important Policy:</strong> Upload a clean logo <strong>without</strong> any phone number, email address, or physical address. Images containing contact details will be automatically rejected.
                            </div>

                            <form id="logoUploadForm" method="post" enctype="multipart/form-data" action="{{ url('seller/profile', $detail->id ?? 0) }}">
                                @csrf
                                <input type="hidden" name="action" value="update_logo">
                                <input type="hidden" name="ocr_text" id="logoOcrTextInput" value="">
                                <div class="mb-2">
                                    <label class="form-label fw-semibold small">Upload New Logo (500 &times; 500 px)</label>
                                    <input type="file" class="form-control" id="companyLogoFileInput" name="company_logo" accept="image/jpeg,image/png,image/webp" required>
                                    <small id="logoDimFeedback" class="d-block mt-1"></small>
                                </div>
                                <button type="submit" id="btnSubmitLogo" class="btn btn-warning fw-semibold w-100 mt-2">
                                    <i class="fa-solid fa-upload me-1"></i> Upload Company Logo (500 &times; 500)
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Card 5: Store Banner (1000x500 — Admin-Only by default, or OCR-moderated if enabled by Admin) -->
                    <div class="sp-card">
                        <div class="sp-card-header">
                            <h5 class="sp-card-title">
                                <span class="sp-icon-badge" style="background:#cffafe;color:#0e7490;"><i class="fa-solid fa-panorama"></i></span>
                                App Store Banner
                            </h5>
                            <span class="badge {{ !empty($allowSellerBannerUpload) ? 'bg-success' : 'bg-secondary' }}">
                                {{ !empty($allowSellerBannerUpload) ? '1000 × 500 px' : 'Admin Managed (1000 × 500 px)' }}
                            </span>
                        </div>
                        <div class="sp-card-body">
                            @if($bannerUrl !== '')
                                <img src="{{ $bannerUrl }}" id="bannerPreviewImg" alt="Store Banner" class="sp-media-preview-banner mb-3">
                            @else
                                <div class="sp-media-preview-banner d-flex align-items-center justify-content-center text-white-50 mb-3" style="background:#1e293b;">
                                    <div class="text-center p-3">
                                        <i class="fa-solid fa-image fs-3 mb-1 d-block"></i>
                                        <span class="small">No Store Banner uploaded yet</span>
                                    </div>
                                </div>
                            @endif

                            @if(empty($allowSellerBannerUpload))
                                <div class="alert alert-warning border mb-0 small">
                                    <div class="fw-bold mb-1"><i class="fa-solid fa-lock me-1"></i> Admin Panel Only Upload</div>
                                    Company Store Banners are uploaded exclusively from the <strong>Admin Panel</strong> to match the app's Store Hero Banner size (<strong>1000 &times; 500 px, 2:1 Landscape</strong>) and ensure zero contact details appear inside banners.
                                </div>
                            @else
                                <div class="sp-note-box mb-3">
                                    <i class="fa-solid fa-ruler-combined me-1"></i>
                                    <strong>Required Banner Size:</strong> Strictly <strong>1000 &times; 500 px</strong> (2:1 Landscape matching Mobile &amp; Web App Store Hero card, Max 2 MB). Upload <strong>without</strong> any phone number, email address, or physical address.
                                </div>

                                <form id="bannerUploadForm" method="post" enctype="multipart/form-data" action="{{ url('seller/profile', $detail->id ?? 0) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="update_banner">
                                    <input type="hidden" name="ocr_text" id="bannerOcrTextInput" value="">
                                    <div class="mb-2">
                                        <label class="form-label fw-semibold small">Upload Store Banner (1000 &times; 500 px)</label>
                                        <input type="file" class="form-control" id="companyBannerFileInput" name="banner_image" accept="image/jpeg,image/png,image/webp" required>
                                        <small id="bannerDimFeedback" class="d-block mt-1"></small>
                                    </div>
                                    <button type="submit" id="btnSubmitBanner" class="btn btn-success fw-semibold w-100 mt-2">
                                        <i class="fa-solid fa-upload me-1"></i> Upload Store Banner (1000 &times; 500)
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<!-- Optional client-side Tesseract.js OCR pre-scan (graceful fallback if offline/blocked; server enforces too) -->
<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js" defer></script>
<script>
function togglePwdVisibility(inputId, btn) {
    const el = document.getElementById(inputId);
    if (!el) return;
    const isPwd = el.type === 'password';
    el.type = isPwd ? 'text' : 'password';
    if (btn) {
        btn.innerHTML = isPwd ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    function detectProhibitedTextClient(text) {
        if (!text) return [];
        const issues = [];
        if (/[A-Z0-9._%+\-]+\s*(?:@|\(at\)|\[at\])\s*[A-Z0-9.\-]+\s*(?:\.|\(dot\)|\[dot\])\s*[A-Z]{2,}/i.test(text)) {
            issues.push('email address');
        }
        if (/(?:\+?91[\s.\-]*)?(?:0[\s.\-]*)?[6-9](?:[\s.\-]*\d){9}/.test(text) || /(?:\b1800|\b1860|0\d{2,4})[\s.\-]*\d{3,4}[\s.\-]*\d{3,4}/.test(text)) {
            issues.push('phone number');
        }
        if (/(?:address|pin\s*code|industrial\s*area|plot\s*no|shop\s*no|sector[\s\-]*\d+)/i.test(text)) {
            issues.push('address');
        }
        return issues;
    }

    function wireMediaValidator(opts) {
        const inputEl = document.getElementById(opts.inputId);
        const feedbackEl = document.getElementById(opts.feedbackId);
        const previewEl = document.getElementById(opts.previewId);
        const ocrHiddenEl = document.getElementById(opts.ocrHiddenId);
        const submitBtn = document.getElementById(opts.submitBtnId);
        const formEl = document.getElementById(opts.formId);
        if (!inputEl || !formEl) return;

        let dimValid = false;
        let ocrBlocked = false;

        inputEl.addEventListener('change', function () {
            dimValid = false;
            ocrBlocked = false;
            if (ocrHiddenEl) ocrHiddenEl.value = '';
            if (feedbackEl) feedbackEl.innerHTML = '';

            const file = this.files && this.files[0];
            if (!file) return;

            if (file.size > 2 * 1024 * 1024) {
                if (feedbackEl) feedbackEl.innerHTML = '<span class="text-danger fw-semibold">File exceeds 2 MB limit. Please upload a compressed image.</span>';
                return;
            }

            const reader = new FileReader();
            reader.onload = function (e) {
                const img = new Image();
                img.onload = function () {
                    const w = img.naturalWidth;
                    const h = img.naturalHeight;
                    if (w !== opts.reqW || h !== opts.reqH) {
                        dimValid = false;
                        if (feedbackEl) {
                            feedbackEl.innerHTML = '<span class="text-danger fw-semibold">Invalid size: ' + w + ' &times; ' + h + ' px. Required strictly ' + opts.reqW + ' &times; ' + opts.reqH + ' px.</span>';
                        }
                        return;
                    }
                    dimValid = true;
                    if (previewEl) previewEl.src = e.target.result;
                    if (feedbackEl) {
                        feedbackEl.innerHTML = '<span class="text-success fw-semibold">Size verified (' + w + ' &times; ' + h + ' px). Scanning image text...</span>';
                    }

                    if (typeof Tesseract !== 'undefined' && {{ !empty($contactModerationEnabled) ? 'true' : 'false' }}) {
                        if (submitBtn) submitBtn.disabled = true;
                        Tesseract.recognize(e.target.result, 'eng')
                            .then(function (result) {
                                const text = (result && result.data && result.data.text) ? result.data.text.trim() : '';
                                if (ocrHiddenEl) ocrHiddenEl.value = text;
                                const found = detectProhibitedTextClient(text);
                                if (found.length > 0) {
                                    ocrBlocked = true;
                                    if (feedbackEl) {
                                        feedbackEl.innerHTML = '<span class="text-danger fw-bold">Rejected: Detected ' + found.join(', ') + ' in image. Upload a clean photo without phone number, address, or email.</span>';
                                    }
                                } else if (feedbackEl) {
                                    feedbackEl.innerHTML = '<span class="text-success fw-semibold">Verified (' + w + ' &times; ' + h + ' px) &mdash; Ready to upload!</span>';
                                }
                            })
                            .catch(function () {
                                if (feedbackEl) feedbackEl.innerHTML = '<span class="text-success fw-semibold">Size verified (' + w + ' &times; ' + h + ' px). Ready to upload.</span>';
                            })
                            .finally(function () {
                                if (submitBtn) submitBtn.disabled = false;
                            });
                    } else if (feedbackEl) {
                        feedbackEl.innerHTML = '<span class="text-success fw-semibold">Size verified (' + w + ' &times; ' + h + ' px). Ready to upload.</span>';
                    }
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        });

        formEl.addEventListener('submit', function (ev) {
            if (!inputEl.files || !inputEl.files[0]) return;
            if (!dimValid) {
                ev.preventDefault();
                alert('Image dimensions must be strictly ' + opts.reqW + ' × ' + opts.reqH + ' px.');
                return false;
            }
            if (ocrBlocked) {
                ev.preventDefault();
                alert('This photo was rejected because a phone number, email address, or address was detected. Please upload a clean photo without phone number, address, or email.');
                return false;
            }
        });
    }

    wireMediaValidator({
        inputId: 'companyLogoFileInput',
        feedbackId: 'logoDimFeedback',
        previewId: 'logoPreviewImg',
        ocrHiddenId: 'logoOcrTextInput',
        submitBtnId: 'btnSubmitLogo',
        formId: 'logoUploadForm',
        reqW: 500,
        reqH: 500
    });

    wireMediaValidator({
        inputId: 'companyBannerFileInput',
        feedbackId: 'bannerDimFeedback',
        previewId: 'bannerPreviewImg',
        ocrHiddenId: 'bannerOcrTextInput',
        submitBtnId: 'btnSubmitBanner',
        formId: 'bannerUploadForm',
        reqW: 1000,
        reqH: 500
    });

    const verifyBtn = document.getElementById('btnVerifyProfileGst');
    if (verifyBtn) {
        verifyBtn.addEventListener('click', function () {
            const gst = document.getElementById('sellerProfileGst').value.trim().toUpperCase();
            const msgEl = document.getElementById('profileGstMsg');
            if (!gst) { msgEl.innerHTML = '<span class="text-danger">Enter GST number first.</span>'; return; }
            verifyBtn.disabled = true; verifyBtn.textContent = 'Verifying...';
            fetch('/verify-gst', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ gst: gst })
            }).then(r => r.json()).then(res => {
                verifyBtn.disabled = false; verifyBtn.textContent = 'Verify GST';
                if (res.status && res.data) {
                    const details = [
                        res.data.legal_name || res.data.company_name || gst,
                        res.data.gst_status,
                        res.data.taxpayer_type,
                        res.data.registration_date ? ('Reg: ' + res.data.registration_date) : '',
                        res.data.address,
                        [res.data.city, res.data.state, res.data.pincode].filter(Boolean).join(', ')
                    ].filter(Boolean).join(' | ');
                    msgEl.innerHTML = '<span class="text-success fw-bold">Verified: ' + details + ' (Click Save Contact / GST Details below)</span>';
                } else {
                    msgEl.innerHTML = '<span class="text-danger">' + (res.message || 'GST verification failed') + '</span>';
                }
            }).catch(() => { verifyBtn.disabled = false; verifyBtn.textContent = 'Verify GST'; });
        });
    }

    const otpBtn = document.getElementById('btnSendProfileWaOtp');
    if (otpBtn) {
        otpBtn.addEventListener('click', function () {
            const mobile = document.getElementById('sellerProfileMobile').value.trim();
            const msgEl = document.getElementById('profileWaOtpMsg');
            if (!mobile) { msgEl.innerHTML = '<span class="text-danger">Enter mobile number first.</span>'; return; }
            otpBtn.disabled = true; otpBtn.textContent = 'Sending...';
            fetch('/api/sendotp', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ emailmobile: mobile, sendon: 'mobile' })
            }).then(r => r.json()).then(res => {
                otpBtn.disabled = false; otpBtn.textContent = 'Resend OTP';
                document.getElementById('profileWaOtpBox').classList.remove('d-none');
                let hint = res.whatsapp_sent ? 'OTP sent via WhatsApp.' : (res.msg || 'OTP generated.');
                if (res.data && res.data.otp) hint += ' (Dev OTP: ' + res.data.otp + ')';
                msgEl.innerHTML = '<span class="text-success">' + hint + '</span>';
            }).catch(() => { otpBtn.disabled = false; otpBtn.textContent = 'Send OTP'; });
        });
    }
});
</script>

@endsection
