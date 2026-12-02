<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GoogleIdTokenVerifier;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleAuthenticationController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            return $this->failedLogin('Login Google belum dikonfigurasi oleh Admin.');
        }

        $state = Str::random(64);
        $nonce = Str::random(64);
        $request->session()->put('auth.google.state', $state);
        $request->session()->put('auth.google.nonce', $nonce);

        $allowedDomain = Str::lower(trim((string) config('services.google.allowed_domain')));

        $parameters = [
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'nonce' => $nonce,
            'prompt' => 'select_account',
        ];

        if ($allowedDomain !== '') {
            $parameters['hd'] = $allowedDomain;
        }

        $query = http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function callback(Request $request, GoogleIdTokenVerifier $idTokenVerifier): RedirectResponse
    {
        $expectedState = $request->session()->pull('auth.google.state');
        $expectedNonce = $request->session()->pull('auth.google.nonce');
        $state = $request->string('state')->toString();

        if (! is_string($expectedState) || ! is_string($expectedNonce) || $state === '' || ! hash_equals($expectedState, $state)) {
            return $this->failedLogin('Sesi login Google tidak valid atau sudah kedaluwarsa. Coba lagi.');
        }

        if ($request->filled('error')) {
            return $this->failedLogin('Login Google dibatalkan.');
        }

        $code = $request->string('code')->toString();

        if ($code === '') {
            return $this->failedLogin('Respons login Google tidak lengkap. Coba lagi.');
        }

        $allowedDomain = Str::lower(trim((string) config('services.google.allowed_domain')));

        try {
            $tokenResponse = Http::asForm()
                ->connectTimeout(3)
                ->timeout(10)
                ->post('https://oauth2.googleapis.com/token', [
                    'code' => $code,
                    'client_id' => config('services.google.client_id'),
                    'client_secret' => config('services.google.client_secret'),
                    'redirect_uri' => config('services.google.redirect'),
                    'grant_type' => 'authorization_code',
                ])
                ->throw()
                ->json();

            if (! is_array($tokenResponse) || ! is_string($tokenResponse['id_token'] ?? null) || $tokenResponse['id_token'] === '') {
                return $this->failedLogin('Token identitas Google tidak ditemukan. Coba lagi.');
            }

            $claims = $idTokenVerifier->verify(
                $tokenResponse['id_token'],
                (string) config('services.google.client_id'),
                $expectedNonce,
                $allowedDomain !== '' ? $allowedDomain : null,
            );
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            return $this->failedLogin('Login Google sedang tidak tersedia. Coba lagi nanti.');
        } catch (RuntimeException) {
            return $this->failedLogin('Akun Google tidak dapat diverifikasi.');
        }

        $googleId = (string) $claims['sub'];
        $email = is_string($claims['email'] ?? null) ? Str::lower(trim($claims['email'])) : '';

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ($claims['email_verified'] ?? false) !== true) {
            return $this->failedLogin('Akun Google tidak dapat diverifikasi.');
        }

        $user = User::query()->where('google_id', $googleId)->first();
        $emailUser = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user === null) {
            $user = $emailUser;
        }

        if ($user === null || ($user->google_id !== null && $user->google_id !== $googleId)) {
            return $this->failedLogin('Email Google ini belum diizinkan oleh Admin.');
        }

        if (! $user->is_active) {
            return $this->failedLogin('Akun ini sedang dinonaktifkan.');
        }

        $firstGoogleLogin = $user->google_id === null;
        $user->google_id = $googleId;
        $user->email_verified_at ??= now();

        if ($firstGoogleLogin) {
            if (is_string($claims['name'] ?? null) && trim($claims['name']) !== '') {
                $user->name = Str::limit(trim($claims['name']), 120, '');
            }

            $picture = is_string($claims['picture'] ?? null) ? $claims['picture'] : null;

            if ($picture !== null && filter_var($picture, FILTER_VALIDATE_URL)) {
                $user->avatar = $picture;
            }
        }

        $user->save();
        Auth::login($user);
        $request->session()->regenerate();

        return to_route('dashboard');
    }

    private function failedLogin(string $message): RedirectResponse
    {
        return to_route('login')->withErrors(['email' => $message]);
    }
}
