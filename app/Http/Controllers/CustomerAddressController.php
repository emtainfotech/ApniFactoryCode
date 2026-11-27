<?php

namespace App\Http\Controllers;

use App\Models\CustomerAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class CustomerAddressController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $customerId = $request->input('customer_id');
        $rmn = CustomerAddress::where('customer_id', $customerId)->get();

        // Ensure every address has a valid type (fallback to 'transport' if null/empty)
        $rmn->transform(function ($item) {
            if (empty($item->type)) {
                $item->type = 'transport';
            }
            return $item;
        });

        return response()->json([
            "status" => true,
            "code" => 100,
            "msg" => "Successfully Show",
            "data" => $rmn
        ]);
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
        // Auto-heal schema if 'type' column is missing from database
        try {
            if (Schema::hasTable('customer_addresses') && !Schema::hasColumn('customer_addresses', 'type')) {
                Schema::table('customer_addresses', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('type')->default('transport')->nullable()->after('identityname');
                });
            }
        } catch (\Throwable $e) {}

        $memberid = $request->input('customer_id');
        $name = $request->input('name');
        $landmark1 = $request->input('landmark1') ?: $request->input('address');
        $landmark2 = $request->input('landmark2') ?: $request->input('landmark');
        $city = $request->input('city');
        $state = $request->input('state');
        $country = $request->input('country') ?: 'India';
        $pincode = $request->input('pincode');
        $phoneno = $request->input('phoneno');
        $location = $request->input('location') ?: 'NA';
        $identityname = $request->input('identityname');
        $type = $request->input('type') ?: 'transport';

        $data = [
            "customer_id" => $memberid,
            "name" => $name,
            "landmark1" => $landmark1,
            "landmark2" => $landmark2,
            "city" => $city,
            "state" => $state,
            "country" => $country,
            "pincode" => $pincode,
            "phoneno" => $phoneno,
            "location" => $location,
            "identityname" => $identityname,
        ];

        if (Schema::hasColumn('customer_addresses', 'type')) {
            $data["type"] = $type;
        }

        $insrt = CustomerAddress::insertGetId($data);
        $dataw = CustomerAddress::where("id", $insrt)->first();
        if ($dataw && empty($dataw->type)) {
            $dataw->type = $type;
        }

        return response()->json([
            "status" => true,
            "code" => 100,
            "msg" => "Successfully Added",
            "data" => $dataw
        ]);
    }

    /**
     * Display the specified resource.
     *
     * @param  mixed  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $address = CustomerAddress::find($id);
        if ($address && empty($address->type)) {
            $address->type = 'transport';
        }
        return response()->json([
            "status" => true,
            "code" => 100,
            "msg" => "Successfully Show",
            "data" => $address
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\CustomerAddress  $customerAddress
     * @return \Illuminate\Http\Response
     */
    public function edit(CustomerAddress $customerAddress)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  mixed  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        // Auto-heal schema if 'type' column is missing from database
        try {
            if (Schema::hasTable('customer_addresses') && !Schema::hasColumn('customer_addresses', 'type')) {
                Schema::table('customer_addresses', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('type')->default('transport')->nullable()->after('identityname');
                });
            }
        } catch (\Throwable $e) {}

        $memberid = $request->input('customer_id');
        $name = $request->input('name');
        $landmark1 = $request->input('landmark1') ?: $request->input('address');
        $landmark2 = $request->input('landmark2') ?: $request->input('landmark');
        $city = $request->input('city');
        $state = $request->input('state');
        $country = $request->input('country') ?: 'India';
        $pincode = $request->input('pincode');
        $phoneno = $request->input('phoneno');
        $location = $request->input('location') ?: 'NA';
        $identityname = $request->input('identityname');
        $type = $request->input('type');

        $data = [
            "customer_id" => $memberid,
            "name" => $name,
            "landmark1" => $landmark1,
            "landmark2" => $landmark2,
            "city" => $city,
            "state" => $state,
            "country" => $country,
            "pincode" => $pincode,
            "phoneno" => $phoneno,
            "location" => $location,
            "identityname" => $identityname,
        ];

        if ($type && Schema::hasColumn('customer_addresses', 'type')) {
            $data["type"] = $type;
        }

        CustomerAddress::where("id", $id)->update($data);
        $updated = CustomerAddress::where("id", $id)->first();
        if ($updated && empty($updated->type)) {
            $updated->type = $type ?: 'transport';
        }

        return response()->json([
            "status" => true,
            "code" => 100,
            "msg" => "Successfully Updated",
            "data" => $updated ?: $data
        ]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  mixed  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        CustomerAddress::where("id", $id)->delete();
        return response()->json([
            "status" => true,
            "code" => 100,
            "msg" => "Successfully Deleted"
        ]);
    }
}
