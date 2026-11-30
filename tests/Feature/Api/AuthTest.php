<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(LazilyRefreshDatabase::class);

it('registers a new member user and returns a bearer token', function () {
    $response = $this->postJson('/api/auth/register', [
        'name' => 'Raka Pratama',
        'email' => 'raka@example.com',
        'password' => 'secret1234',
        'password_confirmation' => 'secret1234',
    ]);

    $response->assertCreated()
        ->assertJsonStructure([
            'message',
            'user' => ['id', 'name', 'email', 'role'],
            'token_type',
            'token',
            'abilities',
        ])
        ->assertJsonPath('user.role', User::ROLE_MEMBER);

    $this->assertDatabaseHas('users', [
        'email' => 'raka@example.com',
        'role' => User::ROLE_MEMBER,
    ]);
});

it('rejects registration with duplicate email or invalid confirmation', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->postJson('/api/auth/register', [
        'name' => 'A',
        'email' => 'taken@example.com',
        'password' => 'short',
        'password_confirmation' => 'different',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'password']);
});

it('logs in with valid credentials and supports scoped abilities', function () {
    $user = User::factory()->create([
        'email' => 'member@example.com',
        'password' => Hash::make('password123'),
    ]);

    $response = $this->postJson('/api/auth/login', [
        'email' => 'member@example.com',
        'password' => 'password123',
        'abilities' => ['tasks:read'],
    ]);

    $response->assertOk()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('abilities', ['tasks:read']);
});

it('rejects login with invalid credentials or unknown abilities', function () {
    User::factory()->create([
        'email' => 'member@example.com',
        'password' => Hash::make('password123'),
    ]);

    $this->postJson('/api/auth/login', [
        'email' => 'member@example.com',
        'password' => 'wrong-password',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);

    $this->postJson('/api/auth/login', [
        'email' => 'member@example.com',
        'password' => 'password123',
        'abilities' => ['tasks:admin-nuclear'],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['abilities.0']);
});

it('returns authenticated profile and revokes tokens on logout', function () {
    $user = User::factory()->create();
    $token = $user->createToken('device-1', ['tasks:read'])->plainTextToken;
    $user->createToken('device-2', ['tasks:read']);

    $this->withToken($token)
        ->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('user.email', $user->email)
        ->assertJsonPath('abilities', ['tasks:read']);

    $this->withToken($token)
        ->postJson('/api/auth/logout')
        ->assertOk();

    $this->assertDatabaseCount('personal_access_tokens', 1);

    $secondToken = $user->createToken('device-3', ['tasks:read'])->plainTextToken;
    $this->withToken($secondToken)
        ->postJson('/api/auth/logout-all')
        ->assertOk();

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('rejects unauthenticated access to protected auth endpoint', function () {
    $this->getJson('/api/auth/me')->assertUnauthorized();
});
