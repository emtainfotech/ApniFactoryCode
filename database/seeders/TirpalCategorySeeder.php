<?php

namespace Database\Seeders;

use App\Services\CategoryTemplateService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TirpalCategorySeeder extends Seeder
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

        // 1. Reuse existing Tirpal / Tarpaulin main category if present, otherwise create it
        $existingMain = DB::table('main_categories')
            ->whereRaw('LOWER(TRIM(name)) IN (?, ?, ?, ?)', [
                'tirpal',
                'tarpaulin',
                'tirpal / tarpaulin',
                'tirpal & tarpaulin',
            ])
            ->first();

        if ($existingMain) {
            $tirpalMainId = (int) $existingMain->id;
            $mainUpdate = [
                'title'      => 'HDPE, LDPE, Silpaulin, PVC Coated & Cotton Canvas Waterproof Tirpal Sheets',
                'status'     => $mainActiveStatus,
                'updated_at' => $now,
            ];
            if (empty($existingMain->image) || $existingMain->image === 'default.png') {
                $mainUpdate['image'] = 'category/tirpal-main-tarpaulin.png';
            }
            if ($hasMainCatTemplate) {
                $mainUpdate['catalogue_type'] = 'tirpal_tarpaulin';
            }
            DB::table('main_categories')->where('id', $tirpalMainId)->update($mainUpdate);
        } else {
            $mainPayload = [
                'name'       => 'Tirpal / Tarpaulin',
                'title'      => 'HDPE, LDPE, Silpaulin, PVC Coated & Cotton Canvas Waterproof Tirpal Sheets',
                'image'      => 'category/tirpal-main-tarpaulin.png',
                'status'     => $mainActiveStatus,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if ($hasMainCatTemplate) {
                $mainPayload['catalogue_type'] = 'tirpal_tarpaulin';
            }
            if (Schema::hasColumn('main_categories', 'sequence')) {
                $maxSeq = (int) (DB::table('main_categories')->max('sequence') ?? 0);
                $mainPayload['sequence'] = $maxSeq + 1;
            }
            $tirpalMainId = (int) DB::table('main_categories')->insertGetId($mainPayload);
        }

        // 2. Categories under Tirpal / Tarpaulin Main Category
        $categories = [
            [
                'name'  => 'HDPE & LDPE Tirpal (Tarpaulin)',
                'title' => 'Woven Laminated Waterproof HDPE & LDPE Tirpal Sheets (90–300 GSM, 9x6 ft to 80x30 ft)',
                'image' => 'category/tirpal-hdpe-ldpe.png',
            ],
            [
                'name'  => 'Silpaulin Cross-Laminated Tirpal',
                'title' => 'Multilayer Cross-Laminated UV Stabilized Tarpaulin Sheets (IS 14611 / 70–250 GSM)',
                'image' => 'category/tirpal-silpaulin-cross-laminated.png',
            ],
            [
                'name'  => 'PVC Coated Nylon Tirpal',
                'title' => 'Heavy-Duty Truck, Tempo, Industrial & Fire-Retardant PVC Tarpaulin (400–650 GSM)',
                'image' => 'category/tirpal-pvc-coated-nylon.png',
            ],
            [
                'name'  => 'Cotton Canvas Waterproof Tirpal',
                'title' => 'Wax-Proofed & Rot-Resistant Breathable Cotton Canvas Tarpaulin Sheets',
                'image' => 'category/tirpal-cotton-canvas.png',
            ],
            [
                'name'  => 'Agri Pond Liner, Shade Net & UV Film',
                'title' => 'Biofloc / Agriculture Pond Liners (300–500 Micron), Shade Nets & Greenhouse UV Films',
                'image' => 'category/tirpal-agri-pond-liner-shade-net.png',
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
                'maincategory_id' => $tirpalMainId,
                'status'          => $catActiveStatus,
                'updated_at'      => $now,
            ];
            if ($hasCatMid) {
                $payload['mid'] = $tirpalMainId;
            }
            if ($hasCatAddby) {
                $payload['addby'] = 0;
            }
            if ($hasCatAdminStatus) {
                $payload['adminstatus'] = 'approved';
            }
            if ($hasCatTemplate) {
                $payload['catalogue_type'] = 'tirpal_tarpaulin';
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

        // 3. 4th-tier SubCategories under Tirpal
        if (Schema::hasTable('sub_categories')) {
            $subCategories = [
                ['cat' => 'HDPE & LDPE Tirpal (Tarpaulin)',      'name' => 'HDPE Laminated Tirpal (140 / 170 / 200 / 250 GSM)', 'title' => 'Standard Multi-Purpose Blue, Yellow, Black & Silver Tirpal'],
                ['cat' => 'HDPE & LDPE Tirpal (Tarpaulin)',      'name' => 'Heavy Transport & Warehouse Tirpal (250–350 GSM)',   'title' => 'Reinforced Eyelet Hemmed Truck & Godown Covers'],
                ['cat' => 'HDPE & LDPE Tirpal (Tarpaulin)',      'name' => 'LDPE Virgin Black / Clear Waterproof Sheet',         'title' => 'Monsoon Construction & Slab Curing LDPE Roll / Cut Sheet'],
                ['cat' => 'Silpaulin Cross-Laminated Tirpal',    'name' => 'Cross-Laminated UV Tirpal (IS 14611)',               'title' => 'Tear-Resistant Cross-Laminated Sheets (90–250 GSM)'],
                ['cat' => 'Silpaulin Cross-Laminated Tirpal',    'name' => 'Fumigation & Grain Covering Silpaulin',              'title' => 'Agricultural Grain & Mandi Protection Covers'],
                ['cat' => 'PVC Coated Nylon Tirpal',             'name' => 'PVC Truck & Highway Body Tarpaulin',                 'title' => '450–650 GSM Tear-Proof Commercial Vehicle Covers'],
                ['cat' => 'PVC Coated Nylon Tirpal',             'name' => 'Pandal, Canopy & Industrial Shed PVC Sheet',         'title' => 'Heat-Sealed Fire-Retardant Coated Tirpal'],
                ['cat' => 'Cotton Canvas Waterproof Tirpal',     'name' => 'Olive Green / Grey Waxed Cotton Canvas',             'title' => 'Breathable Waterproof Machinery & Truck Canvas'],
                ['cat' => 'Agri Pond Liner, Shade Net & UV Film','name' => 'HDPE / LDPE Agri & Biofloc Pond Liner',              'title' => '300–500 Micron Geomembrane Waterproof Liner'],
                ['cat' => 'Agri Pond Liner, Shade Net & UV Film','name' => 'Green Agro Shade Net & Polyhouse UV Film',           'title' => '50% / 75% / 90% UV Stabilized Agri Netting'],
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

                $subImg = $categoryImagesByName[$sc['cat']] ?? 'category/tirpal-main-tarpaulin.png';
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
                    $subPayload['mid'] = $tirpalMainId;
                }
                if ($hasSubCid) {
                    $subPayload['cid'] = $cid;
                }
                if ($hasSubMainId) {
                    $subPayload['maincategory_id'] = $tirpalMainId;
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

        // 4. Seed standard Tirpal Cut Sizes in box_packings (inch/ft / sq.ft format, 1 Pc default)
        if (Schema::hasTable('box_packings')) {
            $tirpalSizes = [
                '9 x 6 ft / 54 sq.ft',
                '9 x 9 ft / 81 sq.ft',
                '10 x 6 ft / 60 sq.ft',
                '10 x 9 ft / 90 sq.ft',
                '12 x 9 ft / 108 sq.ft',
                '12 x 12 ft / 144 sq.ft',
                '15 x 12 ft / 180 sq.ft',
                '18 x 12 ft / 216 sq.ft',
                '18 x 15 ft / 270 sq.ft',
                '21 x 15 ft / 315 sq.ft',
                '24 x 18 ft / 432 sq.ft',
                '27 x 21 ft / 567 sq.ft',
                '27 x 24 ft / 648 sq.ft',
                '30 x 18 ft / 540 sq.ft',
                '30 x 21 ft / 630 sq.ft',
                '30 x 24 ft / 720 sq.ft',
                '30 x 27 ft / 810 sq.ft',
                '30 x 30 ft / 900 sq.ft',
                '36 x 24 ft / 864 sq.ft',
                '36 x 27 ft / 972 sq.ft',
                '36 x 30 ft / 1080 sq.ft',
                '40 x 30 ft / 1200 sq.ft',
                '40 x 36 ft / 1440 sq.ft',
                '50 x 30 ft / 1500 sq.ft',
                '80 x 30 ft / 2400 sq.ft',
            ];

            $boxActiveStatus = CategoryTemplateService::resolveTableStatusValue('box_packings', true);

            foreach ($tirpalSizes as $szName) {
                $exists = DB::table('box_packings')
                    ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($szName)])
                    ->first();

                $bpPayload = [
                    'name'            => $szName,
                    'pcs'             => 1,
                    'status'          => $boxActiveStatus,
                    'maincategory_id' => $tirpalMainId,
                    'updated_at'      => $now,
                ];
                if (Schema::hasColumn('box_packings', 'mid')) {
                    $bpPayload['mid'] = $tirpalMainId;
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
