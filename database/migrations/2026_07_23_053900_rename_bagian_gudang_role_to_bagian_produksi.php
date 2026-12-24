<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        // Role lama (nama sebelum rename)
        DB::table('roles')
            ->where('name', 'Bagian Gudang')
            ->where('guard_name', 'web')
            ->update(['name' => 'Bagian Produksi']);

        DB::table('users')
            ->whereIn('email', ['gudang@gmail.com', 'produksi@gmail.com'])
            ->update([
                'name' => 'Bagian Produksi',
                'email' => 'produksi@ronaldgordyn.test',
            ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('roles')
            ->where('name', 'Bagian Produksi')
            ->where('guard_name', 'web')
            ->update(['name' => 'Bagian Gudang']);

        DB::table('users')
            ->where('email', 'produksi@ronaldgordyn.test')
            ->update([
                'name' => 'Bagian Gudang',
                'email' => 'gudang@gmail.com',
            ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
