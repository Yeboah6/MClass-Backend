<?php

use App\Models\Branch;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createPlatformSuperAdmin(array $attributes = []): User
{
    $role = Role::create([
        'name' => 'Super Administrator',
        'slug' => 'super-administrator',
        'scope' => 'platform',
        'is_system' => true,
        'is_active' => true,
    ]);
    $permission = Permission::create([
        'name' => 'Manage roles',
        'slug' => 'roles.manage',
        'module' => 'roles',
        'is_active' => true,
    ]);
    $role->permissions()->attach($permission);

    $user = User::factory()->create($attributes);
    $user->roles()->attach($role->getKey(), [
        'institution_id' => null,
        'branch_id' => null,
        'assigned_by' => null,
    ]);

    return $user;
}

test('a platform administrator can create and assign permissions to a role', function () {
    $admin = createPlatformSuperAdmin();
    $this->actingAs($admin);

    $this->postJson('/api/v1/roles', [
        'name' => 'Training Manager',
        'slug' => 'training-manager',
        'scope' => 'branch',
        'description' => 'Manages training',
    ])
        ->assertCreated()
        ->assertJsonPath('data.slug', 'training-manager');

    $role = Role::where('slug', 'training-manager')->firstOrFail();
    $permission = Permission::create([
        'name' => 'View reports',
        'slug' => 'reports.view',
        'module' => 'reports',
        'is_active' => true,
    ]);

    $this->putJson('/api/v1/roles/'.$role->id.'/permissions', [
        'permission_ids' => [$permission->id],
    ])
        ->assertOk()
        ->assertJsonPath('data.permissions.0.slug', 'reports.view');
});

test('an administrator can suspend a user and audit the event', function () {
    $admin = createPlatformSuperAdmin();
    $target = User::factory()->create(['status' => 'active']);
    $this->actingAs($admin);

    $this->patchJson('/api/v1/users/'.$target->id.'/status', [
        'status' => 'suspended',
    ])
        ->assertOk()
        ->assertJsonPath('data.status', 'suspended');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'auth.user.suspended',
        'user_id' => $admin->id,
        'subject_id' => $target->id,
    ]);
});

test('authorized institution and branch context can be selected', function () {
    $user = createPlatformSuperAdmin();
    $institution = Institution::create([
        'name' => 'Test Bank',
        'slug' => 'test-bank',
        'institution_type' => 'bank',
        'status' => 'active',
    ]);
    $branch = Branch::create([
        'institution_id' => $institution->id,
        'name' => 'Accra',
        'code' => 'ACC',
        'status' => 'active',
    ]);
    $this->actingAs($user);

    $this->putJson('/api/v1/auth/context', [
        'institution_id' => $institution->id,
        'branch_id' => $branch->id,
    ])
        ->assertOk()
        ->assertJsonPath('data.institution_id', $institution->id)
        ->assertJsonPath('data.branch_id', $branch->id);
});

test('a branch context rejects a branch from another institution', function () {
    $user = createPlatformSuperAdmin();
    $institutionA = Institution::create(['name' => 'A', 'slug' => 'a', 'institution_type' => 'bank']);
    $institutionB = Institution::create(['name' => 'B', 'slug' => 'b', 'institution_type' => 'bank']);
    $branchB = Branch::create([
        'institution_id' => $institutionB->id,
        'name' => 'B Branch',
        'code' => 'BB',
    ]);
    $this->actingAs($user);

    $this->putJson('/api/v1/auth/context', [
        'institution_id' => $institutionA->id,
        'branch_id' => $branchB->id,
    ])
        ->assertUnprocessable();
});

test('duplicate platform role assignments are rejected', function () {
    $admin = createPlatformSuperAdmin();
    $target = User::factory()->create();
    $role = Role::where('slug', 'super-administrator')->firstOrFail();
    $this->actingAs($admin);

    $this->postJson('/api/v1/users/'.$target->id.'/roles', [
        'role_id' => $role->id,
    ])
        ->assertOk();

    $this->postJson('/api/v1/users/'.$target->id.'/roles', [
        'role_id' => $role->id,
    ])
        ->assertUnprocessable();
});
