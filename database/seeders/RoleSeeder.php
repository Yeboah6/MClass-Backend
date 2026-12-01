<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Super Administrator', 'slug' => 'super-administrator', 'scope' => 'platform', 'is_system' => true, 'is_active' => true],
            ['name' => 'Platform Administrator', 'slug' => 'platform-administrator', 'scope' => 'platform', 'is_system' => true, 'is_active' => true],
            ['name' => 'Institution Representative', 'slug' => 'institution-representative', 'scope' => 'institution', 'is_system' => true, 'is_active' => true],
            ['name' => 'Institution Administrator', 'slug' => 'institution-administrator', 'scope' => 'institution', 'is_system' => true, 'is_active' => true],
            ['name' => 'Branch Manager', 'slug' => 'branch-manager', 'scope' => 'branch', 'is_system' => true, 'is_active' => true],
            ['name' => 'Branch Administrator', 'slug' => 'branch-administrator', 'scope' => 'branch', 'is_system' => true, 'is_active' => true],
            ['name' => 'Training Manager', 'slug' => 'training-manager', 'scope' => 'branch', 'is_system' => true, 'is_active' => true],
            ['name' => 'Instructor', 'slug' => 'instructor', 'scope' => 'branch', 'is_system' => true, 'is_active' => true],
            ['name' => 'Staff / Learner', 'slug' => 'staff-learner', 'scope' => 'branch', 'is_system' => true, 'is_active' => true],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
