<?php

use App\Models\Branch;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('staff can be transferred between branches in the same institution', function () {
    $role = Role::create([
        'name' => 'Super Administrator',
        'slug' => 'super-administrator',
        'scope' => 'platform',
        'is_system' => true,
        'is_active' => true,
    ]);
    foreach (['staff.transfer', 'staff.manage', 'staff.view'] as $slug) {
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
    $source = Branch::create([
        'institution_id' => $institution->id,
        'name' => 'Source',
        'code' => 'SOURCE',
        'status' => 'active',
    ]);
    $destination = Branch::create([
        'institution_id' => $institution->id,
        'name' => 'Destination',
        'code' => 'DEST',
        'status' => 'active',
    ]);
    $target = User::factory()->create();
    $institution->users()->attach($target->id, ['membership_status' => 'active']);
    $source->users()->attach($target->id, ['assignment_status' => 'active']);
    $staff = StaffProfile::create([
        'user_id' => $target->id,
        'institution_id' => $institution->id,
        'branch_id' => $source->id,
        'employee_number' => 'EMP-TRANSFER',
        'employment_status' => 'active',
    ]);
    $this->actingAs($admin);

    $this->postJson('/api/v1/staff/'.$staff->id.'/transfers', [
        'destination_branch_id' => $destination->id,
        'reason' => 'Department restructuring',
    ])
        ->assertOk()
        ->assertJsonPath('data.branch_id', $destination->id);

    $this->assertDatabaseMissing('branch_user', [
        'branch_id' => $source->id,
        'user_id' => $target->id,
    ]);
    $this->assertDatabaseHas('branch_user', [
        'branch_id' => $destination->id,
        'user_id' => $target->id,
        'assignment_status' => 'active',
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'staff.transferred',
        'institution_id' => $institution->id,
        'branch_id' => $destination->id,
        'subject_id' => $staff->id,
    ]);
});

test('a staff transfer rejects a destination in another institution', function () {
    $admin = createStaffTransferAdmin();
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
    $source = Branch::create([
        'institution_id' => $institutionA->id,
        'name' => 'Source',
        'code' => 'SOURCE',
        'status' => 'active',
    ]);
    $destination = Branch::create([
        'institution_id' => $institutionB->id,
        'name' => 'Destination',
        'code' => 'DEST',
        'status' => 'active',
    ]);
    $target = User::factory()->create();
    $institutionA->users()->attach($target->id, ['membership_status' => 'active']);
    $staff = StaffProfile::create([
        'user_id' => $target->id,
        'institution_id' => $institutionA->id,
        'branch_id' => $source->id,
        'employment_status' => 'active',
    ]);
    $this->actingAs($admin);

    $this->postJson('/api/v1/staff/'.$staff->id.'/transfers', [
        'destination_branch_id' => $destination->id,
    ])
        ->assertUnprocessable();
});

function createStaffTransferAdmin(): User
{
    $role = Role::create([
        'name' => 'Super Administrator',
        'slug' => 'super-administrator',
        'scope' => 'platform',
        'is_system' => true,
        'is_active' => true,
    ]);
    $permission = Permission::create([
        'name' => 'Transfer staff',
        'slug' => 'staff.transfer',
        'module' => 'staff',
        'is_active' => true,
    ]);
    $role->permissions()->attach($permission);
    $admin = User::factory()->create();
    $admin->roles()->attach($role->getKey(), [
        'institution_id' => null,
        'branch_id' => null,
        'assigned_by' => null,
    ]);
    return $admin;
}
