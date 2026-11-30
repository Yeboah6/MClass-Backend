<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Super Administrator', 'slug' => 'super-administrator', 'scope' => 'platform'],
            ['name' => 'Institution Representative', 'slug' => 'institution-representative', 'scope' => 'institution'],
            ['name' => 'Branch Manager', 'slug' => 'branch-manager', 'scope' => 'branch'],
            ['name' => 'Staff / Learner', 'slug' => 'staff-learner', 'scope' => 'branch'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
