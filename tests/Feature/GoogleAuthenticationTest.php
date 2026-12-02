<?php

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

function googleBase64UrlEncode(string $value): string
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

/**
 * @return array{private: string, jwk: array<string, string>}
 */
function googleTestSigningKey(): array
{
    static $key;

    if (is_array($key)) {
        return $key;
    }

    $privateKey = openssl_pkey_new([
        'private_key_type' => OPENSSL_KEYTYPE_RSA,
        'private_key_bits' => 2048,
    ]);

    if ($privateKey === false || ! openssl_pkey_export($privateKey, $privateKeyPem)) {
        throw new RuntimeException('Unable to create the Google test signing key.');
    }

    $details = openssl_pkey_get_details($privateKey);

    if (! is_array($details) || ! is_array($details['rsa'] ?? null)) {
        throw new RuntimeException('Unable to read the Google test signing key.');
    }

    return $key = [
        'private' => $privateKeyPem,
        'jwk' => [
            'kty' => 'RSA',
            'alg' => 'RS256',
            'use' => 'sig',
            'kid' => 'google-test-key',
            'n' => googleBase64UrlEncode($details['rsa']['n']),
            'e' => googleBase64UrlEncode($details['rsa']['e']),
        ],
    ];
}

function googleTestIdToken(array $claims = []): string
{
    $header = googleBase64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => 'google-test-key'], JSON_THROW_ON_ERROR));
    $payload = googleBase64UrlEncode(json_encode(array_merge([
        'iss' => 'https://accounts.google.com',
        'aud' => 'google-client-id',
        'sub' => 'google-user-1',
        'email' => 'operator@example.com',
        'email_verified' => true,
        'name' => 'Google Operator',
        'picture' => 'https://lh3.googleusercontent.com/avatar.png',
        'iat' => now()->timestamp,
        'exp' => now()->addMinutes(5)->timestamp,
        'nonce' => 'valid-nonce',
    ], $claims), JSON_THROW_ON_ERROR));
    $signingInput = $header.'.'.$payload;

    if (! openssl_sign($signingInput, $signature, googleTestSigningKey()['private'], OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('Unable to sign the Google test ID token.');
    }

    return $signingInput.'.'.googleBase64UrlEncode($signature);
}

function configureGoogleLogin(): void
{
    config()->set([
        'services.google.client_id' => 'google-client-id',
        'services.google.client_secret' => 'google-client-secret',
        'services.google.redirect' => 'http://localhost/auth/google/callback',
        'services.google.allowed_domain' => null,
    ]);
}

function fakeGoogleProfile(array $profile = [], ?string $idToken = null): void
{
    Cache::forget('auth.google.jwks');
    Http::preventStrayRequests();
    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response(['id_token' => $idToken ?? googleTestIdToken($profile)]),
        'https://www.googleapis.com/oauth2/v3/certs' => Http::response(['keys' => [googleTestSigningKey()['jwk']]]),
    ]);
}

test('login redirects to Google with a session state token', function (): void {
    configureGoogleLogin();

    $response = $this->get(route('auth.google.redirect'));

    $response->assertRedirect();
    expect($response->headers->get('Location'))
        ->toContain('https://accounts.google.com/o/oauth2/v2/auth')
        ->toContain('client_id=google-client-id');
    expect(session('auth.google.state'))->toBeString()->not->toBeEmpty();
    expect(session('auth.google.nonce'))->toBeString()->not->toBeEmpty();
});

test('an invited Google account can sign in and sync its Google identity', function (): void {
    configureGoogleLogin();
    $user = User::factory()->create(['email' => 'operator@example.com', 'name' => 'Pending User']);
    fakeGoogleProfile();

    $response = $this->withSession(['auth.google.state' => 'valid-state', 'auth.google.nonce' => 'valid-nonce'])
        ->get(route('auth.google.callback', ['code' => 'authorization-code', 'state' => 'valid-state']));

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    expect($user->fresh())
        ->google_id->toBe('google-user-1')
        ->name->toBe('Google Operator')
        ->email_verified_at->not->toBeNull();
});

test('Google sign in rejects an email that has not been allowed by an admin', function (): void {
    configureGoogleLogin();
    fakeGoogleProfile();

    $response = $this->withSession(['auth.google.state' => 'valid-state', 'auth.google.nonce' => 'valid-nonce'])
        ->get(route('auth.google.callback', ['code' => 'authorization-code', 'state' => 'valid-state']));

    $response->assertRedirect(route('login', absolute: false));
    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('Google callback rejects an invalid OAuth state before contacting Google', function (): void {
    configureGoogleLogin();
    Http::preventStrayRequests();

    $response = $this->withSession(['auth.google.state' => 'expected-state', 'auth.google.nonce' => 'valid-nonce'])
        ->get(route('auth.google.callback', ['code' => 'authorization-code', 'state' => 'wrong-state']));

    $response->assertRedirect(route('login', absolute: false));
    $response->assertSessionHasErrors('email');
    Http::assertNothingSent();
});

test('Google callback rejects an ID token with a different audience', function (): void {
    configureGoogleLogin();
    fakeGoogleProfile(['aud' => 'different-client-id']);

    $response = $this->withSession(['auth.google.state' => 'valid-state', 'auth.google.nonce' => 'valid-nonce'])
        ->get(route('auth.google.callback', ['code' => 'authorization-code', 'state' => 'valid-state']));

    $response->assertRedirect(route('login', absolute: false));
    $this->assertGuest();
});

test('Google callback rejects a tampered ID token signature', function (): void {
    configureGoogleLogin();
    $token = googleTestIdToken();
    $lastCharacter = substr($token, -1);
    fakeGoogleProfile(idToken: substr($token, 0, -1).($lastCharacter === 'A' ? 'B' : 'A'));

    $response = $this->withSession(['auth.google.state' => 'valid-state', 'auth.google.nonce' => 'valid-nonce'])
        ->get(route('auth.google.callback', ['code' => 'authorization-code', 'state' => 'valid-state']));

    $response->assertRedirect(route('login', absolute: false));
    $this->assertGuest();
});

test('Google callback rejects an ID token with a different nonce', function (): void {
    configureGoogleLogin();
    fakeGoogleProfile(['nonce' => 'different-nonce']);

    $response = $this->withSession(['auth.google.state' => 'valid-state', 'auth.google.nonce' => 'valid-nonce'])
        ->get(route('auth.google.callback', ['code' => 'authorization-code', 'state' => 'valid-state']));

    $response->assertRedirect(route('login', absolute: false));
    $this->assertGuest();
});

test('Google callback enforces the configured hosted domain claim', function (): void {
    configureGoogleLogin();
    config()->set('services.google.allowed_domain', 'company.example');
    fakeGoogleProfile(['hd' => 'other.example']);

    $response = $this->withSession(['auth.google.state' => 'valid-state', 'auth.google.nonce' => 'valid-nonce'])
        ->get(route('auth.google.callback', ['code' => 'authorization-code', 'state' => 'valid-state']));

    $response->assertRedirect(route('login', absolute: false));
    $this->assertGuest();
});

test('Google-linked users cannot change the email used for login', function (): void {
    $user = User::factory()->create([
        'email' => 'operator@example.com',
        'google_id' => 'google-user-1',
    ]);

    $response = $this->actingAs($user)->patch(route('profile.update'), [
        'name' => $user->name,
        'email' => 'other@example.com',
    ]);

    $response->assertSessionHasErrors('email');
    expect($user->fresh()->email)->toBe('operator@example.com');
});
