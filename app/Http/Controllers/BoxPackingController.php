<?php

namespace App\Http\Controllers;

use App\Models\BoxPacking;
use Illuminate\Http\Request;

class BoxPackingController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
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
        //
    }

    /**
     * Quick-create a pack size (BoxPacking) directly from Seller Add/Edit Product forms.
     */
    public function quickStore(Request $request)
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:100',
            'pcs'             => 'nullable|integer|min:1|max:10000',
            'maincategory_id' => 'nullable|integer',
        ]);

        $name = \App\Helper\Helper::formatSizeInchMm(trim((string) $validated['name']));
        $pcs = !empty($validated['pcs']) ? (int) $validated['pcs'] : 1;
        $mainCatId = !empty($validated['maincategory_id']) ? (int) $validated['maincategory_id'] : 0;

        $existing = BoxPacking::whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
        if ($existing) {
            if (!in_array((string) $existing->status, ['1', 'Active', 'active'], true)) {
                $existing->update(['status' => '1']);
            }
            \Illuminate\Support\Facades\Cache::forget('filament_boxpackings_pluck');
            \Illuminate\Support\Facades\Cache::forget('filament_boxpackings_label_pluck');

            return response()->json([
                'status'  => true,
                'created' => false,
                'message' => 'Size already exists and is now selected.',
                'packing' => [
                    'id'    => (int) $existing->id,
                    'name'  => \App\Helper\Helper::formatSizeInchMm((string) $existing->name),
                    'pcs'   => (int) ($existing->pcs ?: 1),
                    'label' => \App\Helper\Helper::formatBoxPackingWithPcs($existing->name, $existing->pcs),
                ],
            ]);
        }

        $packing = BoxPacking::create([
            'name'            => $name,
            'pcs'             => $pcs,
            'maincategory_id' => $mainCatId,
            'status'          => '1',
        ]);

        \Illuminate\Support\Facades\Cache::forget('filament_boxpackings_pluck');
        \Illuminate\Support\Facades\Cache::forget('filament_boxpackings_label_pluck');

        return response()->json([
            'status'  => true,
            'created' => true,
            'message' => "Size '{$packing->name}' created successfully.",
            'packing' => [
                'id'    => (int) $packing->id,
                'name'  => \App\Helper\Helper::formatSizeInchMm((string) $packing->name),
                'pcs'   => (int) ($packing->pcs ?: 1),
                'label' => \App\Helper\Helper::formatBoxPackingWithPcs($packing->name, $packing->pcs),
            ],
        ]);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\BoxPacking  $boxPacking
     * @return \Illuminate\Http\Response
     */
    public function show(BoxPacking $boxPacking)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\BoxPacking  $boxPacking
     * @return \Illuminate\Http\Response
     */
    public function edit(BoxPacking $boxPacking)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\BoxPacking  $boxPacking
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, BoxPacking $boxPacking)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\BoxPacking  $boxPacking
     * @return \Illuminate\Http\Response
     */
    public function destroy(BoxPacking $boxPacking)
    {
        //
    }
}
