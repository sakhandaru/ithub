<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdminUserPermissionController extends Controller
{
    public function __invoke(Request $request, User $user, RecordAuditLog $recordAuditLog): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $data = $request->validate(['can_create_projects' => ['required', 'boolean']]);
        $allowed = (bool) $data['can_create_projects'];
        $previous = $user->can_create_projects;

        if ($previous !== $allowed) {
            $user->update(['can_create_projects' => $allowed]);
            $recordAuditLog->handle(
                auditable: $user,
                action: 'user.permissions.updated',
                actor: $request->user(),
                workspace: null,
                before: ['can_create_projects' => $previous],
                after: ['can_create_projects' => $allowed],
            );
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Izin pengguna diperbarui.']);

        return back();
    }
}
