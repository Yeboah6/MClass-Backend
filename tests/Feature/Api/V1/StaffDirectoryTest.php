<?php

use App\Models\Branch;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('staff directory supports search and employment filters', function () {
    $role = Role::create([
        'name' => 'Super Administrator',
        'slug' => 'super-administrator',
        'scope' => 'platform',
        'is_system' => true,
        'is_active' => true,
    ]);
    foreach (['staff.view', 'staff.create', 'staff.update', 'staff.manage'] as $slug) {
        $permission = Permission::create([
            'name' => str($slug)->headline()->toString(),
            'slug' => $slug,
            'module' => 'staff',
            'is_active' => true,
        ]);
        $role->permissions()->attach($permission);
    }
    $admin = User::factory()->create();
    $admin->roles()->attach($role->getKey(), [
        'institution_id' => null,
        'branch_id' => null,
        'assigned_by' => null,
    ]);

    $institution = Institution::create([
        'name' => 'Test Bank',
        'slug' => 'test-bank',
        'institution_type' => 'bank',
        'status' => 'active',
    ]);
    $branch = Branch::create([
        'institution_id' => $institution->id,
        'name' => 'Main',
        'code' => 'MAIN',
        'status' => 'active',
    ]);
    $target = User::factory()->create([
        'name' => 'Ada Finance',
        'email' => 'ada.finance@example.com',
    ]);
    $institution->users()->attach($target->id, ['membership_status' => 'active']);
    StaffProfile::create([
        'user_id' => $target->id,
        'institution_id' => $institution->id,
        'branch_id' => $branch->id,
        'employee_number' => 'EMP-ADA',
        'department' => 'Finance',
        'job_title' => 'Finance Analyst',
        'employment_type' => 'full_time',
        'employment_status' => 'active',
    ]);

    $this->actingAs($admin);

    $this->getJson('/api/v1/staff?search=Ada&department=Finance&employment_status=active&sort=name')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.employee_number', 'EMP-ADA')
        ->assertJsonPath('data.0.user.name', 'Ada Finance');

    $this->getJson('/api/v1/staff?institution_id='.$institution->id.'&branch_id='.$branch->id.'&job_title=Analyst')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});
