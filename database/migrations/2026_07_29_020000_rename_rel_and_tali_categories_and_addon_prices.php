<?php

use App\Support\MaterialCategoryFields;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rel Gorden → Batang
        DB::table('material_categories')
            ->where('slug', 'rel-gorden')
            ->update([
                'slug' => MaterialCategoryFields::ROD_SLUG,
                'name' => 'Batang',
                'description' => 'Batang / track gorden aluminium, kayu, dan bracket pemasangan.',
                'enabled_fields' => json_encode(MaterialCategoryFields::MAP[MaterialCategoryFields::ROD_SLUG] ?? ['brand']),
                'updated_at' => now(),
            ]);

        $batangId = DB::table('material_categories')
            ->where('slug', MaterialCategoryFields::ROD_SLUG)
            ->value('id');

        if ($batangId) {
            $renameSubs = [
                'rel-alu-2-jalur' => ['name' => 'Batang Aluminium 2 Jalur', 'slug' => 'batang-alu-2-jalur'],
                'rel-alu-1-jalur' => ['name' => 'Batang Aluminium 1 Jalur', 'slug' => 'batang-alu-1-jalur'],
                'track-bendable' => ['name' => 'Track Bendable', 'slug' => 'track-bendable'],
                'rel-kayu-klasik' => ['name' => 'Batang Kayu Klasik', 'slug' => 'batang-kayu-klasik'],
                'bracket-rel' => ['name' => 'Bracket Batang', 'slug' => 'bracket-batang'],
            ];

            foreach ($renameSubs as $oldSlug => $data) {
                DB::table('material_sub_categories')
                    ->where('material_category_id', $batangId)
                    ->where('slug', $oldSlug)
                    ->update([
                        'name' => $data['name'],
                        'slug' => $data['slug'],
                        'updated_at' => now(),
                    ]);
            }
        }

        // Tali & Aksesoris → Aksesoris
        DB::table('material_categories')
            ->where('slug', 'tali-aksesoris')
            ->update([
                'slug' => MaterialCategoryFields::ACCESSORIES_SLUG,
                'name' => 'Aksesoris',
                'description' => 'Aksesoris gorden: tali pengikat, pita, magnet, rumbai, dan velcro.',
                'enabled_fields' => json_encode(MaterialCategoryFields::MAP[MaterialCategoryFields::ACCESSORIES_SLUG] ?? ['color', 'pattern']),
                'updated_at' => now(),
            ]);

        Schema::table('customer_order_material_items', function (Blueprint $table) {
            $table->decimal('unit_selling_price', 15, 2)->nullable()->after('quantity_total');
        });
    }

    public function down(): void
    {
        Schema::table('customer_order_material_items', function (Blueprint $table) {
            $table->dropColumn('unit_selling_price');
        });

        $batangId = DB::table('material_categories')
            ->where('slug', MaterialCategoryFields::ROD_SLUG)
            ->value('id');

        if ($batangId) {
            $renameSubs = [
                'batang-alu-2-jalur' => ['name' => 'Rel Aluminium 2 Jalur', 'slug' => 'rel-alu-2-jalur'],
                'batang-alu-1-jalur' => ['name' => 'Rel Aluminium 1 Jalur', 'slug' => 'rel-alu-1-jalur'],
                'batang-kayu-klasik' => ['name' => 'Rel Kayu Klasik', 'slug' => 'rel-kayu-klasik'],
                'bracket-batang' => ['name' => 'Bracket Rel', 'slug' => 'bracket-rel'],
            ];

            foreach ($renameSubs as $oldSlug => $data) {
                DB::table('material_sub_categories')
                    ->where('material_category_id', $batangId)
                    ->where('slug', $oldSlug)
                    ->update([
                        'name' => $data['name'],
                        'slug' => $data['slug'],
                        'updated_at' => now(),
                    ]);
            }
        }

        DB::table('material_categories')
            ->where('slug', MaterialCategoryFields::ROD_SLUG)
            ->update([
                'slug' => 'rel-gorden',
                'name' => 'Rel Gorden',
                'description' => 'Rel aluminium 1/2 jalur dan track untuk sistem gorden lipat/wave.',
                'updated_at' => now(),
            ]);

        DB::table('material_categories')
            ->where('slug', MaterialCategoryFields::ACCESSORIES_SLUG)
            ->update([
                'slug' => 'tali-aksesoris',
                'name' => 'Tali & Aksesoris',
                'description' => 'Tali pengikat, pita, dan aksesoris dekoratif gorden.',
                'updated_at' => now(),
            ]);
    }
};
