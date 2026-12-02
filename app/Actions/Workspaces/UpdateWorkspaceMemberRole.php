<?php

namespace App\Actions\Workspaces;

use App\Actions\Audit\RecordAuditLog;
use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\WorkspaceMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateWorkspaceMemberRole
{
    public function __construct(private RecordAuditLog $recordAuditLog) {}

    public function handle(User $actor, WorkspaceMembership $membership, WorkspaceRole $role): WorkspaceMembership
    {
        return DB::transaction(function () use ($actor, $membership, $role): WorkspaceMembership {
            $workspace = $membership->workspace;
            $membershipRole = WorkspaceRole::from((string) $membership->getRawOriginal('role'));

            $actorMembership = $workspace->memberships()
                ->whereBelongsTo($actor)
                ->first();
            $actorRole = $actorMembership ? WorkspaceRole::from((string) $actorMembership->getRawOriginal('role')) : null;

            if (! $actor->isAdmin() && ! ($actorRole?->canManageMembers() ?? false)) {
                throw ValidationException::withMessages(['role' => 'Hanya Admin Utama atau Admin Unit yang dapat mengelola anggota.']);
            }

            if ($membershipRole === WorkspaceRole::Owner && ! $actor->isAdmin() && $actorRole !== WorkspaceRole::Owner) {
                throw ValidationException::withMessages(['role' => 'Hanya Admin Utama yang dapat mengubah Admin Utama.']);
            }

            $before = ['role' => $membershipRole->value];
            if ($role === WorkspaceRole::Owner && ! $actor->isAdmin() && $actorRole !== WorkspaceRole::Owner) {
                throw ValidationException::withMessages(['role' => 'Hanya Admin Utama yang dapat memberikan role Admin Utama.']);
            }

            if ($membershipRole === WorkspaceRole::Owner && $role !== WorkspaceRole::Owner
                && $workspace->memberships()->where('role', WorkspaceRole::Owner->value)->count() === 1) {
                throw ValidationException::withMessages(['role' => 'Admin Utama terakhir tidak dapat diturunkan.']);
            }

            $membership->update(['role' => $role]);

            $this->recordAuditLog->handle(
                auditable: $membership,
                action: 'workspace.member.role_updated',
                actor: $actor,
                workspace: $workspace,
                before: $before,
                after: ['role' => $role->value],
            );

            return $membership;
        });
    }
}
