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
        Schema::table('material_categories', function (Blueprint $table) {
            $table->json('enabled_fields')->nullable()->after('description');
        });

        $categories = DB::table('material_categories')->select('id', 'slug')->get();

        foreach ($categories as $category) {
            $fields = MaterialCategoryFields::MAP[$category->slug] ?? [];

            DB::table('material_categories')
                ->where('id', $category->id)
                ->update([
                    'enabled_fields' => json_encode(array_values($fields)),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('material_categories', function (Blueprint $table) {
            $table->dropColumn('enabled_fields');
        });
    }
};
