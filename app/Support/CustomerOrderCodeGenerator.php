<?php

namespace App\Support;

use App\Models\CustomerOrder;
use Illuminate\Support\Facades\DB;

class CustomerOrderCodeGenerator
{
    /** Membuat kode unik pesanan pelanggan dengan format ORD-XXXX. */
    public static function generate(): string
    {
        return DB::transaction(function (): string {
            $lastNumber = CustomerOrder::query()
                ->where('code', 'like', 'ORD-%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('code');

            $next = 1;

            if (is_string($lastNumber) && preg_match('/ORD-(\d+)$/', $lastNumber, $matches)) {
                $next = (int) $matches[1] + 1;
            }

            return 'ORD-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
