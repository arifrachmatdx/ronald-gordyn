<?php

namespace App\Support;

use App\Models\ProcurementReport;
use Illuminate\Support\Facades\DB;

class ProcurementReportCodeGenerator
{
    /** Membuat kode unik laporan pengadaan dengan format LAP-XXXX. */
    public static function generate(): string
    {
        return DB::transaction(function (): string {
            $lastNumber = ProcurementReport::query()
                ->where('code', 'like', 'LAP-%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('code');

            $next = 1;

            if (is_string($lastNumber) && preg_match('/LAP-(\d+)$/', $lastNumber, $matches)) {
                $next = (int) $matches[1] + 1;
            }

            return 'LAP-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
