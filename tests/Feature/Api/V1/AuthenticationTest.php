<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a user can log in with email and retrieve the authenticated profile', function () {
    $user = User::factory()->create([
        'email' => 'learner@example.com',
        'password' => 'password',
        'status' => 'active',
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'learner@example.com',
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.email', $user->email);

    $this->assertAuthenticatedAs($user);
    $this->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'auth.login.succeeded',
        'user_id' => $user->id,
    ]);
});

test('a user can log in with a username', function () {
    $user = User::factory()->create([
        'username' => 'learner-1',
        'password' => 'password',
        'status' => 'active',
    ]);

    $this->postJson('/api/v1/auth/login', [
        'login' => 'learner-1',
        'password' => 'password',
    ])
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);
});

test('invalid credentials use a non revealing validation response', function () {
    $this->postJson('/api/v1/auth/login', [
        'email' => 'missing@example.com',
        'password' => 'incorrect',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'auth.login.failed',
    ]);
});

test('suspended deactivated and locked accounts cannot log in', function (array $attributes) {
    $user = User::factory()->create(array_merge([
        'password' => 'password',
    ], $attributes));

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false);
})->with([
    'suspended' => [['status' => 'suspended']],
    'deactivated' => [['status' => 'deactivated']],
    'locked' => [[
        'status' => 'active',
        'account_locked_until' => now()->addHour(),
    ]],
]);

test('login requests are throttled', function () {
    for ($attempt = 0; $attempt < 6; $attempt++) {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'throttled@example.com',
            'password' => 'incorrect',
        ]);
    }

    $response->assertTooManyRequests();
});

test('an authenticated user can log out', function () {
    $user = User::factory()->create([
        'password' => 'password',
        'status' => 'active',
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertOk();

    $this->postJson('/api/v1/auth/logout')
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->getJson('/api/v1/auth/me')
        ->assertUnauthorized();
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'auth.logout.succeeded',
        'user_id' => $user->id,
    ]);
});

test('unauthenticated access to me is rejected', function () {
    $this->getJson('/api/v1/auth/me')
        ->assertUnauthorized();
});

test('authentication status identifies unauthenticated and authenticated sessions', function () {
    $this->getJson('/api/v1/auth/status')
        ->assertOk()
        ->assertJsonPath('data.authenticated', false);

    $user = User::factory()->create();
    $this->actingAs($user);

    $this->getJson('/api/v1/auth/status')
        ->assertOk()
        ->assertJsonPath('data.authenticated', true);
});
