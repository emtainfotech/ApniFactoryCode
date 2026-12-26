@extends('layouts.auth')

@section('title', 'Register Factory — Apni Factory')
@section('card_max_width', '680px')
@section('hero_title', 'Onboard your factory on Apni Factory.')
@section('hero_subtitle', 'Register with your Main Category and GST number to start selling directly to verified dealers and contractors.')

@section('content')
    <h2 class="af-heading">Create Seller Account</h2>
    <p class="af-subheading">Complete your factory profile and verify your Email &amp; WhatsApp mobile.</p>

    <div id="formAlertBox" class="alert alert-danger py-2 px-3 small rounded-3 mb-3 d-none" role="alert"></div>

    @if ($errors->any())
        <div class="alert alert-danger py-2 px-3 small rounded-3 mb-3" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" id="registerForm" novalidate>
        @csrf
        <input type="hidden" name="email_verified" id="emailVerifiedInput" value="{{ old('email_verified', '0') }}">
        <input type="hidden" name="mobile_verified" id="mobileVerifiedInput" value="{{ old('mobile_verified', '0') }}">

        <div class="af-section-label">1. Factory &amp; Business Details</div>

        <div class="row g-3">
            <!-- Main Category -->
            <div class="col-12">
                <label for="inputMainCategory" class="af-label">
                    <span>Main Category <span class="text-danger">*</span></span>
                    <span class="af-optional-tag">{{ $mainCategories->count() }} Active Categories</span>
                </label>
                <select name="category_id"
                        id="inputMainCategory"
                        class="form-select af-select @error('category_id') is-invalid @enderror"
                        required>
                    <option value="" disabled {{ old('category_id') ? '' : 'selected' }}>
                        Select Main Category
                    </option>
                    @foreach($mainCategories as $category)
                        <option value="{{ $category->id }}" {{ (string) old('category_id') === (string) $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                    <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div>
                @enderror
            </div>

            <!-- GST Number -->
            <div class="col-md-6">
                <label for="inputgst" class="af-label">
                    <span>GST Number <span class="text-danger">*</span></span>
                </label>
                <div class="af-input-group @error('gstno') is-invalid @enderror">
                    <input type="text"
                           class="form-control text-uppercase"
                           id="inputgst"
                           name="gstno"
                           maxlength="15"
                           placeholder="15-Digit GSTIN"
                           value="{{ old('gstno') }}"
                           required>
                    <button type="button" class="af-inline-action-btn" id="verifyGSTBtn">Verify</button>
                </div>
                <small id="gstMessage" class="af-status-hint"></small>
                @error('gstno')
                    <div class="text-danger small fw-semibold">{{ $message }}</div>
                @enderror
            </div>

            <!-- Owner / Authorized Name -->
            <div class="col-md-6">
                <label for="inputFirstName" class="af-label">
                    <span>Full Name <span class="text-danger">*</span></span>
                </label>
                <input type="text"
                       name="name"
                       class="form-control af-input @error('name') is-invalid @enderror"
                       id="inputFirstName"
                       placeholder="Authorized Person Name"
                       value="{{ old('name') }}"
                       required>
                @error('name')
                    <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div>
                @enderror
            </div>

            <!-- Company Name -->
            <div class="col-md-6">
                <label for="inputCompanyName" class="af-label">
                    <span>Company / Factory Name <span class="text-danger">*</span></span>
                </label>
                <input type="text"
                       name="cmpname"
                       class="form-control af-input @error('cmpname') is-invalid @enderror"
                       id="inputCompanyName"
                       placeholder="Registered Factory / Firm Name"
                       value="{{ old('cmpname') }}"
                       required>
                @error('cmpname')
                    <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div>
                @enderror
            </div>

            <!-- City -->
            <div class="col-md-4">
                <label for="inputcity" class="af-label">
                    <span>City <span class="text-danger">*</span></span>
                </label>
                <input type="text"
                       class="form-control af-input @error('city') is-invalid @enderror"
                       id="inputcity"
                       name="city"
                       placeholder="Factory City"
                       value="{{ old('city') }}"
                       required>
                @error('city')
                    <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div>
                @enderror
            </div>

            <!-- State -->
            <div class="col-md-4">
                <label for="inputState" class="af-label">
                    <span>State</span>
                </label>
                <input type="text"
                       class="form-control af-input @error('state') is-invalid @enderror"
                       id="inputState"
                       name="state"
                       placeholder="State (auto-filled)"
                       value="{{ old('state') }}">
                @error('state')
                    <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div>
                @enderror
            </div>

            <!-- Pincode -->
            <div class="col-md-4">
                <label for="inputPincode" class="af-label">
                    <span>Pincode</span>
                </label>
                <input type="text"
                       class="form-control af-input @error('pincode') is-invalid @enderror"
                       id="inputPincode"
                       name="pincode"
                       maxlength="10"
                       placeholder="6-Digit Pincode"
                       value="{{ old('pincode') }}">
                @error('pincode')
                    <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div>
                @enderror
            </div>

            <!-- Principal Address -->
            <div class="col-12">
                <label for="inputAddress" class="af-label">
                    <span>Registered Factory Address</span>
                    <span class="af-optional-tag">Auto-synced from GST</span>
                </label>
                <textarea class="form-control af-input @error('address') is-invalid @enderror"
                          id="inputAddress"
                          name="address"
                          rows="2"
                          placeholder="Full registered business address (auto-filled on GST Verify)">{{ old('address') }}</textarea>
                @error('address')
                    <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div>
                @enderror
            </div>

            <!-- Verified GST Details Summary Box (auto-shown on GST verification) -->
            <div class="col-12 d-none" id="gstDetailsPanel">
                <div class="p-3 rounded-3 border" style="background:#F0FDF4; border-color:#86EFAC !important;">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-2 border-bottom" style="border-color:#BBF7D0 !important;">
                        <span class="fw-bold small text-success">&#10003; Verified GSTIN Taxpayer &amp; Address Details</span>
                        <span id="gstStatusPill" class="badge bg-success text-white">Active</span>
                    </div>
                    <div class="row g-2 small text-dark" id="gstDetailsGrid" style="font-size:12px;"></div>
                </div>
            </div>

            <!-- CRN -->
            <div class="col-12">
                <label for="inputcrnno" class="af-label">
                    <span>CRN Number</span>
                    <span class="af-optional-tag">Optional</span>
                </label>
                <input type="text"
                       name="crnno"
                       class="form-control af-input @error('crnno') is-invalid @enderror"
                       id="inputcrnno"
                       placeholder="Company Registration Number (if applicable)"
                       value="{{ old('crnno') }}">
                @error('crnno')
                    <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="af-section-label mt-4">2. Contact &amp; OTP Verification</div>

        <div class="row g-3">
            <!-- Email + OTP -->
            <div class="col-md-6">
                <label for="inputEmailAddress" class="af-label">
                    <span>Email Address <span class="text-danger">*</span></span>
                </label>
                <div class="af-input-group @error('email') is-invalid @enderror">
                    <input type="email"
                           name="email"
                           class="form-control"
                           id="inputEmailAddress"
                           placeholder="factory@company.com"
                           value="{{ old('email') }}"
                           required>
                    <button type="button" class="af-inline-action-btn" id="sendEmailOtpBtn">Verify</button>
                </div>

                <div class="af-otp-box d-none" id="emailOtpBox">
                    <input type="text" id="emailOtp" class="form-control" placeholder="Enter Email OTP" inputmode="numeric">
                    <button type="button" class="btn btn-success" id="verifyEmailOtpBtn">Confirm</button>
                </div>

                <small id="emailMessage" class="af-status-hint"></small>
                @error('email')
                    <div class="text-danger small fw-semibold">{{ $message }}</div>
                @enderror
            </div>

            <!-- Mobile + WhatsApp OTP -->
            <div class="col-md-6">
                <label for="inputmobile" class="af-label">
                    <span>Mobile / WhatsApp <span class="text-danger">*</span></span>
                </label>
                <div class="af-input-group @error('mobile') is-invalid @enderror">
                    <input type="tel"
                           name="mobile"
                           class="form-control"
                           id="inputmobile"
                           placeholder="+91 9876541230"
                           value="{{ old('mobile') }}"
                           required>
                    <button type="button" class="af-inline-action-btn" id="sendMobileOtpBtn">Verify</button>
                </div>

                <div class="af-otp-box d-none" id="mobileOtpBox">
                    <input type="text" id="mobileOtp" class="form-control" placeholder="Enter Mobile OTP" inputmode="numeric">
                    <button type="button" class="btn btn-success" id="verifyMobileOtpBtn">Confirm</button>
                </div>

                <small id="mobileMessage" class="af-status-hint"></small>
                @error('mobile')
                    <div class="text-danger small fw-semibold">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="af-section-label mt-4">3. Account Password</div>

        <div class="row g-3">
            <!-- Password with See/Hide Toggle -->
            <div class="col-md-6">
                <label for="inputChoosePassword" class="af-label">
                    <span>Password <span class="text-danger">*</span></span>
                    <span class="af-optional-tag">Min 8 chars</span>
                </label>
                <div class="af-input-group @error('password') is-invalid @enderror">
                    <input type="password"
                           class="form-control"
                           name="password"
                           id="inputChoosePassword"
                           placeholder="Create password"
                           required
                           autocomplete="new-password">
                    <button type="button"
                            class="af-eye-btn"
                            data-password-toggle="#inputChoosePassword"
                            aria-label="Show password"
                            aria-pressed="false"
                            title="Show / Hide Password">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
                @error('password')
                    <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div>
                @enderror
            </div>

            <!-- Confirm Password with See/Hide Toggle -->
            <div class="col-md-6">
                <label for="password-confirm" class="af-label">
                    <span>Confirm Password <span class="text-danger">*</span></span>
                </label>
                <div class="af-input-group @error('password_confirmation') is-invalid @enderror">
                    <input id="password-confirm"
                           type="password"
                           class="form-control"
                           name="password_confirmation"
                           placeholder="Re-enter password"
                           required
                           autocomplete="new-password">
                    <button type="button"
                            class="af-eye-btn"
                            data-password-toggle="#password-confirm"
                            aria-label="Show confirm password"
                            aria-pressed="false"
                            title="Show / Hide Confirm Password">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
                @error('password_confirmation')
                    <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div>
                @enderror
            </div>

            <!-- Terms -->
            <div class="col-12 mt-3">
                <div class="form-check form-switch">
                    <input class="form-check-input @error('terms') is-invalid @enderror"
                           type="checkbox"
                           id="flexSwitchCheckChecked"
                           name="terms"
                           value="1"
                           {{ old('terms') ? 'checked' : '' }}>
                    <label class="form-check-label small text-secondary" for="flexSwitchCheckChecked">
                        I read and agree to the <a href="/TermsAndCondition" target="_blank" rel="noopener" class="af-link">Terms &amp; Conditions</a>
                    </label>
                </div>
                @error('terms')
                    <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div>
                @enderror
            </div>

            <!-- Submit -->
            <div class="col-12 mt-4">
                <button type="submit" class="af-btn-primary">
                    Complete Factory Registration
                </button>
            </div>
        </div>

        <div class="text-center mt-4 pt-3 border-top">
            <span class="small text-secondary">Already registered on Apni Factory?</span>
            <a href="{{ route('login') }}" class="af-link small ms-1">Sign in here &rarr;</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
});

let isEmailVerified = $('#emailVerifiedInput').val() === '1';
let isMobileVerified = $('#mobileVerifiedInput').val() === '1';

function showInlineAlert(message) {
    $('#formAlertBox').text(message).removeClass('d-none');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

if (isEmailVerified) {
    $('#sendEmailOtpBtn').addClass('is-verified').prop('disabled', true).text('Verified');
    $('#inputEmailAddress').prop('readonly', true);
    $('#emailMessage').html('Email Verified').css('color', '#16A34A');
}
if (isMobileVerified) {
    $('#sendMobileOtpBtn').addClass('is-verified').prop('disabled', true).text('Verified');
    $('#inputmobile').prop('readonly', true);
    $('#mobileMessage').html('WhatsApp Mobile Verified').css('color', '#16A34A');
}

// ================= GST VERIFY =================
function escapeHtml(str) {
    return String(str || '').replace(/[&<>"']/g, function (c) {
        return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
}

$('#verifyGSTBtn').click(function () {
    const gst = $('#inputgst').val().trim().toUpperCase();
    $('#inputgst').val(gst);

    if (gst.length !== 15) {
        $('#gstMessage').html('Please enter a valid 15-character GSTIN.').css('color', '#DC2626');
        $('#gstDetailsPanel').addClass('d-none');
        return;
    }

    $('#verifyGSTBtn').prop('disabled', true).text('Verifying...');
    $.ajax({
        url: '/verify-gst',
        type: 'POST',
        data: { gst: gst },
        success: function (response) {
            $('#verifyGSTBtn').prop('disabled', false);
            if (response && response.status == true && response.data) {
                const d = response.data;
                const displayName = d.legal_name || d.company_name || 'Verified';
                $('#gstMessage').html('GST Verified (' + escapeHtml(displayName) + ')').css('color', '#16A34A');
                $('#verifyGSTBtn').addClass('is-verified').text('Verified');

                if (d.company_name || d.legal_name) {
                    $('#inputCompanyName').val(d.company_name || d.legal_name);
                }
                if ($('#inputFirstName').val().trim() === '' && d.legal_name) {
                    $('#inputFirstName').val(d.legal_name);
                }
                if (d.city) $('#inputcity').val(d.city);
                if (d.state) $('#inputState').val(d.state);
                if (d.pincode) $('#inputPincode').val(d.pincode);
                if (d.address) $('#inputAddress').val(d.address);

                $('#gstStatusPill').text((d.gst_status || 'Active') + (d.taxpayer_type ? (' • ' + d.taxpayer_type) : ''));

                const items = [
                    ['Legal Name', d.legal_name],
                    ['Trade / Business Name', d.trade_name || d.company_name],
                    ['GSTIN Status', d.gst_status],
                    ['Taxpayer Type', d.taxpayer_type],
                    ['Registration Date', d.registration_date],
                    ['Constitution', d.constitution_of_business],
                    ['Nature of Business', d.nature_of_business],
                    ['State Jurisdiction', d.state_jurisdiction],
                    ['Central Jurisdiction', d.central_jurisdiction],
                    ['Principal Address', d.address],
                    ['City / District', d.city],
                    ['State', d.state],
                    ['Pincode', d.pincode]
                ].filter(function (pair) { return pair[1] && String(pair[1]).trim() !== ''; });

                let html = '';
                items.forEach(function (pair) {
                    const isWide = pair[0] === 'Principal Address' || pair[0] === 'Nature of Business';
                    html += '<div class="' + (isWide ? 'col-12' : 'col-sm-6') + '"><strong>' + escapeHtml(pair[0]) + ':</strong> ' + escapeHtml(pair[1]) + '</div>';
                });
                $('#gstDetailsGrid').html(html);
                $('#gstDetailsPanel').removeClass('d-none');
            } else {
                $('#verifyGSTBtn').text('Verify');
                if (response && response.gst_format_valid) {
                    if (response.inferred_state && $('#inputState').val().trim() === '') {
                        $('#inputState').val(response.inferred_state);
                    }
                    $('#gstMessage')
                        .html((response.message || 'GSTIN format is valid, but live lookup is unavailable.') + ' (State auto-detected where empty; you may enter address manually.)')
                        .css('color', '#D97706');
                } else {
                    $('#gstMessage').html((response && response.message) || 'GST verification failed.').css('color', '#DC2626');
                }
                $('#gstDetailsPanel').addClass('d-none');
            }
        },
        error: function () {
            $('#verifyGSTBtn').prop('disabled', false).text('Verify');
            $('#gstMessage').html('Unable to verify GST right now.').css('color', '#DC2626');
            $('#gstDetailsPanel').addClass('d-none');
        }
    });
});

// ================= EMAIL OTP SEND =================
$('#sendEmailOtpBtn').click(function () {
    const emailipt = $('#inputEmailAddress').val().trim();
    if (!emailipt) {
        $('#emailMessage').html('Please enter your Email address first.').css('color', '#DC2626');
        return;
    }

    $('#sendEmailOtpBtn').prop('disabled', true).text('Sending...');
    $.ajax({
        url: '/api/sendotp',
        type: 'POST',
        data: { emailmobile: emailipt, sendon: 'email' },
        dataType: 'json',
        success: function (response) {
            $('#sendEmailOtpBtn').prop('disabled', false).text('Resend OTP');
            if (response && response.status) {
                $('#emailOtpBox').removeClass('d-none');
                let hint = response.mail_sent ? 'OTP sent to your Email / Gmail.' : (response.msg || 'OTP generated.');
                if (response.data && response.data.otp) {
                    hint += ' (Dev OTP: ' + response.data.otp + ')';
                }
                $('#emailMessage').html(hint).css('color', '#16A34A');
            } else {
                $('#emailMessage').html((response && response.msg) || 'Failed to send Email OTP.').css('color', '#DC2626');
            }
        },
        error: function () {
            $('#sendEmailOtpBtn').prop('disabled', false).text('Verify');
            $('#emailMessage').html('Error sending Email OTP.').css('color', '#DC2626');
        }
    });
});

// ================= EMAIL OTP VERIFY =================
$('#verifyEmailOtpBtn').click(function () {
    $.ajax({
        url: '/api/verifyotp',
        type: 'POST',
        data: {
            otp: $('#emailOtp').val().trim(),
            emailmobile: $('#inputEmailAddress').val().trim()
        },
        dataType: 'json',
        success: function (response) {
            if (response && response.status) {
                isEmailVerified = true;
                $('#emailVerifiedInput').val('1');
                $('#sendEmailOtpBtn').addClass('is-verified').prop('disabled', true).text('Verified');
                $('#emailOtpBox').addClass('d-none');
                $('#inputEmailAddress').prop('readonly', true);
                $('#emailMessage').html('Email Verified').css('color', '#16A34A');
                $('#formAlertBox').addClass('d-none');
            } else {
                $('#emailMessage').html((response && response.msg) || 'Invalid OTP').css('color', '#DC2626');
            }
        }
    });
});

// ================= WHATSAPP MOBILE OTP SEND =================
$('#sendMobileOtpBtn').click(function () {
    const mob = $('#inputmobile').val().trim();
    if (!mob) {
        $('#mobileMessage').html('Please enter your 10-digit Mobile / WhatsApp number.').css('color', '#DC2626');
        return;
    }

    $('#sendMobileOtpBtn').prop('disabled', true).text('Sending...');
    $.ajax({
        url: '/api/sendotp',
        type: 'POST',
        data: { emailmobile: mob, sendon: 'mobile' },
        dataType: 'json',
        success: function (response) {
            $('#sendMobileOtpBtn').prop('disabled', false).text('Resend OTP');
            if (response && response.status) {
                $('#mobileOtpBox').removeClass('d-none');
                let hint = response.whatsapp_sent ? 'OTP sent via WhatsApp.' : (response.msg || 'OTP generated.');
                if (response.data && response.data.otp) {
                    hint += ' (Dev OTP: ' + response.data.otp + ')';
                }
                $('#mobileMessage').html(hint).css('color', '#16A34A');
            } else {
                $('#mobileMessage').html((response && response.msg) || 'Failed to send WhatsApp OTP.').css('color', '#DC2626');
            }
        },
        error: function () {
            $('#sendMobileOtpBtn').prop('disabled', false).text('Verify');
            $('#mobileMessage').html('Error sending WhatsApp OTP.').css('color', '#DC2626');
        }
    });
});

// ================= MOBILE OTP VERIFY =================
$('#verifyMobileOtpBtn').click(function () {
    $.ajax({
        url: '/api/verifyotp',
        type: 'POST',
        data: {
            otp: $('#mobileOtp').val().trim(),
            emailmobile: $('#inputmobile').val().trim()
        },
        dataType: 'json',
        success: function (response) {
            if (response && response.status) {
                isMobileVerified = true;
                $('#mobileVerifiedInput').val('1');
                $('#sendMobileOtpBtn').addClass('is-verified').prop('disabled', true).text('Verified');
                $('#mobileOtpBox').addClass('d-none');
                $('#inputmobile').prop('readonly', true);
                $('#mobileMessage').html('WhatsApp Mobile Verified').css('color', '#16A34A');
                $('#formAlertBox').addClass('d-none');
            } else {
                $('#mobileMessage').html((response && response.msg) || 'Invalid OTP').css('color', '#DC2626');
            }
        }
    });
});

$('#registerForm').on('submit', function (e) {
    if (!$('#inputMainCategory').val()) {
        e.preventDefault();
        showInlineAlert('Please select your factory Main Category before submitting.');
        return false;
    }
    if (!isEmailVerified) {
        e.preventDefault();
        showInlineAlert('Please verify your Email address via OTP before submitting registration.');
        return false;
    }
    if (!isMobileVerified) {
        e.preventDefault();
        showInlineAlert('Please verify your Mobile / WhatsApp number via OTP before submitting registration.');
        return false;
    }
});
</script>
@endpush
