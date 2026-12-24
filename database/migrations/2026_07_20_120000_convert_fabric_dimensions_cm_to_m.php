<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dimensi kain sebelumnya diinput dalam cm; mulai sekarang dalam meter.
     * Konversi hanya untuk kategori kain, dan hanya nilai yang masih terlihat seperti cm (>= 10).
     */
    public function up(): void
    {
        $fabricCategoryIds = DB::table('material_categories')
            ->where('slug', 'kain')
            ->pluck('id');

        if ($fabricCategoryIds->isEmpty()) {
            return;
        }

        DB::table('materials')
            ->whereIn('material_category_id', $fabricCategoryIds)
            ->orderBy('id')
            ->each(function (object $material): void {
                $updates = [];

                if ($material->width_cm !== null && (float) $material->width_cm >= 10) {
                    $updates['width_cm'] = round((float) $material->width_cm / 100, 2);
                }

                if ($material->length_cm !== null && (float) $material->length_cm >= 10) {
                    $updates['length_cm'] = round((float) $material->length_cm / 100, 2);
                }

                if ($updates !== []) {
                    DB::table('materials')->where('id', $material->id)->update($updates);
                }
            });
    }

    public function down(): void
    {
        $fabricCategoryIds = DB::table('material_categories')
            ->where('slug', 'kain')
            ->pluck('id');

        if ($fabricCategoryIds->isEmpty()) {
            return;
        }

        DB::table('materials')
            ->whereIn('material_category_id', $fabricCategoryIds)
            ->orderBy('id')
            ->each(function (object $material): void {
                $updates = [];

                if ($material->width_cm !== null && (float) $material->width_cm < 10) {
                    $updates['width_cm'] = round((float) $material->width_cm * 100, 2);
                }

                if ($material->length_cm !== null && (float) $material->length_cm < 10) {
                    $updates['length_cm'] = round((float) $material->length_cm * 100, 2);
                }

                if ($updates !== []) {
                    DB::table('materials')->where('id', $material->id)->update($updates);
                }
            });
    }
};
