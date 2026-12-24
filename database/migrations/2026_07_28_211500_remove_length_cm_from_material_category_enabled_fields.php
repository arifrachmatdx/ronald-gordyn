<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $categories = DB::table('material_categories')
            ->select('id', 'enabled_fields')
            ->whereNotNull('enabled_fields')
            ->get();

        foreach ($categories as $category) {
            $fields = json_decode($category->enabled_fields, true);

            if (! is_array($fields)) {
                continue;
            }

            $filtered = array_values(array_filter(
                $fields,
                fn ($field): bool => $field !== 'length_cm',
            ));

            if ($filtered === $fields) {
                continue;
            }

            DB::table('material_categories')
                ->where('id', $category->id)
                ->update(['enabled_fields' => json_encode($filtered)]);
        }
    }

    public function down(): void
    {
        // Tidak mengembalikan length_cm ke enabled_fields.
    }
};
