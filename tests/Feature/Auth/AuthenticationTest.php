<?php

use App\Enums\SystemRole;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('the configured local bypass signs in as the first active admin', function () {
    $admin = User::factory()->create(['system_role' => SystemRole::Admin]);
    config()->set([
        'auth.bypass.enabled' => true,
        'auth.bypass.accounts' => [
            'admin' => [
                'username' => 'sakhandaru',
                'password' => 'sakhandaru',
                'system_role' => SystemRole::Admin->value,
            ],
        ],
    ]);

    $response = $this->post(route('login.store'), [
        'email' => 'sakhandaru',
        'password' => 'sakhandaru',
    ]);

    $this->assertAuthenticatedAs($admin);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('the configured local user bypass signs in as the first active user', function () {
    User::factory()->create(['system_role' => SystemRole::Admin]);
    $user = User::factory()->create(['system_role' => SystemRole::User]);
    config()->set([
        'auth.bypass.enabled' => true,
        'auth.bypass.accounts' => [
            'user' => [
                'username' => 'daru',
                'password' => 'daru',
                'system_role' => SystemRole::User->value,
            ],
        ],
    ]);

    $response = $this->post(route('login.store'), [
        'email' => 'daru',
        'password' => 'daru',
    ]);

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->system_role)->toBe(SystemRole::User);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('users are rate limited', function () {
    $user = User::factory()->create();

    RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertTooManyRequests();
});
