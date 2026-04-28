<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'manage-bills', 'validate-payments', 'manage-complaints',
            'manage-roles', 'manage-vendors', 'send-notifications',
            'respond-emergency', 'view-reports', 'manage-pricing',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        Role::firstOrCreate(['name' => 'warga']);
        Role::firstOrCreate(['name' => 'satpam'])->givePermissionTo('respond-emergency');
        Role::firstOrCreate(['name' => 'vendor']);
        Role::firstOrCreate(['name' => 'bendahara'])->givePermissionTo(['validate-payments', 'view-reports', 'manage-bills']);
        Role::firstOrCreate(['name' => 'pengurus'])->givePermissionTo(Permission::all());
    }
}