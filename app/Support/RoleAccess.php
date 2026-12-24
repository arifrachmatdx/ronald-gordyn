<?php

namespace App\Support;

class RoleAccess
{
    /** Role sistem yang tidak boleh dihapus dari panel. */
    public const PROTECTED_ROLE_NAMES = [
        'Owner',
        'Pegawai',
        'Bagian Produksi',
    ];
}
