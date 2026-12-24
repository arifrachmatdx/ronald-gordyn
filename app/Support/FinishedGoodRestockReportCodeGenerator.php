<?php

namespace App\Support;

use App\Models\FinishedGoodRestock;
use Illuminate\Support\Facades\DB;

class FinishedGoodRestockReportCodeGenerator
{
    /** Membuat kode unik laporan restock barang jadi dengan format LBJ-XXXX. */
    public static function generate(): string
    {
        return DB::transaction(function (): string {
            $lastNumber = \App\Models\FinishedGoodRestockReport::query()
                ->where('code', 'like', 'LBJ-%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('code');

            $next = 1;

            if (is_string($lastNumber) && preg_match('/LBJ-(\d+)$/', $lastNumber, $matches)) {
                $next = (int) $matches[1] + 1;
            }

            return 'LBJ-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
