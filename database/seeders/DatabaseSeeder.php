<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->renameLegacyDemoEmails();

        $this->call(RoleSeeder::class);

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@ronaldgordyn.test'],
            [
                'name' => 'Owner',
                'password' => Hash::make('password'),
            ],
        );

        $admin->syncRoles(['Owner']);

        $this->seedDemoUsers();
        $this->call(MasterDataSeeder::class);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    protected function seedDemoUsers(): void
    {
        $users = [
            ['name' => 'Owner', 'email' => 'owner@ronaldgordyn.test', 'role' => 'Owner'],
            ['name' => 'Pegawai', 'email' => 'pegawai@ronaldgordyn.test', 'role' => 'Pegawai'],
            ['name' => 'Bagian Produksi', 'email' => 'produksi@ronaldgordyn.test', 'role' => 'Bagian Produksi'],
        ];

        foreach ($users as $data) {
            $user = User::query()->firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                ],
            );

            $user->syncRoles([$data['role']]);
        }
    }

    /** Pindahkan email demo lama ke domain @ronaldgordyn.test. */
    protected function renameLegacyDemoEmails(): void
    {
        $map = [
            'admin@example.com' => 'admin@ronaldgordyn.test',
            'owner@gmail.com' => 'owner@ronaldgordyn.test',
            'pegawai@gmail.com' => 'pegawai@ronaldgordyn.test',
            'produksi@gmail.com' => 'produksi@ronaldgordyn.test',
            'gudang@gmail.com' => 'produksi@ronaldgordyn.test',
        ];

        foreach ($map as $from => $to) {
            if (User::query()->where('email', $to)->exists()) {
                continue;
            }

            User::query()->where('email', $from)->update(['email' => $to]);
        }
    }
}
