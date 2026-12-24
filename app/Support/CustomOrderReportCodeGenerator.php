<?php

namespace App\Support;

use App\Models\CustomOrderReport;

class CustomOrderReportCodeGenerator
{
    /** Membuat kode unik laporan pesanan kustom dengan format COR-YYMMDD-XXX. */
    public static function generate(): string
    {
        $prefix = 'COR-' . now()->format('ymd') . '-';
        $lastNumber = CustomOrderReport::query()
            ->where('code', 'like', $prefix . '%')
            ->orderByDesc('code')
            ->value('code');

        $sequence = 1;

        if (is_string($lastNumber) && preg_match('/-(\d+)$/', $lastNumber, $matches)) {
            $sequence = (int) $matches[1] + 1;
        }

        return $prefix . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }
}
