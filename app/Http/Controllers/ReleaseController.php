<?php

namespace App\Http\Controllers;

use App\Actions\Releases\UpdateRelease;
use App\Enums\ReleaseStatus;
use App\Enums\TaskStatus;
use App\Http\Requests\StoreReleaseRequest;
use App\Http\Requests\UpdateReleaseRequest;
use App\Models\Project;
use App\Models\Release;
use App\Models\Task;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReleaseController extends Controller
{
    public function index(Workspace $workspace, Project $project): Response
    {
        Gate::authorize('view', $project);

        return Inertia::render('projects/Releases', [
            'workspace' => $workspace->only(['id', 'name']),
            'project' => $project->only(['id', 'name', 'identifier', 'archived_at']) + ['archived' => $project->isArchived()],
            'releases' => $project->releases()->withCount(['tasks' => fn ($query) => $query
                ->orWhereHas('module', fn ($module) => $module->whereColumn('modules.release_id', 'releases.id'))
                ->orWhereHas('milestone', fn ($milestone) => $milestone->whereColumn('milestones.release_id', 'releases.id'))])->orderByDesc('target_date')->orderBy('name')->get()->map(fn (Release $release): array => [
                    'id' => $release->id, 'name' => $release->name, 'description' => $release->description,
                    'target_date' => $release->target_date?->format('Y-m-d'), 'status' => $release->status->value, 'tasks_count' => $release->tasks_count,
                ])->values(),
            'statuses' => collect(ReleaseStatus::cases())->map(fn (ReleaseStatus $status): array => ['value' => $status->value, 'label' => $status->label()])->values(),
            'canManage' => Gate::allows('update', $project),
        ]);
    }

    public function store(StoreReleaseRequest $request, Workspace $workspace, Project $project): RedirectResponse
    {
        $project->releases()->create($request->validated());

        return back()->with('toast', ['type' => 'success', 'message' => 'Rilis dibuat.']);
    }

    public function update(UpdateReleaseRequest $request, Workspace $workspace, Project $project, Release $release, UpdateRelease $updateRelease): RedirectResponse
    {
        abort_unless($release->project_id === $project->id, 404);

        $updateRelease->handle($request->user(), $release, $request->validated());

        return back()->with('toast', ['type' => 'success', 'message' => 'Rilis diperbarui.']);
    }

    public function show(Workspace $workspace, Project $project, Release $release): Response
    {
        Gate::authorize('view', $release);

        $tasks = $project->tasks()
            ->where(fn ($query) => $query->where('release_id', $release->id)
                ->orWhereHas('module', fn ($module) => $module->where('release_id', $release->id))
                ->orWhereHas('milestone', fn ($milestone) => $milestone->where('release_id', $release->id)))
            ->with(['assignee:id,name'])
            ->orderBy('status')
            ->orderBy('due_date')
            ->orderBy('identifier')
            ->get();
        $completedTasks = $tasks->whereIn('status', [TaskStatus::Done->value])->count();

        return Inertia::render('projects/ReleaseShow', [
            'workspace' => $workspace->only(['id', 'name']),
            'project' => $project->only(['id', 'name', 'identifier', 'archived_at']) + ['archived' => $project->isArchived()],
            'release' => [
                'id' => $release->id,
                'name' => $release->name,
                'description' => $release->description,
                'target_date' => $release->target_date?->format('Y-m-d'),
                'status' => $release->status->value,
                'tasks_count' => $tasks->count(),
                'completed_tasks_count' => $completedTasks,
            ],
            'statuses' => collect(ReleaseStatus::cases())->map(fn (ReleaseStatus $status): array => ['value' => $status->value, 'label' => $status->label()])->values(),
            'canManage' => Gate::allows('update', $release),
            'canCreateTask' => Gate::allows('create', [Task::class, $project]),
            'tasks' => $tasks->map(fn ($task): array => [
                'id' => $task->id,
                'identifier' => $task->identifier,
                'title' => $task->title,
                'status' => $task->status->value,
                'status_label' => $task->status->label(),
                'assignee' => $task->assignee?->only(['id', 'name']),
                'due_date' => $task->due_date?->format('Y-m-d'),
            ])->values(),
            'modules' => $release->modules()->withCount('tasks')->orderBy('name')->get(['id', 'name', 'description'])->map(fn ($module): array => [
                'id' => $module->id, 'name' => $module->name, 'description' => $module->description, 'tasks_count' => $module->tasks_count,
            ])->values(),
            'milestones' => $release->milestones()->withCount('tasks')->orderBy('target_date')->orderBy('name')->get(['id', 'name', 'target_date'])->map(fn ($milestone): array => [
                'id' => $milestone->id, 'name' => $milestone->name, 'target_date' => $milestone->target_date?->format('Y-m-d'), 'tasks_count' => $milestone->tasks_count,
            ])->values(),
            'availableModules' => $project->modules()
                ->where(fn ($query) => $query->whereNull('release_id')->orWhere('release_id', '!=', $release->id))
                ->with('release:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'description', 'release_id'])
                ->map(fn ($module): array => [
                    'id' => $module->id,
                    'name' => $module->name,
                    'description' => $module->description,
                    'release_name' => $module->release?->name,
                ])->values(),
            'availableMilestones' => $project->milestones()
                ->where(fn ($query) => $query->whereNull('release_id')->orWhere('release_id', '!=', $release->id))
                ->with('release:id,name')
                ->orderBy('target_date')
                ->orderBy('name')
                ->get(['id', 'name', 'target_date', 'release_id'])
                ->map(fn ($milestone): array => [
                    'id' => $milestone->id,
                    'name' => $milestone->name,
                    'target_date' => $milestone->target_date?->format('Y-m-d'),
                    'release_name' => $milestone->release?->name,
                ])->values(),
        ]);
    }
}
