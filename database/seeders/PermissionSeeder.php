<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            ['name' => 'View users', 'slug' => 'users.view', 'module' => 'users'],
            ['name' => 'Create users', 'slug' => 'users.create', 'module' => 'users'],
            ['name' => 'Update users', 'slug' => 'users.update', 'module' => 'users'],
            ['name' => 'Suspend users', 'slug' => 'users.suspend', 'module' => 'users'],
            ['name' => 'View roles', 'slug' => 'roles.view', 'module' => 'roles'],
            ['name' => 'Create roles', 'slug' => 'roles.create', 'module' => 'roles'],
            ['name' => 'Update roles', 'slug' => 'roles.update', 'module' => 'roles'],
            ['name' => 'Assign roles', 'slug' => 'roles.assign', 'module' => 'roles'],
            ['name' => 'Manage permissions', 'slug' => 'permissions.manage', 'module' => 'permissions'],
            ['name' => 'View institutions', 'slug' => 'institutions.view', 'module' => 'institutions'],
            ['name' => 'Create institutions', 'slug' => 'institutions.create', 'module' => 'institutions'],
            ['name' => 'Update institutions', 'slug' => 'institutions.update', 'module' => 'institutions'],
            ['name' => 'View branches', 'slug' => 'branches.view', 'module' => 'branches'],
            ['name' => 'Manage branches', 'slug' => 'branches.manage', 'module' => 'branches'],
            ['name' => 'Create courses', 'slug' => 'courses.create', 'module' => 'courses'],
            ['name' => 'Assign courses', 'slug' => 'courses.assign', 'module' => 'courses'],
            ['name' => 'View reports', 'slug' => 'reports.view', 'module' => 'reports'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['slug' => $permission['slug']],
                [...$permission, 'is_active' => true],
            );
        }
    }
}
