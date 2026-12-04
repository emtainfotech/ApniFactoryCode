<script>window.location.href = "{{ route('register') }}";</script>
<!doctype html>
<html lang="en">
<head>
	<!-- Required meta tags -->
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<!--favicon-->
	<link rel="icon" href="#" type="image/png" />
	<!--plugins-->
	<link href="https://laserboook.com/apnifactory/public/css/imageuploadify.min.css" rel="stylesheet" />
	<link href="https://laserboook.com/apnifactory/public/css/simplebar.css" rel="stylesheet" />
	<link href="https://laserboook.com/apnifactory/public/css/perfect-scrollbar.css" rel="stylesheet" />
	<link href="https://laserboook.com/apnifactory/public/css/metisMenu.min.css" rel="stylesheet" />
    <link href="https://laserboook.com/apnifactory/public/css/dataTables.bootstrap5.min.css" rel="stylesheet">
	<!-- loader-->
	<!-- Bootstrap CSS -->
	<link href="https://laserboook.com/apnifactory/public/css/bootstrap.min.css" rel="stylesheet">

	<link href="https://laserboook.com/apnifactory/public/css/bootstrap-extended.css" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
	<link href="https://laserboook.com/apnifactory/public/css/app.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
     <title>Sign Up - Apni Factory</title>
</head>

<body>
 	<div class="page-wrapper ms-0">
 	    <div class="container">
 	           <div class="row">
			<div class="page-content offset-lg-3 col-lg-6 offset-lg-3">
			    <div class="card">
			        <div class="card-body">
			         
								<div class=" p-4 rounded">
									<div class="text-center ">
									    <img src="https://laserboook.com/apnifactory/public/img/Apni-Factory-3.png" class="logo-login" alt="logo icon">
										<h3 class="mt-4">Sign Up</h3>
										
										</p>
									</div>
							
									<div class="form-body">
									<form class="row g-3" method="post">
									    @csrf
											<div class="col-sm-6">
												<label for="inputFirstName" class="form-label">First Name</label>
												<input type="text" name="fname" class="form-control" id="inputFirstName" placeholder="Jhon">
											</div>
											<div class="col-sm-6">
												<label for="inputLastName" class="form-label">Last Name</label>
												<input type="text" name="lname" class="form-control" id="inputLastName" placeholder="Deo">
											</div>
											<div class="col-12">
												<label for="inputEmailAddress" class="form-label">Email Address</label>
												<input type="email" name="email" class="form-control" id="inputEmailAddress" placeholder="example@user.com">
											</div>
												<div class="col-12">
												<label for="innputmobile" class="form-label">Mobile Number</label>
												<input type="tel"  name="mobile" class="form-control" id="innputmobile" placeholder="+91 98765 41230">
											</div>
											<div class="col-12">
												<label for="innputcrnno" class="form-label">CRN No</label>
												<input type="text"  name="crnno" class="form-control" id="innputcrnno" placeholder="1236547899">
											</div>
												<div class="col-12">
												<label for="innputwhats" class="form-label">Whatsapp  Number</label>
												<input type="text" name="whatsappno" class="form-control" id="innputwhats" placeholder="1236547899">
											</div>
												<div class="col-12">
												<label for="innputpncard" class="form-label">Pancard  Number</label>
												<input type="text" class="form-control" name="pancardno" id="innputpncard" placeholder="1236547899">
											</div>
												<div class="col-12">
												<label for="innputgst" class="form-label">GST  Number</label>
												<input type="text" class="form-control" id="innputgst" name="gstno" placeholder="1236547899">
											</div>
											<div class="col-12">
												<label for="inputChoosePassword" class="form-label">Password</label>
												<div class="input-group" id="show_hide_password">
													<input type="password" class="form-control border-end-0" name="password" id="inputChoosePassword" value="" placeholder="Enter Password"> <a href="javascript:;" class="input-group-text bg-transparent"><i class="bx bx-hide"></i></a>
												</div>
											</div>
											<div class="col-12">
												<label for="inputSelectCountry" class="form-label">Country</label>
												<input type="text" class="form-control" id="innputgst" name="country" placeholder="Country">
											</div>
											<div class="col-12">
												<div class="form-check form-switch">
													<input class="form-check-input" type="checkbox" id="flexSwitchCheckChecked">
													<label class="form-check-label" for="flexSwitchCheckChecked">I read and agree to Terms &amp; Conditions</label>
												</div>
											</div>
											<div class="col-12">
												<div class="d-grid">
													<button type="submit" class="btn btn-primary"><i class="bx bx-user"></i>Sign up</button>
												</div>
											</div>
										</form>
											<div class="text-center pt-5">
										
										<p>Do you  have an account yet? <a href="login">Sign in here</a>
										</p>
									</div>
									</div>
								</div>
							</div>
							</div>
</div>
</div>
</div>
</div>
<!-- Bootstrap JS -->
	<script src="https://laserboook.com/apnifactory/public/js/bootstrap.bundle.min.js"></script>
	<!--plugins-->
	<script src="https://laserboook.com/apnifactory/public/js/jquery.min.js"></script>
	<script src="https://laserboook.com/apnifactory/public/js/simplebar.min.js"></script>
	<script src="https://laserboook.com/apnifactory/public/js/metisMenu.min.js"></script>
	<script src="https://laserboook.com/apnifactory/public/js/perfect-scrollbar.js"></script>
	<script src="https://laserboook.com/apnifactory/public/js/imageuploadify.min.js"></script>
    <script src='https://cdn.tiny.cloud/1/vdqx2klew412up5bcbpwivg1th6nrh3murc6maz8bukgos4v/tinymce/5/tinymce.min.js' ></script>
    <script src="https://laserboook.com/apnifactory/public/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://laserboook.com/apnifactory/public/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
			$('#example').DataTable();
		  } );
A
    </script>
	<script>
		$(document).ready(function () {
			$('#image-uploadify').imageuploadify();
		})
        tinymce.init({
		  selector: '#mytextarea'
		});
       
		
		// $(document).ready(function() {
		// 	var table = $('#example2').DataTable( {
		// 		lengthChange: false,
		// 		buttons: [ 'copy', 'excel', 'pdf', 'print']
		// 	} );
		 
		// 	table.buttons().container()
		// 		.appendTo( '#example2_wrapper .col-md-6:eq(0)' );
		// } );
	</script>
	<!--app JS-->
	<script src="https://laserboook.com/apnifactory/public/js/app.js"></script>
</body>

</html>
