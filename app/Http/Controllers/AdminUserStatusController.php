<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditLog;
use App\Enums\WorkspaceRole;
use App\Http\Requests\UpdateAdminUserStatusRequest;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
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

        $workspace = $isActive ? Workspace::query()->oldest('created_at')->first() : null;

        if ($isActive && $workspace === null) {
            throw ValidationException::withMessages(['is_active' => 'Belum ada Workspace utama untuk user ini.']);
        }

        $before = ['is_active' => $user->is_active];
        DB::transaction(function () use ($isActive, $request, $recordAuditLog, $user, $workspace, $before): void {
            $user->update(['is_active' => $isActive]);

            if ($isActive && $workspace !== null) {
                $membership = $workspace->memberships()->firstOrCreate(
                    ['user_id' => $user->getKey()],
                    [
                        'role' => WorkspaceRole::Member,
                        'invited_by_id' => $request->user()->getKey(),
                        'joined_at' => now(),
                    ],
                );

                if ($membership->wasRecentlyCreated) {
                    $recordAuditLog->handle(
                        auditable: $membership,
                        action: 'workspace.member.added',
                        actor: $request->user(),
                        workspace: $workspace,
                        after: ['user_id' => $user->getKey(), 'role' => WorkspaceRole::Member->value],
                    );
                }
            }

            $recordAuditLog->handle(
                auditable: $user,
                action: $isActive ? 'user.activated' : 'user.deactivated',
                actor: $request->user(),
                workspace: $workspace,
                before: $before,
                after: ['is_active' => $isActive],
            );
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => $isActive ? 'User diaktifkan dan ditambahkan ke Workspace utama.' : 'User dinonaktifkan.']);

        return back();
    }
}
