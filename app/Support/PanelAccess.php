<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class PanelAccess
{
    /** Mengambil pengguna yang sedang login, atau null jika bukan instance User. */
    public static function user(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    public static function isSuperAdmin(): bool
    {
        return static::user()?->hasRole('super_admin') ?? false;
    }

    /** Owner → Persetujuan, Omzet, Stok, Restock, Data Master. */
    public static function isOwner(): bool
    {
        return static::user()?->hasRole('Owner') ?? false;
    }

    /** Pegawai → Pemesanan + Stok + Restock. */
    public static function isPegawai(): bool
    {
        return static::user()?->hasRole('Pegawai') ?? false;
    }

    /** Bagian Produksi → Produksi + Stok + Restock. */
    public static function isBagianProduksi(): bool
    {
        return static::user()?->hasRole('Bagian Produksi') ?? false;
    }


    /**
     * Legacy alias: Owner adalah peran admin tertinggi.
     * super_admin dinonaktifkan; pengecekan tetap aman jika data lama masih ada.
     */
    public static function isOwnerOrSuperAdmin(): bool
    {
        return static::isOwner() || static::isSuperAdmin();
    }
}
