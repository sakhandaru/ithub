<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceActivityController extends Controller
{
    public function __invoke(Request $request, Workspace $workspace): Response
    {
        Gate::authorize('view', $workspace);
        $perPage = $request->integer('per_page', 10);
        if (! in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $activityPage = ActivityLog::query()
            ->whereBelongsTo($workspace)
            ->with(['actor:id,name,avatar', 'subject'])
            ->latest('created_at')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('workspace/Activity', [
            'workspace' => $workspace->only(['id', 'name', 'timezone']),
            'activities' => $activityPage->getCollection()
                ->map(fn (ActivityLog $activity): array => [
                    'id' => $activity->id,
                    'action' => $activity->action,
                    'created_at' => $activity->created_at->toIso8601String(),
                    'actor' => $activity->actor?->only(['id', 'name', 'avatar']),
                    'entity' => $activity->entityData($workspace),
                    'ip_address' => $activity->ip_address,
                ])->values(),
            'activityPagination' => [
                'current_page' => $activityPage->currentPage(),
                'last_page' => $activityPage->lastPage(),
                'total' => $activityPage->total(),
                'from' => $activityPage->firstItem(),
                'to' => $activityPage->lastItem(),
                'previous_url' => $activityPage->previousPageUrl(),
                'next_url' => $activityPage->nextPageUrl(),
                'per_page' => $activityPage->perPage(),
            ],
        ]);
    }
}
