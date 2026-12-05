<?php

use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createInstitutionPlatformAdmin(array $attributes = []): User
{
    $role = Role::create([
        'name' => 'Super Administrator',
        'slug' => 'super-administrator',
        'scope' => 'platform',
        'is_system' => true,
        'is_active' => true,
    ]);

    foreach (['institutions.view', 'institutions.create', 'institutions.update', 'institutions.suspend', 'institutions.manage'] as $slug) {
        $permission = Permission::create([
            'name' => str($slug)->headline()->toString(),
            'slug' => $slug,
            'module' => 'institutions',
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

test('a platform administrator can create and retrieve an institution', function () {
    $admin = createInstitutionPlatformAdmin();
    $this->actingAs($admin);

    $this->postJson('/api/v1/institutions', [
        'name' => 'Example Learning Bank',
        'code' => 'example-learning-bank',
        'institution_type' => 'bank',
        'country' => 'Ghana',
        'status' => 'active',
    ])
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.name', 'Example Learning Bank')
        ->assertJsonPath('data.code', 'example-learning-bank');

    $institution = Institution::where('slug', 'example-learning-bank')->firstOrFail();

    $this->getJson('/api/v1/institutions/'.$institution->id)
        ->assertOk()
        ->assertJsonPath('data.id', $institution->id)
        ->assertJsonPath('data.code', 'example-learning-bank');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'institution.created',
        'user_id' => $admin->id,
        'institution_id' => $institution->id,
    ]);
});

test('a platform administrator can update and activate an institution', function () {
    $admin = createInstitutionPlatformAdmin();
    $institution = Institution::create([
        'name' => 'Test Institution',
        'slug' => 'test-institution',
        'institution_type' => 'organisation',
        'status' => 'suspended',
    ]);
    $this->actingAs($admin);

    $this->putJson('/api/v1/institutions/'.$institution->id, [
        'name' => 'Updated Institution',
        'code' => 'updated-institution',
        'institution_type' => 'organisation',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Updated Institution')
        ->assertJsonPath('data.code', 'updated-institution');

    $this->patchJson('/api/v1/institutions/'.$institution->id.'/status', [
        'status' => 'active',
    ])
        ->assertOk()
        ->assertJsonPath('data.status', 'active');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'institution.activated',
        'institution_id' => $institution->id,
    ]);
});

test('institution list supports search type and status filters', function () {
    $admin = createInstitutionPlatformAdmin();
    Institution::create([
        'name' => 'Alpha Bank',
        'slug' => 'alpha-bank',
        'institution_type' => 'bank',
        'status' => 'active',
    ]);
    Institution::create([
        'name' => 'Beta School',
        'slug' => 'beta-school',
        'institution_type' => 'school',
        'status' => 'suspended',
    ]);
    $this->actingAs($admin);

    $this->getJson('/api/v1/institutions?search=Alpha&institution_type=bank&status=active')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Alpha Bank');
});

test('unauthenticated users cannot access institution management', function () {
    $institution = Institution::create([
        'name' => 'Private Institution',
        'slug' => 'private-institution',
        'institution_type' => 'organisation',
        'status' => 'active',
    ]);

    $this->getJson('/api/v1/institutions/'.$institution->id)
        ->assertUnauthorized();

    $this->postJson('/api/v1/institutions', [
        'name' => 'Unauthorized Institution',
        'institution_type' => 'organisation',
    ])
        ->assertUnauthorized();
});

test('an institution administrator cannot access another institution', function () {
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

    $role = Role::create([
        'name' => 'Institution Administrator',
        'slug' => 'institution-administrator',
        'scope' => 'institution',
        'is_system' => true,
        'is_active' => true,
    ]);
    $permission = Permission::create([
        'name' => 'View institutions',
        'slug' => 'institutions.view',
        'module' => 'institutions',
        'is_active' => true,
    ]);
    $role->permissions()->attach($permission);

    $user = User::factory()->create();
    $user->institutions()->attach($institutionA->id, ['membership_status' => 'active']);
    $user->roles()->attach($role->getKey(), [
        'institution_id' => $institutionA->id,
        'branch_id' => null,
        'assigned_by' => null,
    ]);
    $this->actingAs($user);

    $this->getJson('/api/v1/institutions/'.$institutionB->id)
        ->assertForbidden();
});
