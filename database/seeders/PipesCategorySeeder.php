<?php

namespace Database\Seeders;

use App\Services\CategoryTemplateService;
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
        $hasCatAddby = Schema::hasColumn('categories', 'addby');
        $hasCatAdminStatus = Schema::hasColumn('categories', 'adminstatus');
        $mainActiveStatus = CategoryTemplateService::resolveTableStatusValue('main_categories', true);
        $catActiveStatus = CategoryTemplateService::resolveTableStatusValue('categories', true);
        $catDeactiveStatus = CategoryTemplateService::resolveTableStatusValue('categories', false);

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
            $mainUpdate = [
                'title'      => 'CPVC, SWR & Eco-Drain Plumbing & Drainage Systems',
                'status'     => $mainActiveStatus,
                'updated_at' => $now,
            ];
            if (empty($existingMain->image) || $existingMain->image === 'default.png') {
                $mainUpdate['image'] = 'category/pipes-main-plumbing-fittings.png';
            }
            if ($hasMainCatTemplate) {
                $mainUpdate['catalogue_type'] = 'pipes_fittings';
            }
            DB::table('main_categories')->where('id', $pipesMainId)->update($mainUpdate);
        } else {
            $mainPayload = [
                'name'       => 'Pipes & Plumbing Fittings',
                'title'      => 'CPVC, SWR & Eco-Drain Plumbing & Drainage Systems',
                'image'      => 'category/pipes-main-plumbing-fittings.png',
                'status'     => $mainActiveStatus,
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

        // Deactivate previously seeded legacy (Plasto uPVC Plumbing) category if present and unused
        DB::table('categories')
            ->where('maincategory_id', $pipesMainId)
            ->whereRaw('LOWER(TRIM(name)) = ?', ['upvc plumbing pipes & fittings'])
            ->update(['status' => $catDeactiveStatus, 'updated_at' => $now]);

        // 2. The 3 Plumbing & Drainage Categories under Pipes Main Category
        $categories = [
            [
                'name'          => 'CPVC Pipes & Fittings',
                'title'         => 'CPVC Plumbing System for Hot & Cold Water (IS 15778 / IS 17546 / ASTM F441)',
                'catalogue_type'=> 'pipes_fittings',
                'image'         => 'category/pipes-cpvc-system.png',
            ],
            [
                'name'          => 'SWR Drainage Pipes & Fittings',
                'title'         => "Superfit SWR Pipes (IS 13592), 'O' Ring / Selfit & Aqua Fittings (IS 14735)",
                'catalogue_type'=> 'pipes_fittings',
                'image'         => 'category/pipes-swr-drainage.png',
            ],
            [
                'name'          => 'Eco-Drain Underground Pipes',
                'title'         => "Eco-Drain & uPVC Underground Drainage System ('O' Ring & Selfit — 110/160/200mm)",
                'catalogue_type'=> 'pipes_fittings',
                'image'         => 'category/pipes-ecodrain-underground.png',
            ],
        ];

        $categoryIdsByName = [];
        $categoryImagesByName = [];
        foreach ($categories as $idx => $cat) {
            $existingCat = DB::table('categories')
                ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($cat['name'])])
                ->first();

            $payload = [
                'title'           => $cat['title'],
                'maincategory_id' => $pipesMainId,
                'status'          => $catActiveStatus,
                'updated_at'      => $now,
            ];
            if ($hasCatMid) {
                $payload['mid'] = $pipesMainId;
            }
            if ($hasCatAddby) {
                $payload['addby'] = 0;
            }
            if ($hasCatAdminStatus) {
                $payload['adminstatus'] = 'approved';
            }
            if ($hasCatTemplate) {
                $payload['catalogue_type'] = $cat['catalogue_type'];
            }

            if ($existingCat) {
                if (empty($existingCat->image) || $existingCat->image === 'default.png') {
                    $payload['image'] = $cat['image'];
                }
                DB::table('categories')->where('id', $existingCat->id)->update($payload);
                $categoryIdsByName[$cat['name']] = (int) $existingCat->id;
            } else {
                $payload['name'] = $cat['name'];
                $payload['image'] = $cat['image'];
                if (Schema::hasColumn('categories', 'sequence')) {
                    $payload['sequence'] = $idx + 1;
                }
                $payload['created_at'] = $now;
                $categoryIdsByName[$cat['name']] = (int) DB::table('categories')->insertGetId($payload);
            }
            $categoryImagesByName[$cat['name']] = $cat['image'];
        }

        // 3. SubCategories matching the 3 Plumbing & Drainage Systems
        if (Schema::hasTable('sub_categories')) {
            $subCategories = [
                ['cat' => 'CPVC Pipes & Fittings',         'name' => 'CPVC Pipes (SDR-11, SDR-13.5, SCH-40 & SCH-80)',         'title' => '3m & 5m Hot & Cold Water Pipes (IS 15778 / ASTM F441)'],
                ['cat' => 'CPVC Pipes & Fittings',         'name' => 'CPVC Plain Fittings (Elbow, Tee, Coupler & Reducers)',   'title' => 'SDR-11 (IS 17546) & SCH-80 (ASTM F439) Fittings'],
                ['cat' => 'CPVC Pipes & Fittings',         'name' => 'CPVC Brass Fittings & 3-in-1 Mixer Adaptors',           'title' => 'Brass MTA, FTA, Elbow, Tee & Mixer Adaptors'],
                ['cat' => 'CPVC Pipes & Fittings',         'name' => 'CPVC Valves, Concealed Cocks & Accessories',            'title' => 'Ball Valves, Cocks, Solvent Cement, PTFE Tape & Filters'],
                ['cat' => 'SWR Drainage Pipes & Fittings', 'name' => 'SWR Superfit Pipes (Type A 4kg, Type B 6kg & 2.5kg)',   'title' => 'Single, Double & Selfit Socket Pipes (IS 13592)'],
                ['cat' => 'SWR Drainage Pipes & Fittings', 'name' => "SWR Superfit 'O' Ring & Aqua Fittings",                 'title' => 'Bends, Tees, Wyes & Reducers (IS 14735)'],
                ['cat' => 'SWR Drainage Pipes & Fittings', 'name' => 'SWR Selfit Fittings, Traps, Covers & Lubricant',        'title' => 'Selfit, Nahani/Multi Floor Traps, Drainage Cover & Lubricant'],
                ['cat' => 'Eco-Drain Underground Pipes',   'name' => 'Eco-Drain & Cavity Hole Pipes (3m & 6m)',               'title' => '110mm, 160mm & 200mm Eco-Drain & Eco-Drain Aqua Pipes'],
                ['cat' => 'Eco-Drain Underground Pipes',   'name' => "uPVC Underground Drainage 'O' Ring & Selfit Fittings",  'title' => "4\" (110mm) & 6\" (160mm) 'O' Ring and Selfit Bends, Tees & Wyes"],
                ['cat' => 'Eco-Drain Underground Pipes',   'name' => 'Eco-Drain Chambers, Reducers & Gully Traps',            'title' => 'Fabricated Sockets, Elbows, Reducers & Square Gully Trap'],
            ];

            $hasSubMid = Schema::hasColumn('sub_categories', 'mid');
            $hasSubCid = Schema::hasColumn('sub_categories', 'cid');
            $hasSubMainId = Schema::hasColumn('sub_categories', 'maincategory_id');
            $hasSubCatId = Schema::hasColumn('sub_categories', 'category_id');
            $subActiveStatus = CategoryTemplateService::resolveTableStatusValue('sub_categories', true);

            foreach ($subCategories as $sc) {
                $cid = $categoryIdsByName[$sc['cat']] ?? null;
                if (!$cid) {
                    continue;
                }
                $exists = DB::table('sub_categories')
                    ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($sc['name'])])
                    ->first();

                $subImg = $categoryImagesByName[$sc['cat']] ?? 'category/pipes-main-plumbing-fittings.png';
                $subPayload = [
                    'name'       => $sc['name'],
                    'title'      => $sc['title'],
                    'status'     => $subActiveStatus,
                    'updated_at' => $now,
                ];
                if (!$exists || empty($exists->image) || $exists->image === 'default.png') {
                    $subPayload['image'] = $subImg;
                }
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

        // 4. Standard Pipe & Fitting BoxPackings (inch / mm format)
        if (Schema::hasTable('box_packings')) {
            // Normalize any existing bracketed pipe packings in DB (e.g. "8 (200)", "1/2\" (15 mm)") -> "8 inch / 200 mm"
            try {
                $existingRows = DB::table('box_packings')->get(['id', 'name']);
                foreach ($existingRows as $bpRow) {
                    $formatted = \App\Helper\Helper::formatSizeInchMm($bpRow->name);
                    if ($formatted !== '' && $formatted !== $bpRow->name) {
                        DB::table('box_packings')->where('id', $bpRow->id)->update([
                            'name'       => $formatted,
                            'updated_at' => $now,
                        ]);
                    }
                }
            } catch (\Throwable $e) {
            }

            $pipePackings = [
                ['name' => '1/2 inch / 15 mm', 'pcs' => 50],
                ['name' => '3/4 inch / 20 mm', 'pcs' => 50],
                ['name' => '1 inch / 25 mm', 'pcs' => 25],
                ['name' => '1 1/4 inch / 32 mm', 'pcs' => 20],
                ['name' => '1 1/2 inch / 40 mm', 'pcs' => 10],
                ['name' => '1 1/2 inch / 50 mm', 'pcs' => 20],
                ['name' => '2 inch / 50 mm', 'pcs' => 10],
                ['name' => '2 inch / 63 mm', 'pcs' => 58],
                ['name' => '2 1/2 inch / 65 mm', 'pcs' => 5],
                ['name' => '2 1/2 inch / 75 mm', 'pcs' => 10],
                ['name' => '3 inch / 80 mm', 'pcs' => 3],
                ['name' => '3 inch / 90 mm', 'pcs' => 10],
                ['name' => '4 inch / 100 mm', 'pcs' => 2],
                ['name' => '4 inch / 110 mm', 'pcs' => 1],
                ['name' => '4 1/2 inch / 125 mm', 'pcs' => 31],
                ['name' => '6 inch / 160 mm', 'pcs' => 1],
                ['name' => '8 inch / 200 mm', 'pcs' => 1],
            ];

            $boxActiveStatus = CategoryTemplateService::resolveTableStatusValue('box_packings', true);

            foreach ($pipePackings as $pp) {
                $exists = DB::table('box_packings')
                    ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($pp['name'])])
                    ->first();

                $bpPayload = [
                    'name'            => $pp['name'],
                    'pcs'             => $pp['pcs'],
                    'status'          => $boxActiveStatus,
                    'maincategory_id' => $pipesMainId,
                    'updated_at'      => $now,
                ];
                if (Schema::hasColumn('box_packings', 'mid')) {
                    $bpPayload['mid'] = $pipesMainId;
                }

                if ($exists) {
                    DB::table('box_packings')->where('id', $exists->id)->update($bpPayload);
                } else {
                    $bpPayload['created_at'] = $now;
                    DB::table('box_packings')->insert($bpPayload);
                }
            }
        }

        try {
            Cache::forget('api_maincategory_list');
            Cache::forget('api_categories_list');
            Cache::forget('filament_categories_pluck');
            Cache::forget('filament_boxpackings_pluck');
            Cache::forget('filament_boxpackings_label_pluck');
        } catch (\Throwable $e) {
        }
    }
}
