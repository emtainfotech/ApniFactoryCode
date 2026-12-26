<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PipesCategorySeeder extends Seeder
{
    public function run(): void
    {
        if (!Schema::hasTable('main_categories') || !Schema::hasTable('categories')) {
            return;
        }

        $now = now();
        $hasMainCatTemplate = Schema::hasColumn('main_categories', 'catalogue_type');
        $hasCatTemplate = Schema::hasColumn('categories', 'catalogue_type');
        $hasCatMid = Schema::hasColumn('categories', 'mid');
        $hasCatAdminStatus = Schema::hasColumn('categories', 'adminstatus');

        // 1. Reuse existing Pipes main category if present, otherwise create it
        $existingMain = DB::table('main_categories')
            ->whereRaw('LOWER(TRIM(name)) IN (?, ?, ?, ?)', [
                'pipes',
                'pipes & fittings',
                'pipes & plumbing fittings',
                'pipes and fittings',
            ])
            ->first();

        if ($existingMain) {
            $pipesMainId = (int) $existingMain->id;
            $mainUpdate = ['status' => 'Active', 'updated_at' => $now];
            if ($hasMainCatTemplate && empty($existingMain->catalogue_type)) {
                $mainUpdate['catalogue_type'] = 'pipes_fittings';
            }
            DB::table('main_categories')->where('id', $pipesMainId)->update($mainUpdate);
        } else {
            $mainPayload = [
                'name'       => 'Pipes & Plumbing Fittings',
                'title'      => 'Pipes, Fittings & Drainage Systems',
                'image'      => 'default.png',
                'status'     => 'Active',
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if ($hasMainCatTemplate) {
                $mainPayload['catalogue_type'] = 'pipes_fittings';
            }
            if (Schema::hasColumn('main_categories', 'sequence')) {
                $maxSeq = (int) (DB::table('main_categories')->max('sequence') ?? 0);
                $mainPayload['sequence'] = $maxSeq + 1;
            }
            $pipesMainId = (int) DB::table('main_categories')->insertGetId($mainPayload);
        }

        // 2. Categories under Pipes Main Category (used for Brand registration & Seller Product creation)
        $categories = [
            [
                'name'  => 'CPVC Pipes & Fittings',
                'title' => 'CPVC Hot & Cold Water Plumbing System (SDR-11 / SDR-13.5 / SCH-40 & SCH-80)',
            ],
            [
                'name'  => 'uPVC Plumbing Pipes & Fittings',
                'title' => 'uPVC ASTM Plumbing System & Pressure Fittings',
            ],
            [
                'name'  => 'SWR Drainage Pipes & Fittings',
                'title' => 'SWR Leak-Proof Drainage Pipes, Ringfit & Selfit Fittings',
            ],
            [
                'name'  => 'Eco-Drain Underground Pipes',
                'title' => 'Eco-Drain Underground uPVC Drainage Pipes & Chambers',
            ],
        ];

        $categoryIdsByName = [];
        foreach ($categories as $idx => $cat) {
            $existingCat = DB::table('categories')
                ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($cat['name'])])
                ->first();

            $payload = [
                'title'           => $cat['title'],
                'maincategory_id' => $pipesMainId,
                'status'          => 'Active',
                'updated_at'      => $now,
            ];
            if ($hasCatMid) {
                $payload['mid'] = $pipesMainId;
            }
            if ($hasCatAdminStatus) {
                $payload['adminstatus'] = 'approved';
            }
            if ($hasCatTemplate) {
                $payload['catalogue_type'] = 'pipes_fittings';
            }

            if ($existingCat) {
                DB::table('categories')->where('id', $existingCat->id)->update($payload);
                $categoryIdsByName[$cat['name']] = (int) $existingCat->id;
            } else {
                $payload['name'] = $cat['name'];
                $payload['image'] = 'default.png';
                if (Schema::hasColumn('categories', 'sequence')) {
                    $payload['sequence'] = $idx + 1;
                }
                $payload['created_at'] = $now;
                $categoryIdsByName[$cat['name']] = (int) DB::table('categories')->insertGetId($payload);
            }
        }

        // 3. 4th-tier SubCategories for testing nested catalogue browsing & sidebar
        if (Schema::hasTable('sub_categories')) {
            $subCategories = [
                ['cat' => 'CPVC Pipes & Fittings',          'name' => 'CPVC Pipes (SDR-11 & SDR-13.5)',          'title' => 'CPVC Hot & Cold Pipes'],
                ['cat' => 'CPVC Pipes & Fittings',          'name' => 'CPVC Elbows, Tees & Couplers',            'title' => 'CPVC Plumbing Fittings'],
                ['cat' => 'CPVC Pipes & Fittings',          'name' => 'CPVC Brass Fittings & Valves',            'title' => 'Brass MTA, FTA & Ball Valves'],
                ['cat' => 'uPVC Plumbing Pipes & Fittings', 'name' => 'uPVC ASTM Pipes (SCH-40 & SCH-80)',       'title' => 'uPVC Threaded & Plain Pipes'],
                ['cat' => 'uPVC Plumbing Pipes & Fittings', 'name' => 'uPVC Reducers, Bushes & Tank Connectors', 'title' => 'uPVC Plumbing Fittings'],
                ['cat' => 'SWR Drainage Pipes & Fittings',  'name' => "SWR Superfit 'O' Ring Pipes & Bends",     'title' => 'SWR Superfit Drainage'],
                ['cat' => 'SWR Drainage Pipes & Fittings',  'name' => 'SWR Selfit Fittings & Nahani Traps',      'title' => 'SWR Selfit & Floor Traps'],
                ['cat' => 'Eco-Drain Underground Pipes',    'name' => 'Eco-Drain Underground Pipes (3m & 6m)',   'title' => 'Underground Drainage System'],
            ];

            $hasSubMid = Schema::hasColumn('sub_categories', 'mid');
            $hasSubCid = Schema::hasColumn('sub_categories', 'cid');
            $hasSubMainId = Schema::hasColumn('sub_categories', 'maincategory_id');
            $hasSubCatId = Schema::hasColumn('sub_categories', 'category_id');

            foreach ($subCategories as $sc) {
                $cid = $categoryIdsByName[$sc['cat']] ?? null;
                if (!$cid) {
                    continue;
                }
                $exists = DB::table('sub_categories')
                    ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($sc['name'])])
                    ->where(function ($q) use ($cid, $hasSubCid, $hasSubCatId) {
                        if ($hasSubCatId) {
                            $q->where('category_id', $cid);
                        }
                        if ($hasSubCid) {
                            $hasSubCatId ? $q->orWhere('cid', $cid) : $q->where('cid', $cid);
                        }
                    })
                    ->first();

                $subPayload = [
                    'name'       => $sc['name'],
                    'title'      => $sc['title'],
                    'image'      => 'default.png',
                    'status'     => 'Active',
                    'updated_at' => $now,
                ];
                if ($hasSubMid) {
                    $subPayload['mid'] = $pipesMainId;
                }
                if ($hasSubCid) {
                    $subPayload['cid'] = $cid;
                }
                if ($hasSubMainId) {
                    $subPayload['maincategory_id'] = $pipesMainId;
                }
                if ($hasSubCatId) {
                    $subPayload['category_id'] = $cid;
                }

                if ($exists) {
                    DB::table('sub_categories')->where('id', $exists->id)->update($subPayload);
                } else {
                    $subPayload['created_at'] = $now;
                    DB::table('sub_categories')->insert($subPayload);
                }
            }
        }

        // 4. Standard Pipe & Fitting BoxPackings from PARAS/PLASTO Catalogues
        if (Schema::hasTable('box_packings')) {
            $pipePackings = [
                ['name' => '1/2" (15 mm)', 'pcs' => 50],
                ['name' => '3/4" (20 mm)', 'pcs' => 50],
                ['name' => '1" (25 mm)', 'pcs' => 25],
                ['name' => '1 1/4" (32 mm)', 'pcs' => 20],
                ['name' => '1 1/2" (40 mm)', 'pcs' => 10],
                ['name' => '2" (50 mm)', 'pcs' => 10],
                ['name' => '2 1/2" (65 mm)', 'pcs' => 5],
                ['name' => '2 1/2" (75 mm)', 'pcs' => 10],
                ['name' => '3" (80 mm)', 'pcs' => 3],
                ['name' => '3" (90 mm)', 'pcs' => 10],
                ['name' => '4" (100 mm)', 'pcs' => 2],
                ['name' => '4" (110 mm)', 'pcs' => 1],
                ['name' => '6" (160 mm)', 'pcs' => 1],
                ['name' => '8" (200 mm)', 'pcs' => 1],
            ];

            foreach ($pipePackings as $pp) {
                $exists = DB::table('box_packings')
                    ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($pp['name'])])
                    ->where('pcs', $pp['pcs'])
                    ->first();

                if (!$exists) {
                    DB::table('box_packings')->insert([
                        'name'            => $pp['name'],
                        'pcs'             => $pp['pcs'],
                        'maincategory_id' => $pipesMainId,
                        'status'          => 'Active',
                        'created_at'      => $now,
                        'updated_at'      => $now,
                    ]);
                }
            }
        }

        try {
            Cache::forget('admin_pending_categories_badge');
        } catch (\Throwable $e) {
        }
    }
}
