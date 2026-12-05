<?php

use App\Models\Branch;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createBranchPlatformAdmin(array $attributes = []): User
{
    $role = Role::create([
        'name' => 'Super Administrator',
        'slug' => 'super-administrator',
        'scope' => 'platform',
        'is_system' => true,
        'is_active' => true,
    ]);

    foreach (['branches.view', 'branches.create', 'branches.update', 'branches.manage', 'institutions.view'] as $slug) {
        $permission = Permission::create([
            'name' => str($slug)->headline()->toString(),
            'slug' => $slug,
            'module' => str($slug)->before('.')->toString(),
            'is_active' => true,
        ]);
        $role->permissions()->attach($permission);
    }

    $user = User::factory()->create($attributes);
    $user->roles()->attach($role->getKey(), [
        'institution_id' => null,
        'branch_id' => null,
        'assigned_by' => null,
    ]);

    return $user;
}

test('a platform administrator can create and retrieve a branch', function () {
    $admin = createBranchPlatformAdmin();
    $institution = Institution::create([
        'name' => 'Test Bank',
        'slug' => 'test-bank',
        'institution_type' => 'bank',
        'status' => 'active',
    ]);
    $this->actingAs($admin);

    $this->postJson('/api/v1/branches', [
        'institution_id' => $institution->id,
        'name' => 'Accra Main',
        'code' => 'ACC-MAIN',
        'status' => 'active',
    ])
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.name', 'Accra Main')
        ->assertJsonPath('data.institution_id', $institution->id);

    $branch = Branch::where('code', 'ACC-MAIN')->firstOrFail();

    $this->getJson('/api/v1/branches/'.$branch->id)
        ->assertOk()
        ->assertJsonPath('data.id', $branch->id)
        ->assertJsonPath('data.code', 'ACC-MAIN');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'branch.created',
        'user_id' => $admin->id,
        'institution_id' => $institution->id,
        'branch_id' => $branch->id,
    ]);
});

test('branch code uniqueness is scoped to its institution', function () {
    $admin = createBranchPlatformAdmin();
    $institutionA = Institution::create([
        'name' => 'Institution A',
        'slug' => 'institution-a',
        'institution_type' => 'organisation',
    ]);
    $institutionB = Institution::create([
        'name' => 'Institution B',
        'slug' => 'institution-b',
        'institution_type' => 'organisation',
    ]);
    Branch::create([
        'institution_id' => $institutionA->id,
        'name' => 'A Main',
        'code' => 'MAIN',
        'status' => 'active',
    ]);
    $this->actingAs($admin);

    $this->postJson('/api/v1/branches', [
        'institution_id' => $institutionA->id,
        'name' => 'Duplicate',
        'code' => 'MAIN',
    ])
        ->assertUnprocessable();

    $this->postJson('/api/v1/branches', [
        'institution_id' => $institutionB->id,
        'name' => 'Different Institution',
        'code' => 'MAIN',
    ])
        ->assertCreated();
});

test('a platform administrator can update and change branch status', function () {
    $admin = createBranchPlatformAdmin();
    $institution = Institution::create([
        'name' => 'Test Institution',
        'slug' => 'test-institution',
        'institution_type' => 'organisation',
    ]);
    $branch = Branch::create([
        'institution_id' => $institution->id,
        'name' => 'Old Name',
        'code' => 'OLD',
        'status' => 'active',
    ]);
    $this->actingAs($admin);

    $this->putJson('/api/v1/branches/'.$branch->id, [
        'name' => 'New Name',
        'code' => 'NEW',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'New Name')
        ->assertJsonPath('data.code', 'NEW');

    $this->patchJson('/api/v1/branches/'.$branch->id.'/status', [
        'status' => 'suspended',
    ])
        ->assertOk()
        ->assertJsonPath('data.status', 'suspended');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'branch.suspended',
        'institution_id' => $institution->id,
        'branch_id' => $branch->id,
    ]);
});

test('a branch administrator cannot access a branch in another institution', function () {
    $institutionA = Institution::create([
        'name' => 'Institution A',
        'slug' => 'institution-a',
        'institution_type' => 'organisation',
    ]);
    $institutionB = Institution::create([
        'name' => 'Institution B',
        'slug' => 'institution-b',
        'institution_type' => 'organisation',
    ]);
    $branchB = Branch::create([
        'institution_id' => $institutionB->id,
        'name' => 'Branch B',
        'code' => 'B',
        'status' => 'active',
    ]);

    $role = Role::create([
        'name' => 'Branch Administrator',
        'slug' => 'branch-administrator',
        'scope' => 'branch',
        'is_system' => true,
        'is_active' => true,
    ]);
    $permission = Permission::create([
        'name' => 'View branches',
        'slug' => 'branches.view',
        'module' => 'branches',
        'is_active' => true,
    ]);
    $role->permissions()->attach($permission);

    $user = User::factory()->create();
    $user->branches()->attach(Branch::create([
        'institution_id' => $institutionA->id,
        'name' => 'Branch A',
        'code' => 'A',
        'status' => 'active',
    ]), ['assignment_status' => 'active']);
    $this->actingAs($user);

    $this->getJson('/api/v1/branches/'.$branchB->id)
        ->assertForbidden();
});
