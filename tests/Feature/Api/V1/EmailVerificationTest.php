<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

test('resend verification sends an email verification notification', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $this->actingAs($user);
    $this->postJson('/api/v1/auth/email/resend')
        ->assertOk()
        ->assertJsonPath('data.email_verified', false);

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('a valid signed verification link verifies the email', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user);

    $url = URL::temporarySignedRoute(
        'verification.verify',
        now()->addHour(),
        ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())],
    );

    $this->getJson($url)
        ->assertOk()
        ->assertJsonPath('data.email_verified', true);

    $this->assertTrue($user->fresh()->hasVerifiedEmail());
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'auth.email.verified',
        'user_id' => $user->id,
    ]);
});

test('an invalid verification hash is rejected', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user);

    $url = URL::temporarySignedRoute(
        'verification.verify',
        now()->addHour(),
        ['id' => $user->id, 'hash' => 'invalid-hash'],
    );

    $this->getJson($url)
        ->assertForbidden();
});

test('verification resend is throttled', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();
    $this->actingAs($user);

    for ($attempt = 0; $attempt < 7; $attempt++) {
        $response = $this->postJson('/api/v1/auth/email/resend');
    }

    $response->assertTooManyRequests();
});
