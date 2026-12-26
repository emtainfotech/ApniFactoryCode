@extends('layout')
@section('title', 'Home Page')
@section('content')

		<!--start page wrapper -->
		<div class="page-wrapper">
			<div class="page-content">

				<!--breadcrumb-->
				<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
					<div class="breadcrumb-title pe-3">Product</div>
					<div class="ps-3">
						<nav aria-label="breadcrumb">
							<ol class="breadcrumb mb-0 p-0">
								<li class="breadcrumb-item"><a href="javascript:;">Home</a>
								</li>
								<li class="breadcrumb-item active" aria-current="page">Add New Product</li>
							</ol>
						</nav>
					</div>
					<div class="ms-auto d-flex gap-2">
						<a href="{{ url('seller/product/add') }}" class="btn btn-primary"><i class="fa fa-plus me-1"></i> Add Product</a>
						<a href="{{ route('seller.product.bulk-upload') }}" class="btn btn-success"><i class="fa fa-file-excel me-1"></i> Bulk Upload (Excel / CSV)</a>
					</div>
				</div>
				<!--end breadcrumb-->
 <div class="card">
				  <div class="card-body p-4"> <h5 class="card-title"> {{$title}} Filter</h5>
					  <hr/>
                   <form method="GET" action="{{ route('product.list') }}" class="row g-3 align-items-end">
        <div class="form-group col-md-3">
            <label for="order_no">{{$title}} Name:</label>
            <input type="text" class="form-control" id="order_no" name="product" value="{{ request('product') }}" placeholder="Enter {{$title}} Name">
        </div>
        <div class="form-group col-md-3">
            <label for="category">Category:</label>
            <select class="form-control" id="category" name="srchcategory">
                <option value="">Select category</option>
                  @foreach($categorylist as $ctid)
                                    <option value="{{$ctid->id}}" {{ (string) request('srchcategory') === (string) $ctid->id ? 'selected' : '' }}>{{$ctid->name}}</option>
                                    @endforeach
            </select>
        </div>
        <div class="form-group col-md-3">
            <label for="Brand">Brand:</label>
            <select class="form-control" id="Brand" name="Brand">
                <option value="">Select Brand</option>
                  @foreach($Brandlist as $brid)
                                    <option value="{{$brid->id}}" {{ (string) request('Brand') === (string) $brid->id ? 'selected' : '' }}>{{$brid->name}}</option>
                                    @endforeach
            </select>
        </div>
        <div class="form-group col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-warning"><i class="fa fa-search me-1"></i> Search</button>
            <a href="{{ route('product.list') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
    </div>
    </div>
              <div class="card">
				  <div class="card-body p-4">
					  <h5 class="card-title"> Product List</h5>
					  <hr/>
                       <div class="form-body mt-4">
					    <div class="row">
						   <div class="col-lg-12">
                           <div class="border border-3 p-4 rounded">
						
                              <div class="mb-3">
                                @if(session('success'))
                                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                                        <i class="fa fa-check-circle me-1"></i> {{ session('success') }}
                                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                    </div>
                                @endif
                                   @foreach($errors->all() as $error)
						             <div class="alert alert-danger">{{ $error ?? ''  }}</div>
                                @endforeach
                                <div class="table-responsive">
                                    <table id="example2" data-server-paged="1" class="table table-striped table-bordered align-middle" style="width:100%">
                                        <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Product Image</th>
                                            <th>Brand</th>
                                            <th>Product name</th>
                                            <th>Category</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                            <th>Action</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                         @foreach($list as $key=>$lt)
                                         <tr>
                                             <td>{{ ($list->firstItem() ?? 0) + $key }}</td>
                                             <td>
                                                 @php
                                                     $primaryImg = (!empty($lt->image) && !in_array($lt->image, ['default.png', 'product/default.jpg'], true)) ? $lt->image : null;
                                                     $thumbPath = $primaryImg ?? ($lt->multipleimages[0] ?? ($lt->home_image ?? null));
                                                 @endphp
                                                 <img src="{{ Helper::imageUrl($thumbPath) }}"
                                                      onerror="this.onerror=null;this.src='{{ asset('img/Apni-Factory-3.png') }}';"
                                                      alt="{{ $lt->name }}"
                                                      class="rounded border"
                                                      style="width: 50px; height: 50px; object-fit: contain; background: #ffffff;" />
                                             </td>
                                             <td class="font-weight-bold">{{Helper::getbrandname($lt->brand_id)}}</td>
                                             <td>
                                                 <strong class="d-block text-dark">{{$lt->name}}</strong>
                                                 <small class="text-muted">{{$lt->title ?? ''}}</small>
                                             </td>
                                             <td><span class="badge bg-light text-dark border">{{Helper::getcatname($lt->category_id)}}</span></td>
                                             <td>
                                                 @if($lt->status == 1 || $lt->status == 'Active' || $lt->status == 'active')
                                                     <span class="badge bg-success">Active</span>
                                                 @else
                                                     <span class="badge bg-danger">Deactive</span>
                                                 @endif
                                             </td>
                                             <td class="text-nowrap">
                                                 @php
                                                     $rawDt = $lt->created_at ?: ($lt->updated_at ?: ($lt->submitted_at ?? null));
                                                     $formattedDate = '—';
                                                     $formattedTime = '';
                                                     if (!empty($rawDt)) {
                                                         try {
                                                             $dtObj = $rawDt instanceof \Carbon\CarbonInterface
                                                                 ? $rawDt->copy()->timezone('Asia/Kolkata')
                                                                 : \Carbon\Carbon::parse((string) $rawDt)->timezone('Asia/Kolkata');
                                                             if ($dtObj->year >= 2000) {
                                                                 $formattedDate = $dtObj->format('d-M-Y');
                                                                 $formattedTime = $dtObj->format('h:i A') . ' IST';
                                                             }
                                                         } catch (\Throwable $e) {
                                                         }
                                                     }
                                                 @endphp
                                                 <span class="d-block fw-semibold text-dark">{{ $formattedDate }}</span>
                                                 @if($formattedTime !== '')
                                                     <small class="text-muted">{{ $formattedTime }}</small>
                                                 @endif
                                             </td>
                                             <td>
                                                 <div class="d-flex gap-1 align-items-center">
                                                   <a class="btn btn-sm btn-primary" href="{{ route('product.edit', $lt->id) }}" title="Edit Product">
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                   </a>
                                                   <a class="btn btn-sm btn-info text-white" href="{{ route('seller.paint-pricing.index', ['product_id' => $lt->id]) }}" title="Smart Paint Pricing">
                                                        <i class="fa-solid fa-paint-roller"></i>
                                                   </a>
                                                   <form action="{{ route('product.delete', $lt->id) }}" method="POST" onSubmit="return confirm('Are you sure to delete this record?')" class="m-0 d-inline-block">
                                                       @csrf
                                                       @method("DELETE")
                                                       <button type="submit" class="btn btn-sm btn-danger" title="Delete Product">
                                                           <i class="fa-solid fa-trash"></i>
                                                       </button>
                                                   </form>
                                                 </div>
                                             </td>
                                         </tr>
                                        @endforeach
                                             </tbody>
                                        </table>
                                        </div>
                                        @if($list->hasPages() || $list->total() > 0)
                                        <div class="mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                            <div class="text-muted small">
                                                @if($list->total() > 0)
                                                    Showing {{ $list->firstItem() }} to {{ $list->lastItem() }} of {{ $list->total() }} products
                                                @else
                                                    Showing 0 products
                                                @endif
                                            </div>
                                            <div>
                                                {{ $list->links('pagination::bootstrap-4') }}
                                            </div>
                                        </div>
                                        @endif



                              </div>
                            </div>
						   </div>
					   </div><!--end row-->
					</div>
				  </div>
			  </div>

			</div>
		</div>
		<!--end page wrapper -->
 
@endsection