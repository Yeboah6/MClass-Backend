<?php

use App\Models\Branch;
use App\Models\Institution;
use App\Policies\BranchPolicy;
use App\Policies\InstitutionPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

test('api v1 health endpoint returns the standard success payload', function () {
    $response = $this->getJson('/api/v1/health');

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'The system is operational.',
            'meta' => null,
        ])
        ->assertJsonStructure([
            'success',
            'message',
            'data' => ['status', 'api_version', 'database'],
            'meta',
        ])
        ->assertJsonPath('data.status', 'healthy')
        ->assertJsonPath('data.api_version', 'v1')
        ->assertJsonPath('data.database', 'connected');
});

test('api v1 unauthenticated user endpoint returns standard json', function () {
    $response = $this->getJson('/api/v1/user');

    $response->assertUnauthorized()
        ->assertJson([
            'success' => false,
            'message' => 'Authentication is required.',
            'data' => null,
        ]);
});

test('api v1 missing resources use the standard not found response', function () {
    $response = $this->getJson('/api/v1/resource-that-does-not-exist');

    $response->assertNotFound()
        ->assertJson([
            'success' => false,
            'message' => 'The requested resource could not be found.',
            'data' => null,
        ]);
});

test('api v1 validation exceptions use the standard validation response', function () {
    Route::post('/api/v1/_test-validation', function () {
        throw ValidationException::withMessages([
            'email' => ['The email field is required.'],
        ]);
    });

    $response = $this->postJson('/api/v1/_test-validation');

    $response->assertUnprocessable()
        ->assertJson([
            'success' => false,
            'message' => 'The supplied data is invalid.',
            'errors' => [
                'email' => ['The email field is required.'],
            ],
        ]);
});

test('api v1 cors accepts the configured React origin with credentials', function () {
    $response = $this->call(
        'OPTIONS',
        '/api/v1/user',
        [],
        [],
        [],
        [
            'HTTP_ORIGIN' => 'http://localhost:3000',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ],
    );

    $response->assertNoContent();
    $response->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
    $response->assertHeader('Access-Control-Allow-Credentials', 'true');
});

test('tenant isolation and authorization foundations are registered', function () {
    $router = app('router');

    expect($router->getMiddleware())
        ->toHaveKey('institution.access')
        ->toHaveKey('branch.access');

    expect(Gate::getPolicyFor(Institution::class))->toBeInstanceOf(InstitutionPolicy::class);
    expect(Gate::getPolicyFor(Branch::class))->toBeInstanceOf(BranchPolicy::class);
});
