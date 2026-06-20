<?php

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->company = Company::factory()->create(['is_active' => true]);
});

it('allows an active user to login with valid credentials', function () {
    $user = User::factory()->create([
        'company_id' => $this->company->id,
        'email'      => 'test@test.com',
        'password'   => Hash::make('Password@123'),
        'status'     => 'active',
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email'    => 'test@test.com',
        'password' => 'Password@123',
    ]);

    $response
        ->assertOk()
        ->assertJsonStructure(['token', 'expires_at', 'user' => ['id', 'email', 'name']]);
});

it('returns 422 for invalid credentials', function () {
    User::factory()->create([
        'company_id' => $this->company->id,
        'email'      => 'test@test.com',
        'password'   => Hash::make('correct-password'),
        'status'     => 'active',
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email'    => 'test@test.com',
        'password' => 'wrong-password',
    ])->assertStatus(422);
});

it('returns 403 for inactive user', function () {
    User::factory()->create([
        'company_id' => $this->company->id,
        'email'      => 'inactive@test.com',
        'password'   => Hash::make('Password@123'),
        'status'     => 'inactive',
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email'    => 'inactive@test.com',
        'password' => 'Password@123',
    ])->assertStatus(403);
});

it('throttles login after 5 failed attempts', function () {
    User::factory()->create([
        'company_id' => $this->company->id,
        'email'      => 'locked@test.com',
        'password'   => Hash::make('Password@123'),
        'status'     => 'active',
        'failed_login_attempts' => 5,
        'locked_until' => now()->addMinutes(30),
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email'    => 'locked@test.com',
        'password' => 'Password@123',
    ])->assertStatus(423);
});

it('requires email and password fields', function () {
    $this->postJson('/api/v1/auth/login', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email', 'password']);
});

it('returns user profile on /me', function () {
    $user = User::factory()->create([
        'company_id' => $this->company->id,
        'status'     => 'active',
    ]);

    $this->actingAs($user)->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonStructure(['user' => ['id', 'name', 'email', 'roles']]);
});

it('logs out successfully', function () {
    $user = User::factory()->create([
        'company_id' => $this->company->id,
        'status'     => 'active',
    ]);
    $tokenResult = $user->createToken('test');

    $this->withToken($tokenResult->plainTextToken)
        ->postJson('/api/v1/auth/logout')
        ->assertOk();

    $this->assertDatabaseMissing('personal_access_tokens', [
        'id' => $tokenResult->accessToken->id,
    ]);
});

it('rejects access when company is inactive', function () {
    $inactiveCompany = Company::factory()->create(['is_active' => false]);
    $user = User::factory()->create([
        'company_id' => $inactiveCompany->id,
        'status'     => 'active',
    ]);

    $this->actingAs($user)
        ->getJson('/api/v1/auth/me')
        ->assertStatus(403);
});
