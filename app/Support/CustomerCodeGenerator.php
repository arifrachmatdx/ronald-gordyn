<?php

namespace App\Support;

use App\Models\Customer;
use Illuminate\Support\Facades\DB;

class CustomerCodeGenerator
{
    /** Membuat kode unik pelanggan dengan format CUST-XXXX. */
    public static function generate(): string
    {
        return DB::transaction(function (): string {
            $lastNumber = Customer::query()
                ->where('code', 'like', 'CUST-%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('code');

            $next = 1;

            if (is_string($lastNumber) && preg_match('/CUST-(\d+)$/', $lastNumber, $matches)) {
                $next = (int) $matches[1] + 1;
            }

            return 'CUST-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
