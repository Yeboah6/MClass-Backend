<?php

use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createInstitutionMembershipAdmin(Institution $institution): User
{
    $role = Role::create([
        'name' => 'Super Administrator',
        'slug' => 'super-administrator',
        'scope' => 'platform',
        'is_system' => true,
        'is_active' => true,
    ]);
    $permission = Permission::create([
        'name' => 'Manage institution members',
        'slug' => 'institution_members.manage',
        'module' => 'institutions',
        'is_active' => true,
    ]);
    $role->permissions()->attach($permission);

    $user = User::factory()->create();
    $user->institutions()->attach($institution->id, ['membership_status' => 'active']);
    $user->roles()->attach($role->getKey(), [
        'institution_id' => null,
        'branch_id' => null,
        'assigned_by' => null,
    ]);

    return $user;
}

test('a platform administrator can add and update institution membership', function () {
    $institution = Institution::create([
        'name' => 'Test Bank',
        'slug' => 'test-bank',
        'institution_type' => 'bank',
        'status' => 'active',
    ]);
    $admin = createInstitutionMembershipAdmin($institution);
    $target = User::factory()->create();
    $this->actingAs($admin);

    $this->postJson('/api/v1/institutions/'.$institution->id.'/members', [
        'user_id' => $target->id,
        'employee_number' => 'EMP-001',
        'membership_status' => 'active',
    ])
        ->assertCreated()
        ->assertJsonPath('success', true);

    $this->assertDatabaseHas('institution_user', [
        'institution_id' => $institution->id,
        'user_id' => $target->id,
        'employee_number' => 'EMP-001',
        'membership_status' => 'active',
    ]);

    $this->putJson('/api/v1/institutions/'.$institution->id.'/members/'.$target->id, [
        'employee_number' => 'EMP-002',
        'membership_status' => 'suspended',
    ])
        ->assertOk()
        ->assertJsonPath('data.employee_number', 'EMP-002');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'institution.member.updated',
        'institution_id' => $institution->id,
        'subject_id' => $target->id,
    ]);
});

test('duplicate employee numbers and duplicate memberships are rejected', function () {
    $institution = Institution::create([
        'name' => 'Test Bank',
        'slug' => 'test-bank',
        'institution_type' => 'bank',
        'status' => 'active',
    ]);
    $admin = createInstitutionMembershipAdmin($institution);
    $target = User::factory()->create();
    $other = User::factory()->create();
    $this->actingAs($admin);

    $institution->users()->attach($target->id, [
        'employee_number' => 'EMP-001',
        'membership_status' => 'active',
    ]);

    $this->postJson('/api/v1/institutions/'.$institution->id.'/members', [
        'user_id' => $target->id,
        'employee_number' => 'EMP-002',
    ])
        ->assertUnprocessable();

    $this->postJson('/api/v1/institutions/'.$institution->id.'/members', [
        'user_id' => $other->id,
        'employee_number' => 'EMP-001',
    ])
        ->assertUnprocessable();
});

test('removing institution membership also removes institution branch memberships', function () {
    $institution = Institution::create([
        'name' => 'Test Bank',
        'slug' => 'test-bank',
        'institution_type' => 'bank',
        'status' => 'active',
    ]);
    $branch = \App\Models\Branch::create([
        'institution_id' => $institution->id,
        'name' => 'Main',
        'code' => 'MAIN',
        'status' => 'active',
    ]);
    $admin = createInstitutionMembershipAdmin($institution);
    $target = User::factory()->create();
    $institution->users()->attach($target->id, ['membership_status' => 'active']);
    $target->branches()->attach($branch->id, ['assignment_status' => 'active']);
    $this->actingAs($admin);

    $this->deleteJson('/api/v1/institutions/'.$institution->id.'/members/'.$target->id)
        ->assertOk();

    $this->assertDatabaseMissing('institution_user', [
        'institution_id' => $institution->id,
        'user_id' => $target->id,
    ]);
    $this->assertDatabaseMissing('branch_user', [
        'branch_id' => $branch->id,
        'user_id' => $target->id,
    ]);
});
