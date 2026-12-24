<?php

namespace App\Support;

use App\Models\CustomerOrder;
use App\Models\User;

class CustomerOrderAccess
{
    /** Memeriksa apakah pengguna boleh membuat atau mengubah pesanan pelanggan. */
    public static function canManage(User $user): bool
    {
        return $user->can('Create:CustomerOrder') || $user->can('Update:CustomerOrder');
    }

    /**
     * Memeriksa apakah pengguna boleh menerima pesanan kustom.
     * Diizinkan untuk Bagian Produksi (Kelola Produksi) dengan izin Update:CustomOrderReport,
     * atau Owner.
     */
    public static function canReceiveCustomOrder(User $user, CustomerOrder $order): bool
    {
        if (! $order->isCustom()) {
            return false;
        }

        if ($user->hasRole('Owner')) {
            return true;
        }

        return $user->hasRole('Bagian Produksi') && $user->can('Update:CustomOrderReport');
    }
}
