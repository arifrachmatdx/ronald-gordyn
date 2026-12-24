<?php

namespace App\Support;

use App\Models\Production;
use Illuminate\Support\Facades\DB;

class ProductionCodeGenerator
{
    /** Membuat kode unik produksi dengan format PROD-XXXX. */
    public static function generate(): string
    {
        return DB::transaction(function (): string {
            $lastNumber = Production::query()
                ->where('code', 'like', 'PROD-%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('code');

            $next = 1;

            if (is_string($lastNumber) && preg_match('/PROD-(\d+)$/', $lastNumber, $matches)) {
                $next = (int) $matches[1] + 1;
            }

            return 'PROD-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
