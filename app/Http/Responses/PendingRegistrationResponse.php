<?php

namespace App\Http\Responses;

use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\RegisterResponse;

class PendingRegistrationResponse implements RegisterResponse
{
    public function __construct(private readonly StatefulGuard $guard) {}

    public function toResponse($request): RedirectResponse
    {
        $this->guard->logout();

        return to_route('login')->with('status', 'Pendaftaran berhasil. Akun menunggu persetujuan Admin.');
    }
}
