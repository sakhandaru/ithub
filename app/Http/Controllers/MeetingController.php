<?php

namespace App\Http\Controllers;

use App\Actions\Activity\RecordActivity;
use App\Http\Requests\StoreMeetingRequest;
use App\Models\Meeting;
use App\Models\Project;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MeetingController extends Controller
{
    public function create(Request $request): Response
    {
        abort_unless($request->user()->canMutate(), 403);
        $workspace = $request->user()->activeWorkspace;

        return Inertia::render('meetings/Editor', [
            'meeting' => null,
            'canManageContext' => true,
            'units' => $workspace?->units()->whereHas('memberships', fn ($query) => $query->whereBelongsTo($request->user()))->get(['id', 'name']) ?? [],
            'people' => $workspace?->members()->orderBy('name')->get(['users.id', 'users.name', 'users.avatar']) ?? [],
            'projects' => Project::query()->visibleTo($request->user())->where('workspace_id', $workspace?->id)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function index(Request $request): Response
    {
        $meetings = Meeting::query()->with(['creator:id,name', 'units:id,name', 'project:id,name,identifier'])
            ->where(function ($query) use ($request): void {
                $user = $request->user();
                $query->where('created_by_id', $user->id)->orWhereHas('participants', fn ($q) => $q->whereKey($user->id))
                    ->orWhereHas('units.memberships', fn ($q) => $q->whereBelongsTo($user));
                if ($user->isAdmin()) {
                    $query->orWhere('workspace_id', $user->active_workspace_id);
                }
            })->latest('held_at')->latest()->paginate(20);

        return Inertia::render('meetings/Index', ['meetings' => $meetings->through(fn (Meeting $meeting): array => [
            'id' => $meeting->id, 'title' => $meeting->title, 'held_at' => $meeting->held_at?->toIso8601String(),
            'status' => $meeting->status, 'creator' => $meeting->creator?->name,
            'units' => $meeting->units->pluck('name'), 'project' => $meeting->project?->identifier,
        ])]);
    }

    public function show(Meeting $meeting): Response
    {
        Gate::authorize('view', $meeting);
        $workspace = $meeting->workspace;

        if (request()->user()->can('update', $meeting)) {
            return Inertia::render('meetings/Editor', ['meeting' => $meeting->load(['units:id,name', 'participants:id,name', 'actionItems.assignee:id,name', 'project:id,name,identifier']), 'canManageContext' => $meeting->created_by_id === request()->user()->id, 'units' => $workspace->units()->get(['id', 'name']), 'people' => $workspace->members()->orderBy('name')->get(['users.id', 'users.name', 'users.avatar']), 'projects' => Project::query()->visibleTo(request()->user())->where('workspace_id', $workspace->id)->orderBy('name')->get(['id', 'name'])]);
        }

        return Inertia::render('meetings/Show', ['meeting' => $meeting->load(['units:id,name', 'participants:id,name', 'actionItems.assignee:id,name', 'project:id,name,identifier']), 'canEdit' => false]);
    }

    public function store(StoreMeetingRequest $request, RecordActivity $activity): RedirectResponse
    {
        $data = $request->validated();
        $project = isset($data['project_id']) ? Project::findOrFail($data['project_id']) : null;
        abort_if($project && ! $request->user()->can('view', $project), 403);
        $units = Unit::query()->whereIn('id', $data['unit_ids'] ?? [])->where('workspace_id', $request->user()->active_workspace_id)->get();
        abort_if($units->count() !== count($data['unit_ids'] ?? []), 403);
        abort_if(isset($data['project_id']) && $project->workspace_id !== $request->user()->active_workspace_id, 403);
        $people = User::query()->whereIn('id', $data['participant_ids'] ?? [])->whereHas('workspaceMemberships', fn ($q) => $q->where('workspace_id', $request->user()->active_workspace_id))->count();
        abort_if($people !== count($data['participant_ids'] ?? []), 403);
        abort_if($units->contains(fn ($unit) => ! $unit->memberships()->whereBelongsTo($request->user())->exists()) && ! $request->user()->isAdmin(), 403);
        $meeting = Meeting::create([...collect($data)->except(['unit_ids', 'participant_ids', 'action_items'])->all(), 'workspace_id' => $project?->workspace_id ?? $units->first()?->workspace_id ?? $request->user()->active_workspace_id, 'created_by_id' => $request->user()->id]);
        $meeting->units()->sync($units->modelKeys());
        $meeting->participants()->syncWithoutDetaching(array_unique([...($data['participant_ids'] ?? []), $request->user()->id]));
        foreach ($data['action_items'] ?? [] as $item) {
            if (filled($item['description'] ?? null)) {
                $meeting->actionItems()->create($item);
            }
        }
        if ($meeting->workspace) {
            $activity->handle($meeting, 'meeting.created', $request->user(), $meeting->workspace, 'Notulen meeting dibuat.');
        }

        return to_route('meetings.show', $meeting);
    }

    public function update(StoreMeetingRequest $request, Meeting $meeting, RecordActivity $activity): RedirectResponse
    {
        Gate::authorize('update', $meeting);
        $data = $request->validated();
        $meeting->update(collect($data)->except(['unit_ids', 'participant_ids', 'action_items', 'project_id'])->all());
        if ($meeting->created_by_id === $request->user()->id) {
            if ($request->has('unit_ids_present')) {
                $unitIds = $data['unit_ids'] ?? [];
                abort_if(Unit::query()->whereIn('id', $unitIds)->where('workspace_id', $meeting->workspace_id)->count() !== count($unitIds), 403);
                $meeting->units()->sync($unitIds);
            }
            if ($request->has('participant_ids_present')) {
                $participantIds = $data['participant_ids'] ?? [];
                abort_if(User::query()->whereIn('id', $participantIds)->whereHas('workspaceMemberships', fn ($query) => $query->where('workspace_id', $meeting->workspace_id))->count() !== count($participantIds), 403);
                $meeting->participants()->sync(array_unique([...$participantIds, $meeting->created_by_id]));
            }
            if (array_key_exists('project_id', $data)) {
                $project = $data['project_id'] ? Project::findOrFail($data['project_id']) : null;
                abort_if($project && ($project->workspace_id !== $meeting->workspace_id || ! $request->user()->can('view', $project)), 403);
                $meeting->update(['project_id' => $project?->id]);
            }
        }
        if (array_key_exists('action_items', $data)) {
            foreach ($data['action_items'] as $item) {
                if (filled($item['description'] ?? null)) {
                    if (isset($item['id'])) {
                        $meeting->actionItems()->whereKey($item['id'])->firstOrFail()->update(collect($item)->except('id')->all());
                    } else {
                        $meeting->actionItems()->create($item);
                    }
                }
            }
        }
        $activity->handle($meeting, 'meeting.updated', $request->user(), $meeting->workspace, 'Notulen meeting diperbarui.');

        return back();
    }
}
