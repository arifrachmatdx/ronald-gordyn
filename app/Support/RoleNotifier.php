<?php

namespace App\Support;

use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;

class RoleNotifier
{
    /** Kirim notifikasi database ke semua pengguna dengan peran tertentu. */
    public static function toRole(string $role, string $title, ?string $body = null): void
    {
        /** @var Collection<int, User> $users */
        $users = User::role($role)->get();

        if ($users->isEmpty()) {
            return;
        }

        Notification::make()
            ->title($title)
            ->body($body)
            ->sendToDatabase($users);
    }

    /** Notifikasi ke semua Pegawai. */
    public static function toPegawai(string $title, ?string $body = null): void
    {
        self::toRole('Pegawai', $title, $body);
    }

    /** Notifikasi ke semua Bagian Produksi. */
    public static function toBagianProduksi(string $title, ?string $body = null): void
    {
        self::toRole('Bagian Produksi', $title, $body);
    }
}
