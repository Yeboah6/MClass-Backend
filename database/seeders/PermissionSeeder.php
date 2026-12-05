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
            ['name' => 'Suspend institutions', 'slug' => 'institutions.suspend', 'module' => 'institutions'],
            ['name' => 'Manage institutions', 'slug' => 'institutions.manage', 'module' => 'institutions'],
            ['name' => 'View branches', 'slug' => 'branches.view', 'module' => 'branches'],
            ['name' => 'Create branches', 'slug' => 'branches.create', 'module' => 'branches'],
            ['name' => 'Update branches', 'slug' => 'branches.update', 'module' => 'branches'],
            ['name' => 'Manage branches', 'slug' => 'branches.manage', 'module' => 'branches'],
            ['name' => 'View staff', 'slug' => 'staff.view', 'module' => 'staff'],
            ['name' => 'Create staff', 'slug' => 'staff.create', 'module' => 'staff'],
            ['name' => 'Update staff', 'slug' => 'staff.update', 'module' => 'staff'],
            ['name' => 'Manage staff', 'slug' => 'staff.manage', 'module' => 'staff'],
            ['name' => 'Transfer staff', 'slug' => 'staff.transfer', 'module' => 'staff'],
            ['name' => 'Manage institution members', 'slug' => 'institution_members.manage', 'module' => 'institutions'],
            ['name' => 'Manage branch members', 'slug' => 'branch_members.manage', 'module' => 'branches'],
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
