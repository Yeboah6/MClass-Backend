<?php

use App\Models\Branch;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createBranchMembershipPlatformAdmin(): User
{
    $role = Role::create([
        'name' => 'Super Administrator',
        'slug' => 'super-administrator',
        'scope' => 'platform',
        'is_system' => true,
        'is_active' => true,
    ]);
    $permission = Permission::create([
        'name' => 'Manage branch members',
        'slug' => 'branch_members.manage',
        'module' => 'branches',
        'is_active' => true,
    ]);
    $role->permissions()->attach($permission);

    $user = User::factory()->create();
    $user->roles()->attach($role->getKey(), [
        'institution_id' => null,
        'branch_id' => null,
        'assigned_by' => null,
    ]);
    return $user;
}

test('a member of the institution can be assigned to a branch', function () {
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
    $admin = createBranchMembershipPlatformAdmin();
    $target = User::factory()->create();
    $institution->users()->attach($target->id, ['membership_status' => 'active']);
    $this->actingAs($admin);

    $this->postJson('/api/v1/branches/'.$branch->id.'/members', [
        'user_id' => $target->id,
        'assignment_status' => 'active',
    ])
        ->assertCreated()
        ->assertJsonPath('success', true);

    $this->assertDatabaseHas('branch_user', [
        'branch_id' => $branch->id,
        'user_id' => $target->id,
        'assignment_status' => 'active',
    ]);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'branch.member.assigned',
        'institution_id' => $institution->id,
        'branch_id' => $branch->id,
        'subject_id' => $target->id,
    ]);
});

test('a user without active institution membership cannot join a branch', function () {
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
    $admin = createBranchMembershipPlatformAdmin();
    $target = User::factory()->create();
    $this->actingAs($admin);

    $this->postJson('/api/v1/branches/'.$branch->id.'/members', [
        'user_id' => $target->id,
    ])
        ->assertUnprocessable();
});

test('branch membership removal detaches the branch from staff profile and removes assignment', function () {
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
    $admin = createBranchMembershipPlatformAdmin();
    $target = User::factory()->create();
    $institution->users()->attach($target->id, ['membership_status' => 'active']);
    $branch->users()->attach($target->id, ['assignment_status' => 'active']);
    $target->staffProfile()->create([
        'institution_id' => $institution->id,
        'branch_id' => $branch->id,
        'employment_status' => 'active',
    ]);
    $this->actingAs($admin);

    $this->deleteJson('/api/v1/branches/'.$branch->id.'/members/'.$target->id)
        ->assertOk();

    $this->assertDatabaseMissing('branch_user', [
        'branch_id' => $branch->id,
        'user_id' => $target->id,
    ]);
    $this->assertDatabaseHas('staff_profiles', [
        'user_id' => $target->id,
        'branch_id' => null,
    ]);
});
