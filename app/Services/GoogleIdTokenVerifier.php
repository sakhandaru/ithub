<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleIdTokenVerifier
{
    /**
     * @return array<string, mixed>
     */
    public function verify(string $idToken, string $clientId, ?string $expectedNonce = null, ?string $expectedHostedDomain = null): array
    {
        $segments = explode('.', $idToken);

        if (count($segments) !== 3) {
            throw new RuntimeException('Google ID token format is invalid.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $segments;
        $header = $this->decodeJsonSegment($encodedHeader);
        $claims = $this->decodeJsonSegment($encodedPayload);

        if (($header['alg'] ?? null) !== 'RS256' || ! is_string($header['kid'] ?? null)) {
            throw new RuntimeException('Google ID token algorithm is invalid.');
        }

        $signature = $this->decodeBase64Url($encodedSignature);
        $publicKey = $this->publicKeyFor((string) $header['kid']);

        if (openssl_verify($encodedHeader.'.'.$encodedPayload, $signature, $publicKey, OPENSSL_ALGO_SHA256) !== 1) {
            throw new RuntimeException('Google ID token signature is invalid.');
        }

        $this->validateClaims($claims, $clientId, $expectedNonce, $expectedHostedDomain);

        return $claims;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonSegment(string $segment): array
    {
        try {
            $decoded = json_decode($this->decodeBase64Url($segment), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new RuntimeException('Google ID token JSON is invalid.', previous: $exception);
        }

        if (! is_array($decoded)) {
            throw new RuntimeException('Google ID token payload is invalid.');
        }

        return $decoded;
    }

    private function decodeBase64Url(string $value): string
    {
        $padding = strlen($value) % 4;

        if ($padding !== 0) {
            $value .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        if ($decoded === false) {
            throw new RuntimeException('Google ID token encoding is invalid.');
        }

        return $decoded;
    }

    private function publicKeyFor(string $keyId): string
    {
        $keys = $this->jwks();
        $key = $this->findKey($keys, $keyId);

        if ($key === null) {
            $key = $this->findKey($this->jwks(refresh: true), $keyId);
        }

        if ($key === null || ! is_string($key['n'] ?? null) || ! is_string($key['e'] ?? null)) {
            throw new RuntimeException('Google signing key was not found.');
        }

        return $this->jwkToPem($key['n'], $key['e']);
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws ConnectionException|RequestException
     */
    private function jwks(bool $refresh = false): array
    {
        $cacheKey = 'auth.google.jwks';

        if ($refresh) {
            Cache::forget($cacheKey);
        }

        $keys = Cache::remember($cacheKey, now()->addHour(), function (): mixed {
            return Http::acceptJson()
                ->connectTimeout(3)
                ->timeout(10)
                ->get('https://www.googleapis.com/oauth2/v3/certs')
                ->throw()
                ->json('keys');
        });

        if (! is_array($keys)) {
            throw new RuntimeException('Google signing keys are invalid.');
        }

        return array_values(array_filter($keys, is_array(...)));
    }

    /**
     * @param  list<array<string, mixed>>  $keys
     * @return array<string, mixed>|null
     */
    private function findKey(array $keys, string $keyId): ?array
    {
        foreach ($keys as $key) {
            if (($key['kid'] ?? null) === $keyId && ($key['kty'] ?? null) === 'RSA' && ($key['alg'] ?? null) === 'RS256') {
                return $key;
            }
        }

        return null;
    }

    private function jwkToPem(string $modulus, string $exponent): string
    {
        $modulusBytes = $this->decodeBase64Url($modulus);
        $exponentBytes = $this->decodeBase64Url($exponent);

        if ($modulusBytes === '' || $exponentBytes === '') {
            throw new RuntimeException('Google signing key is invalid.');
        }

        if ((ord($modulusBytes[0]) & 0x80) !== 0) {
            $modulusBytes = "\x00".$modulusBytes;
        }

        if ((ord($exponentBytes[0]) & 0x80) !== 0) {
            $exponentBytes = "\x00".$exponentBytes;
        }

        $modulusPart = "\x02".$this->asn1Length(strlen($modulusBytes)).$modulusBytes;
        $exponentPart = "\x02".$this->asn1Length(strlen($exponentBytes)).$exponentBytes;
        $rsaKey = $modulusPart.$exponentPart;
        $der = "\x30".$this->asn1Length(strlen($rsaKey)).$rsaKey;

        return "-----BEGIN RSA PUBLIC KEY-----\n"
            .chunk_split(base64_encode($der), 64, "\n")
            ."-----END RSA PUBLIC KEY-----\n";
    }

    private function asn1Length(int $length): string
    {
        if ($length < 128) {
            return chr($length);
        }

        $encoded = '';

        while ($length > 0) {
            $encoded = chr($length & 0xFF).$encoded;
            $length >>= 8;
        }

        return chr(0x80 | strlen($encoded)).$encoded;
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function validateClaims(array $claims, string $clientId, ?string $expectedNonce, ?string $expectedHostedDomain): void
    {
        if (! in_array($claims['iss'] ?? null, ['https://accounts.google.com', 'accounts.google.com'], true)) {
            throw new RuntimeException('Google ID token issuer is invalid.');
        }

        $audiences = is_array($claims['aud'] ?? null) ? $claims['aud'] : [$claims['aud'] ?? null];
        $audiences = array_values(array_filter($audiences, is_string(...)));

        if (! in_array($clientId, $audiences, true) || (count($audiences) > 1 && ($claims['azp'] ?? null) !== $clientId)) {
            throw new RuntimeException('Google ID token audience is invalid.');
        }

        if (! is_int($claims['exp'] ?? null) || $claims['exp'] <= now()->timestamp) {
            throw new RuntimeException('Google ID token has expired.');
        }

        if (! is_int($claims['iat'] ?? null) || $claims['iat'] > now()->addMinutes(5)->timestamp) {
            throw new RuntimeException('Google ID token issue time is invalid.');
        }

        if (! is_string($claims['sub'] ?? null) || $claims['sub'] === '') {
            throw new RuntimeException('Google ID token subject is invalid.');
        }

        if ($expectedNonce !== null && (! is_string($claims['nonce'] ?? null) || ! hash_equals($expectedNonce, $claims['nonce']))) {
            throw new RuntimeException('Google ID token nonce is invalid.');
        }

        if ($expectedHostedDomain !== null && (! is_string($claims['hd'] ?? null) || Str::lower($claims['hd']) !== $expectedHostedDomain)) {
            throw new RuntimeException('Google ID token hosted domain is invalid.');
        }
    }
}
