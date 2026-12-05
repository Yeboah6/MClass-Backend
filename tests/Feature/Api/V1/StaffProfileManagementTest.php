<?php

use App\Models\Branch;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createStaffPlatformAdmin(): User
{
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
    $user = User::factory()->create();
    $user->roles()->attach($role->getKey(), [
        'institution_id' => null,
        'branch_id' => null,
        'assigned_by' => null,
    ]);
    return $user;
}

test('a platform administrator can create and retrieve a staff profile', function () {
    $admin = createStaffPlatformAdmin();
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
    $target = User::factory()->create();
    $institution->users()->attach($target->id, ['membership_status' => 'active']);
    $branch->users()->attach($target->id, ['assignment_status' => 'active']);
    $this->actingAs($admin);

    $this->postJson('/api/v1/staff', [
        'user_id' => $target->id,
        'institution_id' => $institution->id,
        'branch_id' => $branch->id,
        'employee_number' => 'EMP-100',
        'department' => 'Operations',
        'job_title' => 'Operations Officer',
        'employment_type' => 'full_time',
        'employment_status' => 'active',
    ])
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.employee_number', 'EMP-100')
        ->assertJsonPath('data.user.email', $target->email);

    $staff = StaffProfile::where('employee_number', 'EMP-100')->firstOrFail();

    $this->getJson('/api/v1/staff/'.$staff->id)
        ->assertOk()
        ->assertJsonPath('data.id', $staff->id);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'staff.created',
        'institution_id' => $institution->id,
        'branch_id' => $branch->id,
        'subject_id' => $staff->id,
    ]);
});

test('staff employee number is unique within an institution', function () {
    $admin = createStaffPlatformAdmin();
    $institution = Institution::create([
        'name' => 'Test Bank',
        'slug' => 'test-bank',
        'institution_type' => 'bank',
        'status' => 'active',
    ]);
    $first = User::factory()->create();
    $second = User::factory()->create();
    $institution->users()->attach([$first->id, $second->id], ['membership_status' => 'active']);
    $this->actingAs($admin);

    $this->postJson('/api/v1/staff', [
        'user_id' => $first->id,
        'institution_id' => $institution->id,
        'employee_number' => 'EMP-DUP',
    ])
        ->assertCreated();

    $this->postJson('/api/v1/staff', [
        'user_id' => $second->id,
        'institution_id' => $institution->id,
        'employee_number' => 'EMP-DUP',
    ])
        ->assertUnprocessable();
});

test('a branch must belong to the staff profile institution', function () {
    $admin = createStaffPlatformAdmin();
    $institutionA = Institution::create([
        'name' => 'Institution A',
        'slug' => 'institution-a',
        'institution_type' => 'organisation',
        'status' => 'active',
    ]);
    $institutionB = Institution::create([
        'name' => 'Institution B',
        'slug' => 'institution-b',
        'institution_type' => 'organisation',
        'status' => 'active',
    ]);
    $branchB = Branch::create([
        'institution_id' => $institutionB->id,
        'name' => 'Branch B',
        'code' => 'B',
        'status' => 'active',
    ]);
    $target = User::factory()->create();
    $institutionA->users()->attach($target->id, ['membership_status' => 'active']);
    $this->actingAs($admin);

    $this->postJson('/api/v1/staff', [
        'user_id' => $target->id,
        'institution_id' => $institutionA->id,
        'branch_id' => $branchB->id,
        'employee_number' => 'EMP-CROSS',
    ])
        ->assertUnprocessable();
});
