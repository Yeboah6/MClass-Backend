<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = (string) env('MCLASS_SUPER_ADMIN_PASSWORD', 'MClass@Admin123');
        $email = (string) env('MCLASS_SUPER_ADMIN_EMAIL', 'superadmin@mclass.local');

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'MCLASS Super Administrator',
                'username' => 'superadmin',
                'password' => $password,
                'status' => 'active',
                'email_verified_at' => now(),
                'must_change_password' => false,
            ],
        );

        $role = Role::where('slug', 'super-administrator')->firstOrFail();
        $role->permissions()->sync(Permission::query()->pluck('id'));
        $user->roles()->syncWithoutDetaching([
            $role->getKey() => [
                'institution_id' => null,
                'branch_id' => null,
                'assigned_by' => null,
            ],
        ]);
    }
}
