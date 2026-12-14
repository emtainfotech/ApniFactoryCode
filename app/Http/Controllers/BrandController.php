<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Company;
use App\Models\Category;
use Illuminate\Http\Request;
use Auth;
use DB;
class BrandController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
     public function __construct()
    {
        $this->middleware('auth')->except('logout');
    }
  public function updateImage(Request $request)
    {
        $request->validate([
            'brand_image' => 'required|image|mimes:jpeg,png,jpg,gif,webp,svg|max:4096',
        ], [
            'brand_image.required' => 'Please choose a brand image to upload.',
            'brand_image.image'    => 'The selected file must be a valid image.',
            'brand_image.max'      => 'Brand image size must not exceed 4 MB.',
        ]);

        if (!$request->hasFile('brand_image') || !$request->file('brand_image')->isValid()) {
            return redirect()->back()->with('error', 'The uploaded image file is invalid or missing.');
        }

        $file = $request->file('brand_image');
        $targetDir = storage_path('app/public/brand');
        if (!file_exists($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $fname = time() . '_' . uniqid() . '.' . $ext;
        $file->move($targetDir, $fname);
        $images = 'brand/' . $fname;

        $userId = Auth::id();
        $oldImageName = trim((string) $request->input('old_image_name', ''));
        $brandName = trim((string) $request->input('brand_name', ''));
        $mid = $request->input('mid');

        $baseQuery = Brand::where('user_id', $userId);
        if ($brandName !== '') {
            $baseQuery->where('name', $brandName);
        }
        if ($mid !== null && $mid !== '') {
            $baseQuery->where('mid', $mid);
        }

        $updatedRowsCount = 0;

        // Narrow by previous image first so multiple logos under one brand stay distinct when intended
        if ($oldImageName !== '' && !in_array($oldImageName, ['brand/default.png', 'default.png', 'null'], true)) {
            $updatedRowsCount = (clone $baseQuery)
                ->where('image', $oldImageName)
                ->update(['image' => $images]);
        }

        // Fall back to matching the seller's brand rows (handles null, empty, default.png, or brand_name-scoped updates)
        if ($updatedRowsCount === 0 && $brandName !== '') {
            $updatedRowsCount = (clone $baseQuery)->update(['image' => $images]);
        } elseif ($updatedRowsCount === 0 && $mid !== null && $mid !== '') {
            $updatedRowsCount = Brand::where('user_id', $userId)
                ->where('mid', $mid)
                ->where(function ($q) {
                    $q->whereNull('image')
                      ->orWhere('image', '')
                      ->orWhere('image', 'brand/default.png')
                      ->orWhere('image', 'default.png');
                })
                ->update(['image' => $images]);
        }

        if ($updatedRowsCount === 0) {
            return redirect()->back()->with('error', 'No matching brand record was found to update for your account.');
        }

        $label = $updatedRowsCount === 1 ? 'entry' : 'entries';
        return redirect()->back()->with('success', "Brand image updated successfully ({$updatedRowsCount} {$label} updated).");
    }
    public function index(Request $request)
    {
        $data['title'] = 'Brand';
        $userId = Auth::id();

        $maincategory = Company::select('maincategory_id')->where('user_id', $userId)->first();
        $maincatid = $maincategory?->maincategory_id;
        $data['maincatid'] = $maincatid;
        $data['categorylist'] = $maincatid
            ? Category::where('status', 1)->where('maincategory_id', $maincatid)->orderby('name', 'asc')->get()
            : Category::where('status', 1)->orderby('name', 'asc')->get();

        $query = Brand::select(
                'mid',
                'user_id',
                'name',
                'image',
                'status',
                'adminresponse',
                DB::raw('MAX(type) as type'),
                DB::raw('GROUP_CONCAT(category_id) as categories')
            )
            ->where('user_id', $userId);

        if ($request->filled('brand')) {
            $query->where('name', 'like', '%' . trim($request->input('brand')) . '%');
        }
        if ($request->filled('srchcategory')) {
            $query->where('category_id', $request->input('srchcategory'));
        }

        $data['list'] = $query
            ->groupBy('mid', 'user_id', 'name', 'image', 'status', 'adminresponse')
            ->orderBy('name', 'asc')
            ->get();

        return view('seller.brand', $data);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'maincategory' => 'required',
            'category'     => 'required|array|min:1',
            'name'         => 'required|string|max:255',
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,gif,webp,svg|max:4096',
        ], [
            'maincategory.required' => 'Please select a main category.',
            'category.required'     => 'Please select at least one sub category.',
            'name.required'         => 'Please enter a brand name.',
            'image.image'           => 'The brand logo must be a valid image file.',
        ]);

        $mid = $request->maincategory;
        $name = trim((string) $request->name);
        $addby = Auth::user()->id;
        $cmp = Company::where("user_id", $addby)->first();
        if (!$cmp) {
            $user = Auth::user();
            $cmp = Company::create([
                'user_id' => $addby,
                'name' => $user->name ?: ($name . ' Company'),
                'status' => '1',
                'comission' => 0,
            ]);
        }
        $cmpid = $cmp->id;
        $status = '1';
        $nt = 0;
        $addedCount = 0;
        $trade = $request->tno;

        $images = 'brand/default.png';
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            if ($file && $file->isValid()) {
                $targetDir = storage_path('app/public/brand');
                if (!file_exists($targetDir)) {
                    @mkdir($targetDir, 0775, true);
                }
                $fname = time() . '_' . uniqid() . '.' . strtolower($file->getClientOriginalExtension() ?: 'jpg');
                $file->move($targetDir, $fname);
                $images = 'brand/' . $fname;
            }
        }

        $cats = is_array($request->category) ? $request->category : ($request->filled('category') ? [$request->category] : []);
        foreach ($cats as $cat) {
            $check = Brand::where("user_id", $addby)->where("name", $name)->where("category_id", $cat)->first();
            if (empty($check)) {
                $array = array(
                    "category_id" => $cat,
                    "mid"         => $mid,
                    "name"        => $name,
                    "company_id"  => $cmpid,
                    "status"      => $status,
                    "user_id"     => $addby,
                    "image"       => $images,
                    "trademarkno" => $trade,
                    "type"        => "Processing"
                );
                Brand::insert($array);
                $addedCount++;
            } else {
                $nt++;
            }
        }

        if ($addedCount === 0) {
            return back()->withInput()->with('warning', 'This brand already exists for all selected sub-categories.');
        }

        $msg = "Brand added successfully ({$addedCount} " . ($addedCount === 1 ? 'category' : 'categories') . ").";
        if ($nt > 0) {
            $msg .= " ({$nt} duplicate skipped.)";
        }
        return back()->with('success', $msg);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Brand  $brand
     * @return \Illuminate\Http\Response
     */
    public function show(Brand $brand)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Brand  $brand
     * @return \Illuminate\Http\Response
     */
    public function edit(Brand $brand)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Brand  $brand
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Brand $brand)
    {
        $id = $request->upid;
        $status = $request->changestatus;
        Brand::where("id", $id)->update(["status" => $status]);
        return redirect()->back()->with('success', 'Brand status updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Brand  $brand
     * @return \Illuminate\Http\Response
     */
    public function destroy(Brand $brand)
    {
        $brand->delete();
        return redirect()->back()->with('success', 'Brand deleted successfully.');
    }
}
