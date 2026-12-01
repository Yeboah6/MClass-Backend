<?php

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

test('an authenticated user can change their password', function () {
    $user = User::factory()->create([
        'password' => 'OldPassword1',
        'status' => 'active',
    ]);

    $this->actingAs($user);

    $this->putJson('/api/v1/auth/change-password', [
        'current_password' => 'OldPassword1',
        'password' => 'NewPassword2',
        'password_confirmation' => 'NewPassword2',
    ])
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->assertTrue(app('hash')->check('NewPassword2', $user->fresh()->password));
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'auth.password.changed',
        'user_id' => $user->id,
    ]);
});

test('change password rejects an incorrect current password', function () {
    $user = User::factory()->create([
        'password' => 'OldPassword1',
        'status' => 'active',
    ]);

    $this->actingAs($user);

    $this->putJson('/api/v1/auth/change-password', [
        'current_password' => 'Incorrect1',
        'password' => 'NewPassword2',
        'password_confirmation' => 'NewPassword2',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('current_password');
});

test('forgot password sends a reset notification for a known account', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'reset@example.com']);

    $this->postJson('/api/v1/auth/forgot-password', [
        'email' => $user->email,
    ])
        ->assertOk()
        ->assertJsonPath('success', true);

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

test('forgot password is non revealing for an unknown account', function () {
    Notification::fake();

    $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'unknown@example.com',
    ])
        ->assertOk()
        ->assertJsonPath('success', true);
});

test('a valid reset token updates the password', function () {
    $user = User::factory()->create([
        'email' => 'reset-success@example.com',
        'password' => 'OldPassword1',
    ]);
    $token = Password::createToken($user);

    $this->postJson('/api/v1/auth/reset-password', [
        'email' => $user->email,
        'token' => $token,
        'password' => 'NewPassword2',
        'password_confirmation' => 'NewPassword2',
    ])
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->assertTrue(app('hash')->check('NewPassword2', $user->fresh()->password));
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'auth.password.reset',
        'user_id' => $user->id,
    ]);
});

test('an invalid reset token is rejected', function () {
    $user = User::factory()->create(['email' => 'invalid-reset@example.com']);

    $this->postJson('/api/v1/auth/reset-password', [
        'email' => $user->email,
        'token' => 'invalid-token',
        'password' => 'NewPassword2',
        'password_confirmation' => 'NewPassword2',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});
