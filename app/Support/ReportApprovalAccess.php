<?php

namespace App\Support;

use App\Models\FinishedGoodRestockReport;
use App\Models\ProductionReport;
use App\Models\User;

class ReportApprovalAccess
{
    /** Memeriksa apakah pengguna boleh menyetujui pengajuan awal (Owner). */
    public static function canApproveRequest(?User $user): bool
    {
        return $user?->hasRole('Owner') ?? false;
    }

    /** Memeriksa apakah pengguna boleh menerima hasil produksi (Pegawai). */
    public static function canReceiveCompletion(?User $user): bool
    {
        return $user?->hasRole('Pegawai') ?? false;
    }

    /**
     * Memeriksa apakah pengguna boleh memproses laporan (setujui / terima / tolak)
     * sesuai jenis laporan.
     */
    public static function canProcess(?User $user, ProductionReport|FinishedGoodRestockReport $report): bool
    {
        if (! $report->isPending()) {
            return false;
        }

        if ($report->isCompletion()) {
            return self::canReceiveCompletion($user);
        }

        return self::canApproveRequest($user);
    }

    /**
     * @deprecated Gunakan canApproveRequest / canReceiveCompletion / canProcess.
     */
    public static function canApprove(?User $user): bool
    {
        return self::canApproveRequest($user);
    }
}
