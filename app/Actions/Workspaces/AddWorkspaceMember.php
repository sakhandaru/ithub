<?php

namespace App\Actions\Workspaces;

use App\Actions\Audit\RecordAuditLog;
use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AddWorkspaceMember
{
    public function __construct(private RecordAuditLog $recordAuditLog) {}

    public function handle(User $actor, Workspace $workspace, User $member, WorkspaceRole $role): WorkspaceMembership
    {
        $actorMembership = $workspace->memberships()
            ->whereBelongsTo($actor)
            ->first();
        $actorRole = $actorMembership ? WorkspaceRole::from((string) $actorMembership->getRawOriginal('role')) : null;

        if (! $actor->isAdmin() && ! ($actorRole?->canManageMembers() ?? false)) {
            throw ValidationException::withMessages(['role' => 'Hanya Admin Utama atau Admin Unit yang dapat mengelola anggota.']);
        }

        if ($role === WorkspaceRole::Owner && ! $actor->isAdmin() && $actorRole !== WorkspaceRole::Owner) {
            throw ValidationException::withMessages(['role' => 'Hanya Admin Utama yang dapat memberikan role Admin Utama.']);
        }

        return DB::transaction(function () use ($actor, $workspace, $member, $role): WorkspaceMembership {
            $membership = $workspace->memberships()->create([
                'user_id' => $member->getKey(),
                'role' => $role,
                'invited_by_id' => $actor->getKey(),
                'joined_at' => now(),
            ]);

            $this->recordAuditLog->handle(
                auditable: $membership,
                action: 'workspace.member.added',
                actor: $actor,
                workspace: $workspace,
                after: ['user_id' => $member->getKey(), 'role' => $role->value],
            );

            return $membership;
        });
    }
}
