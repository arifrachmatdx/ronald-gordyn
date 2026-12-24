<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\FinishedGoodStock;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\MaterialStock;
use App\Models\MaterialSubCategory;
use App\Models\Supplier;
use App\Models\Unit;
use App\Support\MaterialCategoryFields;
use App\Support\StockProcurementSync;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->wipeBusinessData();

        $units = $this->seedUnits();
        $categories = $this->seedCategories();
        $this->seedMaterialsAndStocks($units, $categories);
        $this->seedFinishedGoods();
        $this->seedCustomers();
        $this->seedSuppliers();

        StockProcurementSync::syncAll();
    }

    /** Hapus data bisnis; pertahankan users, roles, dan permissions. */
    protected function wipeBusinessData(): void
    {
        Schema::disableForeignKeyConstraints();

        $tables = [
            'notifications',
            'activity_logs',
            'customer_order_payments',
            'customer_order_items',
            'customer_order_material_items',
            'custom_order_reports',
            'customer_orders',
            'production_reports',
            'production_stock_reductions',
            'production_items',
            'productions',
            'finished_good_restock_reports',
            'finished_good_restock_stock_reductions',
            'finished_good_restocks',
            'finished_good_stocks',
            'procurement_reports',
            'stock_procurements',
            'material_stocks',
            'materials',
            'material_sub_categories',
            'material_categories',
            'customers',
            'suppliers',
            'units',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
            }
        }

        Schema::enableForeignKeyConstraints();
    }

    /**
     * @return \Illuminate\Support\Collection<string, Unit>
     */
    protected function seedUnits()
    {
        return collect([
            ['name' => 'Meter', 'code' => 'm', 'description' => 'Satuan kain, tali, dan panjang gorden.'],
            ['name' => 'Roll', 'code' => 'roll', 'description' => 'Satuan benang jahit dalam bentuk roll.'],
            ['name' => 'Pcs', 'code' => 'pcs', 'description' => 'Satuan per buah untuk aksesoris, hook, ring, dan bracket.'],
            ['name' => 'Set', 'code' => 'set', 'description' => 'Satuan paket aksesoris gorden.'],
            ['name' => 'Pair', 'code' => 'pair', 'description' => 'Satuan sepasang untuk bracket atau penahan.'],
        ])->mapWithKeys(fn (array $data): array => [
            $data['code'] => Unit::query()->create([...$data, 'is_active' => true]),
        ]);
    }

    /**
     * @return \Illuminate\Support\Collection<string, MaterialCategory>
     */
    protected function seedCategories()
    {
        return collect([
            [
                'name' => 'Kain Gorden',
                'slug' => 'kain',
                'description' => 'Kain blackout, dimout, voile, dan lining untuk jahit gorden.',
            ],
            [
                'name' => 'Perlengkapan',
                'slug' => 'perlengkapan',
                'description' => 'Perlengkapan jahit gorden seperti smokering dan kain keras.',
            ],
            [
                'name' => 'Batang',
                'slug' => 'batang',
                'description' => 'Batang / track gorden aluminium, kayu, dan bracket pemasangan.',
            ],
            [
                'name' => 'Hook & Ring',
                'slug' => 'hook-ring',
                'description' => 'Kait (hook), ring, dan bracket pemasangan gorden.',
            ],
            [
                'name' => 'Benang Jahit',
                'slug' => 'benang',
                'description' => 'Benang jahit untuk tepi, lipatan, dan finishing gorden.',
            ],
            [
                'name' => 'Aksesoris',
                'slug' => 'aksesoris',
                'description' => 'Aksesoris gorden: tali pengikat, pita, magnet, rumbai, dan velcro.',
            ],
        ])->mapWithKeys(fn (array $data): array => [
            $data['slug'] => MaterialCategory::query()->create([
                ...$data,
                'enabled_fields' => MaterialCategoryFields::MAP[$data['slug']] ?? [],
                'is_active' => true,
            ]),
        ]);
    }

    /**
     * @param  \Illuminate\Support\Collection<string, Unit>  $units
     * @param  \Illuminate\Support\Collection<string, MaterialCategory>  $categories
     */
    protected function seedMaterialsAndStocks($units, $categories): void
    {
        $catalog = [
            // Kain — sub-kategori = jenis kain; beberapa warna/motif
            [
                'sub' => ['category' => 'kain', 'name' => 'Blackout Premium', 'slug' => 'blackout-premium'],
                'variants' => [
                    [
                        'code' => 'KAIN-BLK-ABU-001',
                        'brand' => 'RonaldGordyn',
                        'color' => 'Abu-abu',
                        'pattern' => 'Polos',
                        'width_cm' => 2.80,
                        'description' => 'Blackout tebal kedap cahaya ~90%, cocok kamar hotel.',
                        'stock' => ['purchase_price' => 85000, 'selling_price' => 120000, 'stock' => 120, 'minimum_stock' => 30],
                    ],
                    [
                        'code' => 'KAIN-BLK-CKL-002',
                        'brand' => 'RonaldGordyn',
                        'color' => 'Coklat',
                        'pattern' => 'Polos',
                        'width_cm' => 2.80,
                        'description' => 'Blackout premium warna coklat untuk ruang tamu.',
                        'stock' => ['purchase_price' => 87000, 'selling_price' => 125000, 'stock' => 95, 'minimum_stock' => 25],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'kain', 'name' => 'Dimout Soft', 'slug' => 'dimout-soft'],
                'variants' => [
                    [
                        'code' => 'KAIN-DIM-CRM-001',
                        'brand' => 'SoftShade',
                        'color' => 'Cream',
                        'pattern' => 'Polos',
                        'width_cm' => 2.80,
                        'description' => 'Dimout lembut, redupkan cahaya tanpa gelap total.',
                        'stock' => ['purchase_price' => 65000, 'selling_price' => 95000, 'stock' => 80, 'minimum_stock' => 20],
                    ],
                    [
                        'code' => 'KAIN-DIM-BIR-002',
                        'brand' => 'SoftShade',
                        'color' => 'Biru Muda',
                        'pattern' => 'Polos',
                        'width_cm' => 2.80,
                        'description' => 'Dimout biru muda untuk kamar anak.',
                        'stock' => ['purchase_price' => 68000, 'selling_price' => 98000, 'stock' => 60, 'minimum_stock' => 15],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'kain', 'name' => 'Voile Transparan', 'slug' => 'voile-transparan'],
                'variants' => [
                    [
                        'code' => 'KAIN-VOI-PUT-001',
                        'brand' => 'AiryHome',
                        'color' => 'Putih',
                        'pattern' => 'Polos',
                        'width_cm' => 3.00,
                        'description' => 'Voile tipis untuk lapisan dalam gorden.',
                        'stock' => ['purchase_price' => 35000, 'selling_price' => 55000, 'stock' => 150, 'minimum_stock' => 40],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'perlengkapan', 'name' => 'Smokering', 'slug' => 'smokering'],
                'variants' => [
                    [
                        'code' => 'PERL-SMO-ABU-001',
                        'brand' => 'RonaldGordyn',
                        'color' => 'Abu-abu',
                        'pattern' => 'Garis Halus',
                        'width_cm' => 2.80,
                        'description' => 'Kain smokering siap lipat untuk gorden modern.',
                        'stock' => ['purchase_price' => 72000, 'selling_price' => 105000, 'stock' => 70, 'minimum_stock' => 20],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'perlengkapan', 'name' => 'Kain Keras', 'slug' => 'kain-keras'],
                'variants' => [
                    [
                        'code' => 'PERL-KERAS-PUT-001',
                        'brand' => 'RonaldGordyn',
                        'color' => 'Putih',
                        'pattern' => 'Polos',
                        'width_cm' => 0.15,
                        'description' => 'Kain keras / buckram untuk penguat kepala gorden.',
                        'stock' => ['purchase_price' => 18000, 'selling_price' => 28000, 'stock' => 90, 'minimum_stock' => 25],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'kain', 'name' => 'Lining', 'slug' => 'lining'],
                'variants' => [
                    [
                        'code' => 'KAIN-LIN-PUT-001',
                        'brand' => 'InnerLine',
                        'color' => 'Putih',
                        'pattern' => 'Polos',
                        'width_cm' => 2.80,
                        'description' => 'Lining dalam untuk memperkuat blackout dan melindungi kain luar.',
                        'stock' => ['purchase_price' => 28000, 'selling_price' => 42000, 'stock' => 110, 'minimum_stock' => 30],
                    ],
                ],
            ],

            // Rel
            [
                'sub' => ['category' => 'batang', 'name' => 'Batang Aluminium 2 Jalur', 'slug' => 'batang-alu-2-jalur'],
                'variants' => [
                    [
                        'code' => 'BATANG-ALU-2J-001',
                        'brand' => 'DecoTrack',
                        'color' => null,
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Batang aluminium 2 jalur, dijual per meter.',
                        'unit' => 'm',
                        'stock' => ['purchase_price' => 95000, 'selling_price' => 145000, 'stock' => 40, 'minimum_stock' => 10],
                    ],
                    [
                        'code' => 'BATANG-ALU-2J-002',
                        'brand' => 'TrackPro',
                        'color' => null,
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Batang aluminium 2 jalur premium anti karat, dijual per meter.',
                        'unit' => 'm',
                        'stock' => ['purchase_price' => 110000, 'selling_price' => 165000, 'stock' => 28, 'minimum_stock' => 8],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'batang', 'name' => 'Batang Aluminium 1 Jalur', 'slug' => 'batang-alu-1-jalur'],
                'variants' => [
                    [
                        'code' => 'BATANG-ALU-1J-001',
                        'brand' => 'DecoTrack',
                        'color' => null,
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Batang aluminium 1 jalur untuk gorden tipis/voile, dijual per meter.',
                        'unit' => 'm',
                        'stock' => ['purchase_price' => 65000, 'selling_price' => 98000, 'stock' => 55, 'minimum_stock' => 12],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'batang', 'name' => 'Track Bendable', 'slug' => 'track-bendable'],
                'variants' => [
                    [
                        'code' => 'BATANG-TRK-BND-001',
                        'brand' => 'FlexTrack',
                        'color' => null,
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Track yang bisa dilengkungkan untuk jendela lengkung, dijual per meter.',
                        'unit' => 'm',
                        'stock' => ['purchase_price' => 130000, 'selling_price' => 195000, 'stock' => 18, 'minimum_stock' => 5],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'batang', 'name' => 'Batang Kayu Klasik', 'slug' => 'batang-kayu-klasik'],
                'variants' => [
                    [
                        'code' => 'BATANG-KAY-KLK-001',
                        'brand' => 'WoodRail',
                        'color' => null,
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Batang kayu finishing natural untuk gorden klasik, dijual per meter.',
                        'unit' => 'm',
                        'stock' => ['purchase_price' => 150000, 'selling_price' => 225000, 'stock' => 15, 'minimum_stock' => 4],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'batang', 'name' => 'Bracket Batang', 'slug' => 'bracket-batang'],
                'variants' => [
                    [
                        'code' => 'BATANG-BRK-001',
                        'brand' => 'DecoTrack',
                        'color' => null,
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Bracket pemasangan batang ke dinding/plafon.',
                        'unit' => 'pcs',
                        'stock' => ['purchase_price' => 18000, 'selling_price' => 30000, 'stock' => 80, 'minimum_stock' => 20],
                    ],
                ],
            ],

            // Hook & Ring
            [
                'sub' => ['category' => 'hook-ring', 'name' => 'Hook Besi Chrome', 'slug' => 'hook-besi-chrome'],
                'variants' => [
                    [
                        'code' => 'HOOK-CHR-001',
                        'brand' => 'CurtainPro',
                        'color' => 'Chrome',
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Kait gorden chrome untuk rel aluminium.',
                        'unit' => 'pcs',
                        'stock' => ['purchase_price' => 2500, 'selling_price' => 4500, 'stock' => 500, 'minimum_stock' => 100],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'hook-ring', 'name' => 'Hook Besi Hitam', 'slug' => 'hook-besi-hitam'],
                'variants' => [
                    [
                        'code' => 'HOOK-HIT-001',
                        'brand' => 'CurtainPro',
                        'color' => 'Hitam',
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Kait gorden hitam matte.',
                        'unit' => 'pcs',
                        'stock' => ['purchase_price' => 2500, 'selling_price' => 4500, 'stock' => 420, 'minimum_stock' => 100],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'hook-ring', 'name' => 'Ring Plastik', 'slug' => 'ring-plastik'],
                'variants' => [
                    [
                        'code' => 'RING-PLS-PUT-001',
                        'brand' => 'HomeRing',
                        'color' => 'Putih',
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Ring plastik untuk gorden ring top.',
                        'unit' => 'pcs',
                        'stock' => ['purchase_price' => 800, 'selling_price' => 1500, 'stock' => 800, 'minimum_stock' => 200],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'hook-ring', 'name' => 'Ring Metal', 'slug' => 'ring-metal'],
                'variants' => [
                    [
                        'code' => 'RING-MTL-GLD-001',
                        'brand' => 'HomeRing',
                        'color' => 'Gold',
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Ring metal gold untuk gorden dekoratif.',
                        'unit' => 'pcs',
                        'stock' => ['purchase_price' => 3500, 'selling_price' => 6000, 'stock' => 250, 'minimum_stock' => 50],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'hook-ring', 'name' => 'Roller Runner', 'slug' => 'roller-runner'],
                'variants' => [
                    [
                        'code' => 'HOOK-RUN-001',
                        'brand' => 'DecoTrack',
                        'color' => 'Putih',
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Runner/roller untuk track gorden gelombang.',
                        'unit' => 'pcs',
                        'stock' => ['purchase_price' => 4000, 'selling_price' => 7500, 'stock' => 300, 'minimum_stock' => 60],
                    ],
                ],
            ],

            // Benang
            [
                'sub' => ['category' => 'benang', 'name' => 'Benang Jahit Poliester', 'slug' => 'benang-jahit-poliester'],
                'variants' => [
                    [
                        'code' => 'BENANG-POL-HIT-001',
                        'brand' => 'Singer',
                        'color' => 'Hitam',
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Benang poliester hitam untuk gorden gelap.',
                        'unit' => 'roll',
                        'stock' => ['purchase_price' => 15000, 'selling_price' => 25000, 'stock' => 40, 'minimum_stock' => 10],
                    ],
                    [
                        'code' => 'BENANG-POL-PUT-002',
                        'brand' => 'Singer',
                        'color' => 'Putih',
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Benang poliester putih untuk gorden terang.',
                        'unit' => 'roll',
                        'stock' => ['purchase_price' => 15000, 'selling_price' => 25000, 'stock' => 45, 'minimum_stock' => 10],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'benang', 'name' => 'Benang Overslock', 'slug' => 'benang-overslock'],
                'variants' => [
                    [
                        'code' => 'BENANG-OVL-CRM-001',
                        'brand' => 'OverPro',
                        'color' => 'Cream',
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Benang overslock cream untuk finishing tepi.',
                        'unit' => 'roll',
                        'stock' => ['purchase_price' => 18000, 'selling_price' => 30000, 'stock' => 25, 'minimum_stock' => 8],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'benang', 'name' => 'Benang Nilon', 'slug' => 'benang-nilon'],
                'variants' => [
                    [
                        'code' => 'BENANG-NIL-TRA-001',
                        'brand' => 'NylonFix',
                        'color' => 'Transparan',
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Benang nilon transparan untuk jahitan samar.',
                        'unit' => 'roll',
                        'stock' => ['purchase_price' => 12000, 'selling_price' => 20000, 'stock' => 35, 'minimum_stock' => 10],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'benang', 'name' => 'Benang Emas Dekoratif', 'slug' => 'benang-emas-dekoratif'],
                'variants' => [
                    [
                        'code' => 'BENANG-EMS-001',
                        'brand' => 'DecorThread',
                        'color' => 'Emas',
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Benang emas untuk sulaman/dekorasi gorden premium.',
                        'unit' => 'roll',
                        'stock' => ['purchase_price' => 22000, 'selling_price' => 38000, 'stock' => 20, 'minimum_stock' => 5],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'benang', 'name' => 'Benang Katun', 'slug' => 'benang-katun'],
                'variants' => [
                    [
                        'code' => 'BENANG-KTN-ABU-001',
                        'brand' => 'CottonSew',
                        'color' => 'Abu-abu',
                        'pattern' => null,
                        'width_cm' => null,
                        'description' => 'Benang katun abu-abu untuk jahitan lembut pada lining.',
                        'unit' => 'roll',
                        'stock' => ['purchase_price' => 14000, 'selling_price' => 23000, 'stock' => 28, 'minimum_stock' => 8],
                    ],
                ],
            ],

            // Aksesoris
            [
                'sub' => ['category' => 'aksesoris', 'name' => 'Tali Pengikat', 'slug' => 'tali-pengikat'],
                'variants' => [
                    [
                        'code' => 'AKS-PGK-CRM-001',
                        'brand' => null,
                        'color' => 'Cream',
                        'pattern' => 'Polos',
                        'width_cm' => null,
                        'description' => 'Tali pengikat gorden cream polos.',
                        'unit' => 'pcs',
                        'stock' => ['purchase_price' => 12000, 'selling_price' => 20000, 'stock' => 60, 'minimum_stock' => 15],
                    ],
                    [
                        'code' => 'AKS-PGK-EMB-002',
                        'brand' => null,
                        'color' => 'Emas',
                        'pattern' => 'Kepang',
                        'width_cm' => null,
                        'description' => 'Tali pengikat kepang emas untuk gorden mewah.',
                        'unit' => 'pcs',
                        'stock' => ['purchase_price' => 18000, 'selling_price' => 32000, 'stock' => 35, 'minimum_stock' => 10],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'aksesoris', 'name' => 'Pita Pinggiran', 'slug' => 'pita-pinggiran'],
                'variants' => [
                    [
                        'code' => 'AKS-PIT-GLD-001',
                        'brand' => 'TrimArt',
                        'color' => 'Gold',
                        'pattern' => 'Renda',
                        'width_cm' => null,
                        'description' => 'Pita pinggiran renda gold.',
                        'unit' => 'pcs',
                        'stock' => ['purchase_price' => 15000, 'selling_price' => 28000, 'stock' => 40, 'minimum_stock' => 10],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'aksesoris', 'name' => 'Magnet Gorden', 'slug' => 'magnet-gorden'],
                'variants' => [
                    [
                        'code' => 'AKS-MGN-SLV-001',
                        'brand' => 'ClipSoft',
                        'color' => 'Silver',
                        'pattern' => 'Polos',
                        'width_cm' => null,
                        'description' => 'Magnet penahan gorden silver.',
                        'unit' => 'pcs',
                        'stock' => ['purchase_price' => 25000, 'selling_price' => 45000, 'stock' => 30, 'minimum_stock' => 8],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'aksesoris', 'name' => 'Rumbai Dekoratif', 'slug' => 'rumbai-dekoratif'],
                'variants' => [
                    [
                        'code' => 'AKS-RMB-CRM-001',
                        'brand' => 'TrimArt',
                        'color' => 'Cream',
                        'pattern' => 'Rumbai',
                        'width_cm' => null,
                        'description' => 'Rumbai dekoratif cream untuk ujung tali.',
                        'unit' => 'pcs',
                        'stock' => ['purchase_price' => 10000, 'selling_price' => 18000, 'stock' => 50, 'minimum_stock' => 12],
                    ],
                ],
            ],
            [
                'sub' => ['category' => 'aksesoris', 'name' => 'Velcro Jahit', 'slug' => 'velcro-jahit'],
                'variants' => [
                    [
                        'code' => 'AKS-VLC-PUT-001',
                        'brand' => 'FixTape',
                        'color' => 'Putih',
                        'pattern' => 'Polos',
                        'width_cm' => null,
                        'description' => 'Velcro jahit putih untuk roman shade/panel.',
                        'unit' => 'pcs',
                        'stock' => ['purchase_price' => 8000, 'selling_price' => 15000, 'stock' => 70, 'minimum_stock' => 20],
                    ],
                ],
            ],
        ];

        foreach ($catalog as $group) {
            $category = $categories[$group['sub']['category']];
            $sub = MaterialSubCategory::query()->create([
                'material_category_id' => $category->id,
                'name' => $group['sub']['name'],
                'slug' => $group['sub']['slug'],
                'description' => null,
                'is_active' => true,
            ]);

            foreach ($group['variants'] as $variant) {
                $stockData = $variant['stock'];
                $unitCode = $variant['unit'] ?? 'm';
                unset($variant['stock'], $variant['unit']);

                $material = Material::query()->create([
                    'material_category_id' => $category->id,
                    'material_sub_category_id' => $sub->id,
                    'unit_id' => $units[$unitCode]->id,
                    'code' => $variant['code'],
                    'name' => $group['sub']['name'],
                    'brand' => $variant['brand'],
                    'color' => $variant['color'],
                    'pattern' => $variant['pattern'],
                    'width_cm' => $variant['width_cm'],
                    'length_cm' => null,
                    'description' => $variant['description'],
                    'is_active' => true,
                ]);

                MaterialStock::query()->create([
                    'material_id' => $material->id,
                    ...$stockData,
                ]);
            }
        }
    }

    protected function seedFinishedGoods(): void
    {
        $stockBy = function (string $name, ?string $color = null): MaterialStock {
            return MaterialStock::query()
                ->whereHas('material', function ($query) use ($name, $color): void {
                    $query->where('name', $name);

                    if ($color !== null) {
                        $query->where('color', $color);
                    }
                })
                ->firstOrFail();
        };

        $blackoutAbu = $stockBy('Blackout Premium', 'Abu-abu');
        $blackoutCkl = $stockBy('Blackout Premium', 'Coklat');
        $dimoutCrm = $stockBy('Dimout Soft', 'Cream');
        $dimoutBir = $stockBy('Dimout Soft', 'Biru Muda');
        $voile = $stockBy('Voile Transparan', 'Putih');
        $lining = $stockBy('Lining', 'Putih');
        $smokering = $stockBy('Smokering', 'Abu-abu');
        $kainKeras = $stockBy('Kain Keras', 'Putih');

        $catalog = [
            [
                'product_name' => 'Gorden Blackout Premium Abu-abu 2,8 m',
                'stock' => 12,
                'minimum_stock' => 3,
                'items' => [
                    ['stock' => $blackoutAbu, 'qty' => 5],
                    ['stock' => $smokering, 'qty' => 1],
                    ['stock' => $kainKeras, 'qty' => 0.3],
                ],
            ],
            [
                'product_name' => 'Gorden Blackout Premium Coklat 2,8 m',
                'stock' => 10,
                'minimum_stock' => 3,
                'items' => [
                    ['stock' => $blackoutCkl, 'qty' => 5],
                    ['stock' => $smokering, 'qty' => 1],
                    ['stock' => $kainKeras, 'qty' => 0.3],
                ],
            ],
            [
                'product_name' => 'Gorden Dimout Soft Cream 2,8 m',
                'stock' => 14,
                'minimum_stock' => 3,
                'items' => [
                    ['stock' => $dimoutCrm, 'qty' => 5],
                    ['stock' => $smokering, 'qty' => 1],
                    ['stock' => $kainKeras, 'qty' => 0.3],
                ],
            ],
            [
                'product_name' => 'Gorden Dimout Soft Biru Muda 2,8 m',
                'stock' => 11,
                'minimum_stock' => 3,
                'items' => [
                    ['stock' => $dimoutBir, 'qty' => 5],
                    ['stock' => $smokering, 'qty' => 1],
                    ['stock' => $kainKeras, 'qty' => 0.3],
                ],
            ],
            [
                'product_name' => 'Gorden Voile + Lining Putih 3 m',
                'stock' => 16,
                'minimum_stock' => 4,
                'items' => [
                    ['stock' => $voile, 'qty' => 6],
                    ['stock' => $lining, 'qty' => 6],
                    ['stock' => $smokering, 'qty' => 1.2],
                    ['stock' => $kainKeras, 'qty' => 0.4],
                ],
            ],
        ];

        $userId = \App\Models\User::query()->value('id');
        $sequence = 1;

        foreach ($catalog as $row) {
            $bom = collect($row['items'])
                ->map(fn (array $item): array => [
                    'material_stock_id' => $item['stock']->id,
                    'quantity_per_unit' => $item['qty'],
                ])
                ->all();

            $unitPrice = \App\Support\ProductionPriceRecommendation::fromItems($bom);

            $finishedGood = FinishedGoodStock::query()->create([
                'product_name' => $row['product_name'],
                'stock' => $row['stock'],
                'minimum_stock' => $row['minimum_stock'],
                'unit_selling_price' => $unitPrice,
            ]);

            $production = \App\Models\Production::query()->create([
                'code' => 'PROD-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
                'product_name' => $row['product_name'],
                'quantity' => $row['stock'],
                'recommended_unit_price' => $unitPrice,
                'unit_selling_price' => $unitPrice,
                'finished_good_stock_id' => $finishedGood->id,
                'status' => \App\Models\Production::STATUS_COMPLETED,
                'work_status' => \App\Models\Production::WORK_READY,
                'submitted_by' => $userId,
                'confirmed_by' => $userId,
                'confirmed_at' => now()->subDays(10 - $sequence),
                'produced_by' => $userId,
                'produced_at' => now()->subDays(8 - $sequence),
                'processed_at' => now()->subDays(9 - $sequence),
                'notes' => 'Seed barang jadi (komposisi kain + perlengkapan).',
            ]);

            foreach ($row['items'] as $item) {
                \App\Models\ProductionItem::query()->create([
                    'production_id' => $production->id,
                    'material_stock_id' => $item['stock']->id,
                    'quantity_per_unit' => $item['qty'],
                    'quantity_used' => round($item['qty'] * $row['stock'], 2),
                ]);
            }

            $sequence++;
        }
    }

    protected function seedCustomers(): void
    {
        $customers = [
            [
                'code' => 'CUST-0001',
                'name' => 'Hotel Grand Mercure Jakarta',
                'phone' => '021-12345678',
                'email' => 'procurement@grandmercure.jkt',
                'address' => 'Jl. Sudirman Kav. 52-53',
                'city' => 'Jakarta Selatan',
                'province' => 'DKI Jakarta',
                'postal_code' => '12190',
                'notes' => 'Proyek gorden kamar dan ballroom.',
            ],
            [
                'code' => 'CUST-0002',
                'name' => 'Rumah Sakit Siloam Semanggi',
                'phone' => '021-87654321',
                'email' => 'ga@siloamsemanggi.com',
                'address' => 'Jl. Garnisun Dalam No. 2-3',
                'city' => 'Jakarta Selatan',
                'province' => 'DKI Jakarta',
                'postal_code' => '12930',
                'notes' => 'Gorden blackout ruang perawatan.',
            ],
            [
                'code' => 'CUST-0003',
                'name' => 'CV Interior Nusantara',
                'phone' => '081234567890',
                'email' => 'order@interiornusantara.co.id',
                'address' => 'Jl. Raya Serpong No. 88',
                'city' => 'Tangerang Selatan',
                'province' => 'Banten',
                'postal_code' => '15310',
                'notes' => 'Kontraktor interior, order material besar.',
            ],
            [
                'code' => 'CUST-0004',
                'name' => 'Budi Santoso',
                'phone' => '081298765432',
                'email' => 'budi.santoso@gmail.com',
                'address' => 'Perumahan Griya Asri Blok C12',
                'city' => 'Depok',
                'province' => 'Jawa Barat',
                'postal_code' => '16431',
                'notes' => 'Pelanggan retail rumah tinggal.',
            ],
            [
                'code' => 'CUST-0005',
                'name' => 'Apartemen Ciputra World',
                'phone' => '021-29881234',
                'email' => 'building@ciputraworld.com',
                'address' => 'Jl. Prof. Dr. Satrio Kav. 3-5',
                'city' => 'Jakarta Selatan',
                'province' => 'DKI Jakarta',
                'postal_code' => '12940',
                'notes' => 'Pengadaan gorden unit sample dan lobby.',
            ],
        ];

        foreach ($customers as $customer) {
            Customer::query()->create([...$customer, 'is_active' => true]);
        }
    }

    protected function seedSuppliers(): void
    {
        $suppliers = [
            [
                'code' => 'SUP-0001',
                'name' => 'PT Kain Nusantara Textile',
                'contact_person' => 'Budi Hartono',
                'phone' => '021-88990011',
                'email' => 'sales@kainnusantara.co.id',
                'address' => 'Kawasan Industri Pulogadung Blok J4',
                'city' => 'Jakarta Timur',
                'province' => 'DKI Jakarta',
                'notes' => 'Supplier utama kain blackout dan dimout.',
            ],
            [
                'code' => 'SUP-0002',
                'name' => 'CV Batang Gorden Jaya',
                'contact_person' => 'Siti Aminah',
                'phone' => '021-77665544',
                'email' => 'order@relgordenjaya.com',
                'address' => 'Jl. Raya Bekasi KM 28 No. 15',
                'city' => 'Bekasi',
                'province' => 'Jawa Barat',
                'notes' => 'Pemasok rel aluminium dan track.',
            ],
            [
                'code' => 'SUP-0003',
                'name' => 'Toko Aksesoris Gorden Makmur',
                'contact_person' => 'Andi Wijaya',
                'phone' => '08111222333',
                'email' => 'makmur.gorden@gmail.com',
                'address' => 'Pasar Aksesoris Blok B No. 22',
                'city' => 'Tangerang',
                'province' => 'Banten',
                'notes' => 'Hook, ring, tali, dan magnet gorden.',
            ],
            [
                'code' => 'SUP-0004',
                'name' => 'UD Benang Jahit Prima',
                'contact_person' => 'Rina Kusuma',
                'phone' => '022-1234567',
                'email' => 'prima.benang@yahoo.com',
                'address' => 'Jl. Otista No. 88',
                'city' => 'Bandung',
                'province' => 'Jawa Barat',
                'notes' => 'Benang jahit dan overslock.',
            ],
            [
                'code' => 'SUP-0005',
                'name' => 'PT Track & Rail Indonesia',
                'contact_person' => 'Hendra Gunawan',
                'phone' => '021-55667788',
                'email' => 'sales@trackrail.id',
                'address' => 'Jl. Industri Raya No. 45',
                'city' => 'Bekasi',
                'province' => 'Jawa Barat',
                'notes' => 'Track bendable dan bracket premium.',
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::query()->create([...$supplier, 'is_active' => true]);
        }
    }
}
