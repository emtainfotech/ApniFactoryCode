<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Company;
use App\Services\SellerDashboardService;
use Illuminate\Http\Request;
use DB;
use Auth;
class AdminController extends Controller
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
    
    public function index(SellerDashboardService $dashboardService)
    {
        $user = Auth::user();
        $sellerUserId = $user && method_exists($user, 'resolveSellerUserId')
            ? $user->resolveSellerUserId()
            : (int) Auth::id();
        $dashboard = $dashboardService->buildForSeller($sellerUserId);
        return view('seller.dashboard', compact('dashboard'));
    }
    
    public function login()
    {
        return redirect()->route('login');
    }

    /**
     * Legacy seller signup fallback redirected cleanly to the verified registration route.
     */
    public function store(Request $request)
    {
        return redirect()->route('register');
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Admin  $admin
     * @return \Illuminate\Http\Response
     */
    public function show(Admin $admin)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Admin  $admin
     * @return \Illuminate\Http\Response
     */
    public function edit(Admin $admin)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Admin  $admin
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Admin $admin)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Admin  $admin
     * @return \Illuminate\Http\Response
     */
    public function destroy(Admin $admin)
    {
        //
    }
}
