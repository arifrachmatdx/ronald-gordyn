<?php

namespace App\Support;

use App\Models\ProductionReport;
use Illuminate\Support\Facades\DB;

class ProductionReportCodeGenerator
{
    /** Membuat kode unik laporan produksi dengan format LPROD-XXXX. */
    public static function generate(): string
    {
        return DB::transaction(function (): string {
            $lastNumber = ProductionReport::query()
                ->where('code', 'like', 'LPROD-%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('code');

            $next = 1;

            if (is_string($lastNumber) && preg_match('/LPROD-(\d+)$/', $lastNumber, $matches)) {
                $next = (int) $matches[1] + 1;
            }

            return 'LPROD-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
