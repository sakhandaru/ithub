<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditLog;
use App\Http\Requests\UpdateAdminUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class AdminUserProfileController extends Controller
{
    public function __invoke(UpdateAdminUserRequest $request, User $user, RecordAuditLog $recordAuditLog): RedirectResponse
    {
        $before = ['name' => $user->name, 'email' => $user->email];
        $user->update($request->validated());
        $recordAuditLog->handle(
            auditable: $user,
            action: 'user.profile.updated',
            actor: $request->user(),
            workspace: null,
            before: $before,
            after: ['name' => $user->name, 'email' => $user->email],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Profil User diperbarui.']);

        return back();
    }
}
