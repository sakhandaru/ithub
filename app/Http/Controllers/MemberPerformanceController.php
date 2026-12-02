<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditLog;
use App\Models\Task;
use App\Models\UnitLead;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MemberPerformanceController extends Controller
{
    public function __invoke(Request $request, User $user, RecordAuditLog $recordAuditLog): Response
    {
        $actor = $request->user();
        $unitIds = $user->unitMemberships()->pluck('unit_id');
        $isManager = $user->managerRelationships()->where('manager_id', $actor->id)->whereDate('starts_at', '<=', now()->toDateString())->where(fn ($query) => $query->whereNull('ends_at')->orWhereDate('ends_at', '>=', now()->toDateString()))->exists();
        $isUnitLead = UnitLead::query()->where('user_id', $actor->id)->whereIn('unit_id', $unitIds)->exists();
        abort_unless($actor->is($user) || $actor->isAdmin() || $isManager || $isUnitLead, 403);
        if (! $actor->is($user)) {
            $recordAuditLog->handle(
                auditable: $user,
                action: 'performance.member_profile.viewed',
                actor: $actor,
                workspace: $user->activeWorkspace,
                after: ['member_id' => $user->id, 'scope' => $isManager ? 'manager' : ($isUnitLead ? 'unit_lead' : 'admin')],
            );
        }
        $canSeePrivate = $actor->is($user) || $actor->isAdmin() || $isManager;
        $tasks = Task::query()->where('assignee_id', $user->id)->visibleTo($actor)->with(['project:id,workspace_id,name,identifier', 'blockers'])->latest('updated_at')->limit(12)->get();

        return Inertia::render('MemberPerformance', [
            'member' => $user->only(['id', 'name', 'email']),
            'isSelf' => $actor->is($user),
            'tasks' => $tasks->map(fn (Task $task): array => ['id' => $task->id, 'identifier' => $task->identifier, 'title' => $task->title, 'status' => $task->status->value, 'project' => $task->project?->only(['id', 'workspace_id', 'name', 'identifier']), 'active_blocker' => $task->blockers->contains('status', 'active')])->values(),
        ]);
    }
}
