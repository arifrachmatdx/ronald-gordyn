<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->generateShieldPermissions();
        $this->retireSuperAdminRole();
        $this->seedOwnerRole();
        $this->seedBagianProduksiRole();
        $this->seedPegawaiRole();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Pastikan permission semua resource Filament ada di DB (termasuk Sub-kategori Bahan).
     * Aman dijalankan ulang di device lain tanpa salin database.
     */
    protected function generateShieldPermissions(): void
    {
        Artisan::call('shield:generate', [
            '--all' => true,
            '--option' => 'permissions',
            '--panel' => 'admin',
            '--no-interaction' => true,
        ]);

        // Fallback eksplisit jika generate terlewat untuk entity penting.
        foreach ([
            'ViewAny:MaterialSubCategory',
            'View:MaterialSubCategory',
            'Create:MaterialSubCategory',
            'Update:MaterialSubCategory',
            'Delete:MaterialSubCategory',
            'DeleteAny:MaterialSubCategory',
            'ViewAny:ActivityLog',
            'View:ActivityLog',
            'ViewAny:OrderPayment',
            'View:OrderPayment',
            'ViewAny:FinishedGoodStock',
            'View:FinishedGoodStock',
            'Create:FinishedGoodStock',
            'Update:FinishedGoodStock',
            'Delete:FinishedGoodStock',
            'DeleteAny:FinishedGoodStock',
            'ViewAny:User',
            'View:User',
            'Create:User',
            'Update:User',
            'Delete:User',
            'DeleteAny:User',
            'ViewAny:Role',
            'View:Role',
            'Create:Role',
            'Update:Role',
            'Delete:Role',
        ] as $permission) {
            Permission::query()->firstOrCreate(
                ['name' => $permission, 'guard_name' => 'web'],
            );
        }
    }

    /**
     * Pindahkan pengguna super_admin ke Owner, lalu hapus role super_admin.
     */
    protected function retireSuperAdminRole(): void
    {
        $role = Role::query()
            ->where('name', 'super_admin')
            ->where('guard_name', 'web')
            ->first();

        if (! $role) {
            return;
        }

        $owner = Role::query()->firstOrCreate(
            ['name' => 'Owner', 'guard_name' => 'web'],
        );

        foreach ($role->users as $user) {
            $user->removeRole($role);
            if (! $user->hasRole($owner)) {
                $user->assignRole($owner);
            }
        }

        $role->delete();
    }

    /**
     * Owner → akses penuh (kelola pengguna, role, dan seluruh resource).
     */
    protected function seedOwnerRole(): void
    {
        $role = Role::query()->firstOrCreate(
            ['name' => 'Owner', 'guard_name' => 'web'],
        );

        $role->syncPermissions(Permission::query()->pluck('name'));
    }

    /**
     * Bagian Produksi → Antrian produksi, pesanan custom, antrian restock, lihat stok.
     */
    protected function seedBagianProduksiRole(): void
    {
        Role::query()
            ->where('name', 'Bagian Gudang')
            ->where('guard_name', 'web')
            ->update(['name' => 'Bagian Produksi']);

        $role = Role::query()->firstOrCreate(
            ['name' => 'Bagian Produksi', 'guard_name' => 'web'],
        );

        $this->syncExistingPermissions($role, [
            'ViewAny:CustomOrderReport',
            'View:CustomOrderReport',
            'Update:CustomOrderReport',
            'ViewAny:Production',
            'View:Production',
            'Update:Production',
            'ViewAny:FinishedGoodRestock',
            'View:FinishedGoodRestock',
            'Update:FinishedGoodRestock',
            'ViewAny:FinishedGoodStock',
            'View:FinishedGoodStock',
            'ViewAny:MaterialStock',
            'View:MaterialStock',
        ]);
    }

    /**
     * Pegawai → Pemesanan, terima hasil produksi/restock, ajukan restock/bahan, lihat stok.
     */
    protected function seedPegawaiRole(): void
    {
        $role = Role::query()->firstOrCreate(
            ['name' => 'Pegawai', 'guard_name' => 'web'],
        );

        $this->syncExistingPermissions($role, [
            'ViewAny:CustomerOrder',
            'View:CustomerOrder',
            'Create:CustomerOrder',
            'Update:CustomerOrder',
            'Create:Customer',
            'Create:CustomOrderReport',
            'ViewAny:CustomOrderReport',
            'View:CustomOrderReport',
            'Update:CustomOrderReport',

            'ViewAny:ProductionReport',
            'View:ProductionReport',
            'Update:ProductionReport',
            'ViewAny:FinishedGoodRestockReport',
            'View:FinishedGoodRestockReport',
            'Update:FinishedGoodRestockReport',

            'ViewAny:StockProcurement',
            'View:StockProcurement',
            'Update:StockProcurement',
            'Create:ProcurementReport',
            'ViewAny:FinishedGoodRestock',
            'View:FinishedGoodRestock',
            'Create:FinishedGoodRestockReport',
            'ViewAny:FinishedGoodStock',
            'View:FinishedGoodStock',
            'ViewAny:MaterialStock',
            'View:MaterialStock',
        ]);
    }

    /**
     * @param  list<string>  $permissionNames
     */
    protected function syncExistingPermissions(Role $role, array $permissionNames): void
    {
        $role->syncPermissions(
            Permission::query()
                ->whereIn('name', array_unique($permissionNames))
                ->pluck('name'),
        );
    }
}
