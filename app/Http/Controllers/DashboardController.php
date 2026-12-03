<?php

namespace App\Http\Controllers;

use App\Actions\Workspaces\SetActiveWorkspace;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\DailyPlan;
use App\Models\Project;
use App\Models\Task;
use App\Models\Unit;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, SetActiveWorkspace $setActiveWorkspace): Response|RedirectResponse
    {
        $user = $request->user();
        if (! $user->unitMemberships()->exists()) {
            return to_route('units.create');
        }

        $units = $user->unitMemberships()->with('unit.workspace')->get()->pluck('unit')->filter();
        $workspace = $units->first()?->workspace ?? Workspace::query()
            ->visibleTo($user)
            ->whereKey($user->active_workspace_id)
            ->first() ?? Workspace::query()->visibleTo($user)->orderBy('name')->first();

        if (! $workspace) {
            return to_route('workspaces.create');
        }

        if ($user->active_workspace_id !== $workspace->getKey()) {
            $setActiveWorkspace->handle($user, $workspace);
        }

        return $this->renderDashboard($request, $units, $workspace, 'global', route('dashboard'));
    }

    public function unit(Request $request, Unit $unit): Response
    {
        Gate::authorize('view', $unit);

        return $this->renderDashboard($request, collect([$unit->load('workspace')]), $unit->workspace, 'unit', route('units.dashboard', $unit));
    }

    /**
     * @param  Collection<int, Unit>  $units
     */
    private function renderDashboard(Request $request, Collection $units, Workspace $workspace, string $scope, string $dashboardUrl): Response
    {
        $user = $request->user();
        $now = CarbonImmutable::now($workspace->timezone);
        $projects = Project::query()
            ->whereIn('unit_id', $units->pluck('id'))
            ->visibleTo($user)
            ->whereNull('archived_at')
            ->withCount([
                'tasks',
                'tasks as active_tasks_count' => fn ($query) => $query->whereNotIn('status', [TaskStatus::Done->value, TaskStatus::Canceled->value]),
                'tasks as done_tasks_count' => fn ($query) => $query->where('status', TaskStatus::Done->value),
                'tasks as overdue_tasks_count' => fn ($query) => $query
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '<', $now->toDateString())
                    ->whereNotIn('status', [TaskStatus::Done->value, TaskStatus::Canceled->value]),
                'tasks as blocked_tasks_count' => fn ($query) => $query->where('status', TaskStatus::Blocked->value),
            ])
            ->with(['unit:id,name', 'workspace:id,name'])
            ->get();
        $projectIds = $projects->modelKeys();
        $activeStatuses = [TaskStatus::Done->value, TaskStatus::Canceled->value];
        $taskStats = Task::query()
            ->whereIn('project_id', $projectIds)
            ->selectRaw('COUNT(*) as active')
            ->selectRaw('SUM(CASE WHEN assignee_id = ? AND status NOT IN (?, ?) THEN 1 ELSE 0 END) as my_tasks', [$user->getKey(), ...$activeStatuses])
            ->selectRaw('SUM(CASE WHEN due_date IS NOT NULL AND due_date < ? AND status NOT IN (?, ?) THEN 1 ELSE 0 END) as overdue', [$now->toDateString(), ...$activeStatuses])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as blocked', [TaskStatus::Blocked->value])
            ->selectRaw('SUM(CASE WHEN assignee_id IS NULL THEN 1 ELSE 0 END) as unassigned')
            ->whereNotIn('status', $activeStatuses)
            ->first();
        $activeTaskQuery = Task::query()
            ->whereIn('project_id', $projectIds)
            ->whereNotIn('status', $activeStatuses)
            ->with(['project:id,workspace_id,name,identifier', 'assignee:id,name'])
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->orderByDesc('created_at');
        $myTasks = (clone $activeTaskQuery)->where('assignee_id', $user->getKey())->limit(30)->get();
        $overdue = (clone $activeTaskQuery)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $now->toDateString())
            ->limit(30)
            ->get();
        $blocked = (clone $activeTaskQuery)->where('status', TaskStatus::Blocked->value)->limit(30)->get();
        $unassigned = (clone $activeTaskQuery)->whereNull('assignee_id')->limit(30)->get();
        $assigneeTasks = collect();
        if ($scope === 'unit' && $request->string('focus')->toString() === 'assignee' && $request->integer('assignee_id') > 0) {
            $assigneeTasks = (clone $activeTaskQuery)
                ->where('assignee_id', $request->integer('assignee_id'))
                ->limit(30)
                ->get();
        }
        $triageTasks = $scope === 'unit'
            ? Task::query()
                ->whereIn('project_id', $projectIds)
                ->whereNotIn('status', $activeStatuses)
                ->where(function ($query) use ($now): void {
                    $query->where('status', TaskStatus::Blocked->value)
                        ->orWhere(function ($overdueQuery) use ($now): void {
                            $overdueQuery->whereNotNull('due_date')
                                ->whereDate('due_date', '<', $now->toDateString());
                        });
                })
                ->with(['project:id,workspace_id,name,identifier', 'assignee:id,name'])
                ->orderByRaw('CASE WHEN due_date IS NOT NULL AND due_date < ? THEN 0 ELSE 1 END', [$now->toDateString()])
                ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 WHEN 'low' THEN 3 ELSE 4 END")
                ->orderByRaw('due_date is null')
                ->orderBy('due_date')
                ->limit(30)
                ->get()
            : collect();
        $focus = $request->string('focus')->toString();
        $validFocuses = $scope === 'unit'
            ? ['overdue', 'blocked', 'unassigned', 'assignee', 'triage', 'projects_at_risk']
            : ['my_tasks', 'overdue', 'blocked'];
        $focus = in_array($focus, $validFocuses, true) ? $focus : null;
        $focusTasks = match ($focus) {
            'my_tasks' => $myTasks,
            'overdue' => $overdue,
            'blocked' => $blocked,
            'unassigned' => $unassigned,
            'assignee' => $assigneeTasks,
            'triage' => $triageTasks,
            default => collect(),
        };
        $today = $now->toDateString();
        $dailyPlan = $scope === 'global'
            ? DailyPlan::query()
                ->whereBelongsTo($user)
                ->whereDate('plan_date', $today)
                ->with(['items.task.project:id,unit_id,workspace_id,name,identifier', 'items.task.assignee:id,name'])
                ->first()
            : null;
        $planItems = $dailyPlan?->items
            ->filter(fn ($item): bool => $item->task !== null && ($scope === 'global' || $item->task->project->unit_id === $units->first()?->id))
            ->map(fn ($item): array => [
                'id' => $item->id,
                'task_id' => $item->task->id,
                'identifier' => $item->task->identifier,
                'title' => $item->task->title,
                'status' => $item->task->status->value,
                'status_label' => $item->task->status->label(),
                'assignee' => $item->task->assignee?->only(['id', 'name']),
                'due_date' => $item->task->due_date?->toDateString(),
                'project_id' => $item->task->project_id,
                'project_name' => $item->task->project->name,
                'project_identifier' => $item->task->project->identifier,
                'workspace_id' => $item->task->project->workspace_id,
                'category' => $item->category,
                'state' => $item->state,
                'position' => $item->position,
            ])->values() ?? collect();
        $plannedTaskIds = $planItems->pluck('task_id')->all();
        $recommendations = $scope === 'global' ? $this->recommendations($myTasks, $plannedTaskIds, $now) : collect();
        $activityQuery = ActivityLog::query()
            ->whereIn('workspace_id', $units->pluck('workspace_id'))
            ->with('actor:id,name')
            ->latest('created_at')
            ->limit(8);
        if ($scope === 'unit') {
            $activityQuery->where(function ($query) use ($projectIds): void {
                $query->where(function ($projectQuery) use ($projectIds): void {
                    $projectQuery->where('subject_type', Project::class)
                        ->whereIn('subject_id', $projectIds);
                })->orWhere(function ($taskQuery) use ($projectIds): void {
                    $taskQuery->where('subject_type', Task::class)
                        ->whereIn('subject_id', Task::query()->select('id')->whereIn('project_id', $projectIds));
                });
            });
        }
        $activities = $activityQuery->get();
        $workload = $scope === 'unit'
            ? Task::query()
                ->join('users', 'users.id', '=', 'tasks.assignee_id')
                ->whereIn('tasks.project_id', $projectIds)
                ->whereNotIn('tasks.status', $activeStatuses)
                ->select('tasks.assignee_id', 'users.name')
                ->selectRaw('COUNT(*) as active_tasks')
                ->selectRaw('SUM(CASE WHEN tasks.due_date IS NOT NULL AND tasks.due_date < ? THEN 1 ELSE 0 END) as overdue_tasks', [$now->toDateString()])
                ->selectRaw('SUM(CASE WHEN tasks.status = ? THEN 1 ELSE 0 END) as blocked_tasks', [TaskStatus::Blocked->value])
                ->groupBy('tasks.assignee_id', 'users.name')
                ->orderByDesc('active_tasks')
                ->orderByDesc('overdue_tasks')
                ->limit(8)
                ->get()
            : collect();
        $projectData = $projects->map(function (Project $project): array {
            return [
                'id' => $project->id,
                'workspace_id' => $project->workspace_id,
                'name' => $project->name,
                'identifier' => $project->identifier,
                'status' => $project->status,
                'unit' => $project->unit?->name,
                'tasks' => $project->tasks_count,
                'done_tasks' => $project->done_tasks_count,
                'active_tasks' => $project->active_tasks_count,
                'overdue_tasks' => $project->overdue_tasks_count,
                'blocked_tasks' => $project->blocked_tasks_count,
                'attention' => $project->overdue_tasks_count + ($project->blocked_tasks_count * 2),
                'target_date' => $project->target_date?->toDateString(),
            ];
        })->sortByDesc('attention')->values();

        return Inertia::render('Dashboard', [
            'scope' => $scope,
            'dashboardUrl' => $dashboardUrl,
            'workspace' => $workspace->only(['id', 'name', 'timezone']),
            'unit' => $scope === 'unit' ? $units->first()?->only(['id', 'name']) : null,
            'stats' => [
                'my_tasks' => (int) ($taskStats?->my_tasks ?? 0),
                'overdue' => (int) ($taskStats?->overdue ?? 0),
                'blocked' => (int) ($taskStats?->blocked ?? 0),
                'active' => (int) ($taskStats?->active ?? 0),
                'unassigned' => (int) ($taskStats?->unassigned ?? 0),
                'active_projects' => $scope === 'unit' ? $projects->where('status', 'active')->count() : 0,
                'attention_projects' => $scope === 'unit' ? $projectData->filter(fn (array $project): bool => $project['attention'] > 0)->count() : 0,
            ],
            'workload' => $workload->map(fn ($member): array => [
                'user_id' => (int) $member->assignee_id,
                'name' => $member->name,
                'active_tasks' => (int) $member->active_tasks,
                'overdue_tasks' => (int) $member->overdue_tasks,
                'blocked_tasks' => (int) $member->blocked_tasks,
            ])->values(),
            'projects' => $projectData,
            'focusProjects' => $focus === 'projects_at_risk' ? $projectData->filter(fn (array $project): bool => $project['attention'] > 0)->values() : collect(),
            'myTasks' => $myTasks->sortBy('due_date')->take(8)->map(fn ($task): array => ['id' => $task->id, 'identifier' => $task->identifier, 'title' => $task->title, 'workspace_id' => $task->project->workspace_id, 'project_id' => $task->project_id, 'project_name' => $task->project->name, 'project_identifier' => $task->project->identifier, 'status' => $task->status->value, 'due_date' => $task->due_date?->toDateString()])->values(),
            'overdueTasks' => $overdue->take(8)->map(fn ($task): array => ['id' => $task->id, 'identifier' => $task->identifier, 'title' => $task->title, 'workspace_id' => $task->project->workspace_id, 'project_id' => $task->project_id, 'project_name' => $task->project->name, 'project_identifier' => $task->project->identifier, 'due_date' => $task->due_date?->toDateString()])->values(),
            'blockedTasks' => $blocked->take(8)->map(fn ($task): array => ['id' => $task->id, 'identifier' => $task->identifier, 'title' => $task->title, 'workspace_id' => $task->project->workspace_id, 'project_id' => $task->project_id, 'project_name' => $task->project->name, 'project_identifier' => $task->project->identifier])->values(),
            'triageTasks' => $triageTasks->take(8)->map(fn (Task $task): array => [
                'id' => $task->id,
                'identifier' => $task->identifier,
                'title' => $task->title,
                'workspace_id' => $task->project->workspace_id,
                'project_id' => $task->project_id,
                'project_name' => $task->project->name,
                'project_identifier' => $task->project->identifier,
                'status' => $task->status->value,
                'status_label' => $task->status->label(),
                'assignee' => $task->assignee?->only(['id', 'name']),
                'priority' => $task->priority?->value,
                'due_date' => $task->due_date?->toDateString(),
            ])->values(),
            'focus' => $focus,
            'focusTasks' => $focusTasks->take(30)->map(fn (Task $task): array => ['id' => $task->id, 'identifier' => $task->identifier, 'title' => $task->title, 'workspace_id' => $task->project->workspace_id, 'project_id' => $task->project_id, 'project_name' => $task->project->name, 'project_identifier' => $task->project->identifier, 'status' => $task->status->value, 'status_label' => $task->status->label(), 'assignee' => $task->assignee?->only(['id', 'name']), 'due_date' => $task->due_date?->toDateString()])->values(),
            'planDate' => $today,
            'dailyPlan' => $planItems,
            'recommendations' => $recommendations,
            'activities' => $activities->map(fn (ActivityLog $activity): array => ['id' => $activity->id, 'action' => $activity->action, 'description' => $activity->description, 'created_at' => $activity->created_at->toIso8601String(), 'actor' => $activity->actor?->only(['id', 'name'])])->values(),
        ]);
    }

    /** @param Collection<int, Task> $tasks @param list<string> $plannedTaskIds @return Collection<int, array<string, mixed>> */
    private function recommendations(Collection $tasks, array $plannedTaskIds, CarbonImmutable $now): Collection
    {
        return $tasks
            ->reject(fn (Task $task): bool => in_array($task->id, $plannedTaskIds, true) || $task->status === TaskStatus::Blocked)
            ->map(function (Task $task) use ($now): array {
                $priority = $task->priority?->value;
                $reasons = [];
                if ($task->due_date?->lt($now->toDateString()) === true) {
                    $reasons[] = 'Deadline terlewat';
                } elseif ($task->due_date?->lte($now->addDays(3)->toDateString()) === true) {
                    $reasons[] = 'Deadline mendekat';
                }
                if ($priority === TaskPriority::Urgent->value) {
                    $reasons[] = 'Priority urgent';
                } elseif ($priority === TaskPriority::High->value) {
                    $reasons[] = 'Priority tinggi';
                }
                if ($task->updated_at?->lt($now->subDays(5)) === true) {
                    $reasons[] = 'Belum diperbarui 5 hari';
                }

                return [
                    'id' => $task->id,
                    'identifier' => $task->identifier,
                    'title' => $task->title,
                    'workspace_id' => $task->project->workspace_id,
                    'project_id' => $task->project_id,
                    'project_name' => $task->project->name,
                    'project_identifier' => $task->project->identifier,
                    'status' => $task->status->value,
                    'status_label' => $task->status->label(),
                    'due_date' => $task->due_date?->toDateString(),
                    'reasons' => array_slice($reasons !== [] ? $reasons : ['Task aktif Anda'], 0, 3),
                    '_priority' => match ($priority) {
                        TaskPriority::Urgent->value => 4,
                        TaskPriority::High->value => 3,
                        TaskPriority::Medium->value => 2,
                        default => 1,
                    },
                ];
            })
            ->sortByDesc(fn (array $item): array => [$item['_priority'], $item['due_date'] ?? '9999-12-31'])
            ->map(fn (array $item): array => collect($item)->except('_priority')->all())
            ->take(3)
            ->values();
    }
}
