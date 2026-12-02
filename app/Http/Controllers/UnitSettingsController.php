<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UnitSettingsController extends Controller
{
    public function __invoke(Request $request, Unit $unit): Response
    {
        Gate::authorize('view', $unit);
        $unit->load([
            'memberships.user:id,name,email,avatar',
            'leads.user:id,name,email,avatar',
            'defaultAssignee:id,name,email,avatar',
            'workspace.memberships.user:id,name,email,avatar',
        ])->loadCount(['projects']);

        $memberIds = $unit->memberships->pluck('user_id');

        return Inertia::render('units/Settings', [
            'unit' => [
                'id' => $unit->id,
                'name' => $unit->name,
                'workspace_id' => $unit->workspace_id,
                'projects_count' => $unit->projects_count,
                'description' => $unit->description,
                'archived_at' => $unit->archived_at?->toIso8601String(),
                'default_assignee_id' => $unit->default_assignee_id,
                'default_assignee' => $unit->defaultAssignee?->only(['id', 'name', 'email', 'avatar']),
                'default_status' => $unit->default_status,
                'default_priority' => $unit->default_priority,
                'default_view' => $unit->default_view,
            ],
            'members' => $unit->memberships->map(fn ($membership): array => [
                'id' => $membership->id,
                'user' => $membership->user->only(['id', 'name', 'email', 'avatar']),
            ])->values(),
            'leads' => $unit->leads->map(fn ($lead): array => ['id' => $lead->id, 'user' => $lead->user?->only(['id', 'name', 'email', 'avatar'])])->values(),
            'availableMembers' => $unit->workspace->memberships->reject(fn ($membership): bool => $memberIds->contains($membership->user_id))->map(fn ($membership): array => $membership->user->only(['id', 'name', 'email', 'avatar']))->values(),
            'canManage' => Gate::allows('update', $unit),
        ]);
    }
}
