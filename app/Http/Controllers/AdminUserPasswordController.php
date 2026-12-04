<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditLog;
use App\Http\Requests\UpdateAdminUserPasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AdminUserPasswordController extends Controller
{
    public function __invoke(UpdateAdminUserPasswordRequest $request, User $user, RecordAuditLog $recordAuditLog): RedirectResponse
    {
        DB::transaction(function () use ($request, $user, $recordAuditLog): void {
            $user->forceFill(['password' => $request->validated('password')])->save();
            $recordAuditLog->handle(
                auditable: $user,
                action: 'user.password.updated',
                actor: $request->user(),
                workspace: null,
            );
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Password pengguna diperbarui.']);

        return back();
    }
}
