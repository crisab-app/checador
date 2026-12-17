<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndSuperadminSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $superadminRole = Role::firstOrCreate(['name' => 'Superadmin']);
        Role::firstOrCreate(['name' => 'Admin Empresa']);
        Role::firstOrCreate(['name' => 'Empleado']);

        $superadmin = User::firstOrCreate(
            ['email' => 'administracion@crisab.com'],
            [
                'name' => 'Superadmin CRISAB',
                'password' => Hash::make('SaasAdmin2026'),
                'company_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $superadmin->assignRole($superadminRole);
    }
}