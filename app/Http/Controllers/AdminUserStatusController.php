<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditLog;
use App\Http\Requests\UpdateAdminUserStatusRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AdminUserStatusController extends Controller
{
    public function __invoke(UpdateAdminUserStatusRequest $request, User $user, RecordAuditLog $recordAuditLog): RedirectResponse
    {
        $isActive = $request->boolean('is_active');

        if (! $isActive && $user->is($request->user())) {
            throw ValidationException::withMessages(['is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        if (! $isActive && $user->isAdmin() && User::query()->where('system_role', 'admin')->where('is_active', true)->count() === 1) {
            throw ValidationException::withMessages(['is_active' => 'Sistem harus memiliki minimal satu Admin aktif.']);
        }

        $before = ['is_active' => $user->is_active];
        $user->update(['is_active' => $isActive]);
        $recordAuditLog->handle(
            auditable: $user,
            action: $isActive ? 'user.activated' : 'user.deactivated',
            actor: $request->user(),
            workspace: null,
            before: $before,
            after: ['is_active' => $isActive],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => $isActive ? 'User diaktifkan.' : 'User dinonaktifkan.']);

        return back();
    }
}
