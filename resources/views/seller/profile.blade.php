@extends('layout')
@section('title',$title)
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
								<li class="breadcrumb-item"><a href="javascript:;">Home</a>
								</li>
								<li class="breadcrumb-item active" aria-current="page">{{$title}}</li>
							</ol>
						</nav>
					</div>
					<div class="ms-auto">
						
					</div>
				</div>
				<!--end breadcrumb-->
              <div class="card">
				  <div class="card-body p-4">
					  <h5 class="card-title">{{$title}}</h5>
					  <hr/>
                       <div class="form-body mt-4">
					    <div class="row">
                            <div class="col-lg-2"></div>
						   <div class="col-lg-8">
						         @foreach($errors->all() as $error)
						             <div class="alert alert-danger">{{ $error ?? ''  }}</div>
                                @endforeach
                           <div class="border border-3 p-4 rounded">
							<div class="mb-3">
								<label for="inputProductTitle" class="form-label"> Company</label>
								<input type="text" class="form-control" id="inputProductTitle" readonly value="{{$detail->name ?? ''}}">
							  </div>
							<div class="mb-3">
								<label for="inputProductTitle" class="form-label"> Name</label>
								<input type="text" class="form-control" id="inputProductTitle" readonly value="{{Auth::user()->name}}">
							  </div>
							<div class="mb-3">
								<label for="inputProductTitle" class="form-label"> Email</label>
								<input type="email" class="form-control" id="inputProductTitle" readonly value="{{$detail->email ?? ''}}">
							  </div>
							<div class="mb-3">
								<label for="inputProductTitle" class="form-label"> Mobile</label>
								<input type="number" class="form-control" id="inputProductTitle" readonly value="{{$detail->mobile ?? ''}}">
							  </div>
							<div class="mb-3">
								<label for="inputProductTitle" class="form-label"> Whatsapp No</label>
								<input type="number" class="form-control" id="inputProductTitle" readonly value="{{$detail->mobile ?? ''}}">
							  </div>
							<div class="mb-3">
								<label for="inputProductTitle" class="form-label"> Pancard</label>
								<input type="text" class="form-control" id="inputProductTitle" readonly value="">
							  </div>
							<div class="mb-3">
								<label for="inputProductTitle" class="form-label"> CRN No</label>
								<input type="text" class="form-control" id="inputProductTitle" readonly value="{{$detail->crn ?? ''}}">
							  </div>
							<form method="post" action="{{ url('seller/profile', $detail->id ?? 0) }}" class="mt-3 pt-3 border-top">
								@csrf
								<input type="hidden" name="action" value="contact_gst_update">
								<h6 class="text-primary mb-3"><i class="fa-solid fa-shield-check me-1"></i> Verified WhatsApp & GST Details</h6>
								<div class="mb-3">
									<label class="form-label">WhatsApp / Mobile Number</label>
									<div class="input-group">
										<input type="text" class="form-control" name="mobile" id="sellerProfileMobile" value="{{ $detail->mobile ?? '' }}" placeholder="10-digit WhatsApp mobile">
										<button type="button" class="btn btn-outline-success" id="btnSendProfileWaOtp">Send WhatsApp OTP</button>
									</div>
									<small id="profileWaOtpMsg" class="d-block mt-1"></small>
								</div>
								<div class="mb-3 d-none" id="profileWaOtpBox">
									<label class="form-label">Enter WhatsApp OTP (Required if changing mobile)</label>
									<input type="text" class="form-control" name="otp" placeholder="Enter 4-digit OTP">
								</div>
								<div class="mb-3">
									<label class="form-label">GST Number</label>
									<div class="input-group">
										<input type="text" class="form-control text-uppercase" name="gst" id="sellerProfileGst" value="{{ $detail->gst ?? '' }}" placeholder="15-digit GSTIN">
										<button type="button" class="btn btn-outline-primary" id="btnVerifyProfileGst">Verify GST</button>
									</div>
									<small id="profileGstMsg" class="d-block mt-1"></small>
								</div>
								@if(!empty($detail->gst_legal_name) || !empty($detail->address))
									<div class="p-3 mb-3 rounded bg-light border small">
										<div class="fw-bold text-dark mb-2">Synced GSTIN &amp; Registered Address Details</div>
										<div class="row g-2">
											@if(!empty($detail->gst_legal_name))<div class="col-md-6"><strong>Legal Name:</strong> {{ $detail->gst_legal_name }}</div>@endif
											@if(!empty($detail->gst_trade_name))<div class="col-md-6"><strong>Trade Name:</strong> {{ $detail->gst_trade_name }}</div>@endif
											@if(!empty($detail->gst_status))<div class="col-md-4"><strong>Status:</strong> {{ $detail->gst_status }}</div>@endif
											@if(!empty($detail->gst_taxpayer_type))<div class="col-md-4"><strong>Taxpayer Type:</strong> {{ $detail->gst_taxpayer_type }}</div>@endif
											@if(!empty($detail->gst_registration_date))<div class="col-md-4"><strong>Reg. Date:</strong> {{ $detail->gst_registration_date }}</div>@endif
											@if(!empty($detail->gst_constitution))<div class="col-md-6"><strong>Constitution:</strong> {{ $detail->gst_constitution }}</div>@endif
											@if(!empty($detail->address))<div class="col-12"><strong>Registered Address:</strong> {{ $detail->address }}</div>@endif
											<div class="col-12"><strong>Location:</strong> {{ collect([$detail->city ?? '', ($detail->state ?? '') !== 'NA' ? ($detail->state ?? '') : '', !empty($detail->pincode) ? (string)$detail->pincode : ''])->filter()->implode(', ') ?: 'N/A' }}</div>
										</div>
									</div>
								@endif
								<button type="submit" class="btn btn-primary btn-sm">Update Contact / GST Details</button>
							</form>
                            </div>
						   </div>
						   <div class="col-lg-2">
						
						  </div>
					   </div><!--end row-->
					</div>
				  </div>
			  </div>
<script>
document.addEventListener('DOMContentLoaded', function () {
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
                    msgEl.innerHTML = '<span class="text-success fw-bold">Verified: ' + details + ' (Click Update Contact / GST Details to save)</span>';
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
            }).catch(() => { otpBtn.disabled = false; otpBtn.textContent = 'Send WhatsApp OTP'; });
        });
    }
});
</script>
                 
              <div class="card">
				  <div class="card-body p-4">
					  <h5 class="card-title">Change Password</h5>
					  <hr/>
                       <div class="form-body mt-4">
					    <div class="row">
                            <div class="col-lg-2"></div>
						   <div class="col-lg-8">
                            <form method="post" action="{{url('seller/profile', $detail->id ?? 0)}}">
                                @csrf
                                <input type="hidden" class="form-control" name="action" value="passwordupdate">
                           <div class="border border-3 p-4 rounded">
							<div class="mb-3">
								<label for="inputProductTitle" class="form-label"> Old Password</label>
								<input type="password" class="form-control" name="currentpassword"  value="Old Password">
							  </div>
							<div class="mb-3">
								<label for="inputProductTitle" class="form-label"> New Password</label>
								<input type="password" class="form-control" name="newpassword"  value="New">
							  </div>
                              <div class="mb-3">
                                <div class="d-grid">
                                   <button type="submit" class="btn btn-primary">Update Password</button>
                                </div>
                            </div>
                            </div>
						   </form>
						   </div>
						   <div class="col-lg-2">
						
						  </div>
					   </div><!--end row-->
					</div>
				  </div>
			  </div>  
              <div class="card">
				  <div class="card-body p-4">
					  <h5 class="card-title">Min Order Value</h5>
					  <hr/>
                       <div class="form-body mt-4">
					    <div class="row">
                            <div class="col-lg-2"></div>
						   <div class="col-lg-8">
                            <form method="post" action="{{url('seller/profile', $detail->id ?? 0)}}">
                                @csrf
                                <input type="hidden" class="form-control" name="action" value="minordervalue">
                           <div class="border border-3 p-4 rounded">
							<div class="mb-3">
								<label for="inputProductTitle" class="form-label">Min Order Value</label>
								<input type="text" class="form-control" name="minvalue"  value="{{$detail->minordervalue ?? ''}}">
							  </div>
                              <div class="mb-3">
                                <div class="d-grid">
                                   <button type="submit" class="btn btn-secondary" name="minordervalue">Update Min Order Value</button>
                                </div>
                            </div>
                            </div>
						   </form>
						   </div>
						   <div class="col-lg-2">
						
						  </div>
					   </div><!--end row-->
					</div>
				  </div>
			  </div>
              <div class="card">
				  <div class="card-body p-4">
					  <h5 class="card-title">Company Banner / Company Logo</h5>
					  <hr/>
                       <div class="form-body mt-4">
					        <div class="">
					        
					    <div class="row justify-content-between border border-3 p-4 roundedborder border-3 p-4 rounded">
                            <div class="col-md-5">
                                <form method="post" enctype="multipart/form-data" action="{{url('seller/profile', $detail->id ?? 0)}}">
                                @csrf
                                <input type="hidden" class="form-control" name="action" value="update_banner">
                                <div class="mb-3">
								<label for="inputProductTitle" class="form-label">Banner Image</label>
								@if($detail->photo)
                                    <img src="{{ asset('storage/app/public/' . $detail->photo) }}" width="100%" class="mb-2 rounded">
                                @endif
								<input type="file" class="form-control" name="banner_image" accept="image/*" >
							  </div>
								<div class="mb-3">
                                <div class="d-grid">
                                   <button type="submit" class="btn btn-success" >Update Banner</button>
                                </div>
                                </div>
							  </form>
                            </div>
						   <div class="col-md-5">
                                <form method="post" enctype="multipart/form-data" action="{{url('seller/profile', $detail->id ?? 0)}}">
                                @csrf
                                <input type="hidden" name="action" value="update_logo">
                            <div class="mb-3">
								<label for="inputProductTitle" class="form-label">Company Logo</label>
								@if($detail->logo)
                    <img src="{{ asset('storage/app/public/' . $detail->logo) }}" width="150px" class="mb-2 d-block rounded">
                @endif
								
							<input type="file" class="form-control" name="company_logo" accept="image/*" required>
						   </div>
								<div class="mb-3">
                                <div class="d-grid">
                                   <button type="submit" class="btn btn-warning">Update Logo</button>
                                </div>
                            </div>
							  </form>
					   </div><!--end row-->
					   </div>
					</div>
				  </div>
			  </div>
			</div>
		</div>
		<!--end page wrapper -->
 
@endsection