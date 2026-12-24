<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_sub_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_category_id')->constrained('material_categories')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['material_category_id', 'slug']);
        });

        Schema::table('materials', function (Blueprint $table) {
            $table->foreignId('material_sub_category_id')
                ->nullable()
                ->after('material_category_id')
                ->constrained('material_sub_categories')
                ->nullOnDelete();
        });

        $materials = DB::table('materials')
            ->select('id', 'material_category_id', 'name')
            ->orderBy('id')
            ->get();

        $subCategoryCache = [];

        foreach ($materials as $material) {
            $categoryId = (int) $material->material_category_id;
            $name = trim((string) $material->name);

            if ($name === '') {
                $name = 'Umum';
            }

            $cacheKey = $categoryId . '|' . mb_strtolower($name);

            if (! isset($subCategoryCache[$cacheKey])) {
                $baseSlug = Str::slug($name) ?: 'umum';
                $slug = $baseSlug;
                $suffix = 1;

                while (
                    DB::table('material_sub_categories')
                        ->where('material_category_id', $categoryId)
                        ->where('slug', $slug)
                        ->exists()
                ) {
                    $slug = $baseSlug . '-' . $suffix;
                    $suffix++;
                }

                $subCategoryId = DB::table('material_sub_categories')->insertGetId([
                    'material_category_id' => $categoryId,
                    'name' => $name,
                    'slug' => $slug,
                    'description' => null,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $subCategoryCache[$cacheKey] = $subCategoryId;
            }

            DB::table('materials')
                ->where('id', $material->id)
                ->update(['material_sub_category_id' => $subCategoryCache[$cacheKey]]);
        }
    }

    public function down(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('material_sub_category_id');
        });

        Schema::dropIfExists('material_sub_categories');
    }
};
