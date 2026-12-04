<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminRoleSeeder extends Seeder
{
    public function run(): void
    {
        // Create super_admin role
        $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        // Create viewer role (read-only)
        $viewer = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'web']);
        $viewPermissions = Permission::query()
            ->where('guard_name', 'web')
            ->pluck('name')
            ->filter(fn (string $name): bool => str_starts_with($name, 'View:')
                || str_starts_with($name, 'ViewAny:')
                || str_starts_with($name, 'view_'))
            ->values();
        $viewer->syncPermissions($viewPermissions);

        // Create pegawai role for SSO users
        Role::firstOrCreate(['name' => 'pegawai', 'guard_name' => 'web']);

        $user = User::where('email', 'admin@gmail.com')->first();

        if ($user) {
            $user->syncRoles([$viewer]);
        }

        foreach (['abdul.muhshi@bps.go.id', 'muammal.adib@bps.go.id'] as $superAdminEmail) {
            $pegawaiAdmin = User::where('email', $superAdminEmail)->first();

            if ($pegawaiAdmin) {
                $pegawaiAdmin->assignRole($superAdmin);
            }
        }
    }
}
