<?php

namespace App\Support\Filament;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;

class ResourceDeleteActions
{
    /** Membuat aksi hapus baris standar untuk tabel resource Filament. */
    public static function row(): DeleteAction
    {
        return DeleteAction::make();
    }

    /** Membuat grup aksi hapus massal standar untuk tabel resource Filament. */
    public static function bulkGroup(): BulkActionGroup
    {
        return BulkActionGroup::make([
            DeleteBulkAction::make(),
        ]);
    }
}
