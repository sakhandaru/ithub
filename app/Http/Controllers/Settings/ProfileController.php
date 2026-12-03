<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $canAccessSecuritySettings = ! config('fortify.email_verification')
            || ! ($user instanceof MustVerifyEmail)
            || $user->hasVerifiedEmail();
        $canManagePasskeys = Features::canManagePasskeys();

        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => config('fortify.email_verification') && $user instanceof MustVerifyEmail,
            'usesGoogleLogin' => $user->google_id !== null,
            'canAccessSecuritySettings' => $canAccessSecuritySettings,
            'canManagePasskeys' => $canManagePasskeys,
            'passkeys' => $canManagePasskeys && $canAccessSecuritySettings
                ? $user->passkeys()
                    ->select(['id', 'name', 'credential', 'created_at', 'last_used_at'])
                    ->latest()
                    ->get()
                    ->map(fn ($passkey) => [
                        'id' => $passkey->id,
                        'name' => $passkey->name,
                        'authenticator' => $passkey->authenticator,
                        'created_at_diff' => $passkey->created_at->diffForHumans(),
                        'last_used_at_diff' => $passkey->last_used_at?->diffForHumans(),
                    ])
                    ->values()
                    ->all()
                : [],
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->except(['avatar']));

        if ($request->hasFile('avatar')) {
            $oldAvatar = $user->getRawOriginal('avatar');
            $path = $request->file('avatar')->store('avatars', 'public');

            if ($path === false) {
                throw ValidationException::withMessages(['avatar' => 'Foto profil gagal disimpan. Periksa kapasitas dan izin penyimpanan.']);
            }

            $user->avatar = $path;

            if ($oldAvatar) {
                $oldPath = parse_url($oldAvatar, PHP_URL_PATH) ?: $oldAvatar;
                $oldPath = preg_replace('#^/storage/#', '', $oldPath);

                if (str_starts_with($oldPath, 'avatars/')) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
