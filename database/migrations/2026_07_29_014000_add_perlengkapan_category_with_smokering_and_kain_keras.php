<?php

use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\MaterialSubCategory;
use App\Support\MaterialCategoryFields;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $perlengkapan = MaterialCategory::query()->updateOrCreate(
            ['slug' => MaterialCategoryFields::ACCESSORY_SLUG],
            [
                'name' => 'Perlengkapan',
                'description' => 'Perlengkapan jahit gorden seperti smokering dan kain keras.',
                'enabled_fields' => MaterialCategoryFields::MAP[MaterialCategoryFields::ACCESSORY_SLUG] ?? [],
                'is_active' => true,
            ],
        );

        $kain = MaterialCategory::query()
            ->where('slug', MaterialCategoryFields::FABRIC_SLUG)
            ->first();

        if ($kain) {
            $kain->update([
                'description' => 'Kain blackout, dimout, voile, dan lining untuk jahit gorden.',
            ]);
        }

        $smokering = MaterialSubCategory::query()
            ->where('slug', 'smokering')
            ->first();

        if ($smokering) {
            $smokering->update([
                'material_category_id' => $perlengkapan->id,
                'name' => 'Smokering',
                'description' => $smokering->description ?: 'Perlengkapan smokering untuk lipatan gorden modern.',
                'is_active' => true,
            ]);

            Material::query()
                ->where('material_sub_category_id', $smokering->id)
                ->update(['material_category_id' => $perlengkapan->id]);
        } else {
            MaterialSubCategory::query()->create([
                'material_category_id' => $perlengkapan->id,
                'name' => 'Smokering',
                'slug' => 'smokering',
                'description' => 'Perlengkapan smokering untuk lipatan gorden modern.',
                'is_active' => true,
            ]);
        }

        MaterialSubCategory::query()->updateOrCreate(
            ['slug' => 'kain-keras'],
            [
                'material_category_id' => $perlengkapan->id,
                'name' => 'Kain Keras',
                'description' => 'Kain keras / buckram untuk penguat kepala gorden.',
                'is_active' => true,
            ],
        );

        Material::query()
            ->whereHas('subCategory', fn ($query) => $query->where('slug', 'kain-keras'))
            ->update(['material_category_id' => $perlengkapan->id]);

        $kainKeras = MaterialSubCategory::query()->where('slug', 'kain-keras')->first();
        $meterUnitId = DB::table('units')->where('code', 'm')->value('id');

        if (
            $kainKeras
            && $meterUnitId
            && ! Material::query()->where('material_sub_category_id', $kainKeras->id)->exists()
        ) {
            $materialId = DB::table('materials')->insertGetId([
                'material_category_id' => $perlengkapan->id,
                'material_sub_category_id' => $kainKeras->id,
                'unit_id' => $meterUnitId,
                'code' => 'PERL-KERAS-PUT-001',
                'name' => 'Kain Keras',
                'brand' => 'RonaldGordyn',
                'color' => 'Putih',
                'pattern' => 'Polos',
                'width_cm' => 0.15,
                'description' => 'Kain keras / buckram untuk penguat kepala gorden.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('material_stocks')->insert([
                'material_id' => $materialId,
                'purchase_price' => 18000,
                'selling_price' => 28000,
                'stock' => 90,
                'minimum_stock' => 25,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $kain = MaterialCategory::query()
            ->where('slug', MaterialCategoryFields::FABRIC_SLUG)
            ->first();

        $perlengkapan = MaterialCategory::query()
            ->where('slug', MaterialCategoryFields::ACCESSORY_SLUG)
            ->first();

        if (! $kain || ! $perlengkapan) {
            return;
        }

        $smokering = MaterialSubCategory::query()
            ->where('slug', 'smokering')
            ->where('material_category_id', $perlengkapan->id)
            ->first();

        if ($smokering) {
            $smokering->update(['material_category_id' => $kain->id]);

            Material::query()
                ->where('material_sub_category_id', $smokering->id)
                ->update(['material_category_id' => $kain->id]);
        }

        $kainKeras = MaterialSubCategory::query()
            ->where('slug', 'kain-keras')
            ->where('material_category_id', $perlengkapan->id)
            ->first();

        if ($kainKeras && ! $kainKeras->materials()->exists()) {
            $kainKeras->delete();
        }

        $stillHasChildren = MaterialSubCategory::query()
            ->where('material_category_id', $perlengkapan->id)
            ->exists();

        if (! $stillHasChildren) {
            $perlengkapan->delete();
        }
    }
};
