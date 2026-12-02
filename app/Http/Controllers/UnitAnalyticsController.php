<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\CapacityProfile;
use App\Models\DailyPlanItem;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskBlocker;
use App\Models\TaskStatusEvent;
use App\Models\UnitLead;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UnitAnalyticsController extends Controller
{
    public function __invoke(Request $request, Workspace $workspace): Response
    {
        Gate::authorize('view', $workspace);

        $period = (int) $request->integer('period', 30);
        $period = in_array($period, [7, 30, 90], true) ? $period : 30;
        $requestedProjectId = $request->string('project')->toString();
        $unit = $request->user()->activeUnit()->whereBelongsTo($workspace)->first();
        abort_unless($request->user()->isAdmin() || ($unit && UnitLead::query()->where('unit_id', $unit->id)->where('user_id', $request->user()->id)->exists()), 403);
        $visibleProjectsQuery = $unit
            ? $unit->projects()->visibleTo($request->user())->whereNull('archived_at')
            : Project::query()->whereRaw('1 = 0');
        $projectOptions = (clone $visibleProjectsQuery)->orderBy('name')->get(['id', 'name', 'identifier']);
        $projectId = $projectOptions->contains('id', $requestedProjectId) ? $requestedProjectId : '';
        $projects = (clone $visibleProjectsQuery)
            ->when($projectId !== '', fn ($query) => $query->whereKey($projectId))
            ->withCount([
                'tasks',
                'tasks as active_tasks_count' => fn ($query) => $query->whereNotIn('status', [TaskStatus::Done->value, TaskStatus::Canceled->value]),
                'tasks as done_tasks_count' => fn ($query) => $query->where('status', TaskStatus::Done->value),
                'tasks as overdue_tasks_count' => fn ($query) => $query
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '<', now())
                    ->whereNotIn('status', [TaskStatus::Done->value, TaskStatus::Canceled->value]),
                'tasks as blocked_tasks_count' => fn ($query) => $query->where('status', TaskStatus::Blocked->value),
                'tasks as without_assignee_count' => fn ($query) => $query
                    ->whereNull('assignee_id')
                    ->whereNotIn('status', [TaskStatus::Done->value, TaskStatus::Canceled->value]),
            ])
            ->orderBy('name')
            ->get();
        $projectIds = $projects->modelKeys();
        $tasksQuery = Task::query()->whereIn('project_id', $projectIds);
        $now = CarbonImmutable::now($workspace->timezone);
        $periodStart = $now->startOfDay()->subDays($period - 1);
        $activeStatuses = [TaskStatus::Done->value, TaskStatus::Canceled->value];
        $taskStats = (clone $tasksQuery)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status NOT IN (?, ?) THEN 1 ELSE 0 END) as active_tasks', $activeStatuses)
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as done_tasks', [TaskStatus::Done->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as blocked_tasks', [TaskStatus::Blocked->value])
            ->selectRaw('SUM(CASE WHEN assignee_id IS NULL AND status NOT IN (?, ?) THEN 1 ELSE 0 END) as without_assignee', $activeStatuses)
            ->selectRaw('SUM(CASE WHEN due_date IS NOT NULL AND due_date < ? AND status NOT IN (?, ?) THEN 1 ELSE 0 END) as overdue_tasks', [$now->toDateString(), ...$activeStatuses])
            ->first();
        $statusCountsRaw = (clone $tasksQuery)
            ->select('status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $statusCounts = collect(TaskStatus::cases())->mapWithKeys(fn (TaskStatus $status): array => [
            $status->value => [
                'label' => $status->label(),
                'count' => (int) $statusCountsRaw->get($status->value, 0),
            ],
        ])->filter(fn (array $item): bool => $item['count'] > 0);
        $dateFunction = DB::connection()->getDriverName() === 'sqlite' ? 'date(%s)' : 'DATE(%s)';
        $createdByDate = (clone $tasksQuery)
            ->whereBetween('created_at', [$periodStart, $now])
            ->selectRaw(sprintf($dateFunction, 'created_at').' as event_date')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('event_date')
            ->pluck('aggregate', 'event_date');
        $completedByDate = (clone $tasksQuery)
            ->whereBetween('completed_at', [$periodStart, $now])
            ->selectRaw(sprintf($dateFunction, 'completed_at').' as event_date')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('event_date')
            ->pluck('aggregate', 'event_date');
        $trend = collect(range(0, $period - 1))->map(function (int $offset) use ($periodStart, $createdByDate, $completedByDate): array {
            $date = $periodStart->addDays($offset);
            $dateKey = $date->toDateString();

            return [
                'date' => $dateKey,
                'label' => $date->format('d M'),
                'created' => (int) $createdByDate->get($dateKey, 0),
                'completed' => (int) $completedByDate->get($dateKey, 0),
            ];
        })->values();
        $activities = ActivityLog::query()
            ->whereBelongsTo($workspace)
            ->where(function ($query) use ($projects, $projectIds): void {
                $query
                    ->where(function ($subjectQuery) use ($projects): void {
                        $subjectQuery->where('subject_type', 'project')->whereIn('subject_id', $projects->pluck('id'));
                    })
                    ->orWhere(function ($subjectQuery) use ($projectIds): void {
                        $subjectQuery->where('subject_type', 'task')->whereIn('subject_id', Task::query()->whereIn('project_id', $projectIds)->select('id'));
                    });
            })
            ->with('actor:id,name')
            ->latest('created_at')
            ->limit(8)
            ->get();
        $taskIds = (clone $tasksQuery)->select('id');
        $statusEventCount = TaskStatusEvent::query()->whereIn('task_id', $taskIds)->distinct('task_id')->count('task_id');
        $relevantEventCount = (clone $tasksQuery)->where(function ($query): void {
            $query->whereHas('statusEvents')->orWhereNotNull('completed_at');
        })->count();
        $eventDates = TaskStatusEvent::query()
            ->whereIn('task_id', $taskIds)
            ->selectRaw(sprintf($dateFunction, 'created_at').' as event_date')
            ->groupBy('event_date')
            ->pluck('event_date')
            ->merge((clone $tasksQuery)->whereNotNull('completed_at')->selectRaw(sprintf($dateFunction, 'completed_at').' as event_date')->groupBy('event_date')->pluck('event_date'));
        $eventWeeks = $eventDates->map(fn ($date): string => CarbonImmutable::parse($date)->startOfWeek()->toDateString())->unique()->count();
        $totalTasks = (int) ($taskStats?->total ?? 0);
        $effortCoverage = $totalTasks > 0 ? (int) round(((clone $tasksQuery)->whereNotNull('effort')->count() / $totalTasks) * 100) : 0;
        $statusEventCoverage = $totalTasks > 0 ? (int) round(($statusEventCount / $totalTasks) * 100) : 0;
        $insightReady = $eventWeeks >= 4 && $relevantEventCount >= 30 && $effortCoverage >= 70 && $statusEventCoverage >= 80;
        $memberIds = $unit?->members()->pluck('users.id') ?? collect();
        $weekStart = $now->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
        $capacities = CapacityProfile::query()->whereIn('user_id', $memberIds)->whereDate('week_start', $weekStart)->get()->keyBy('user_id');
        $effortPoints = "CASE tasks.effort WHEN 'xs' THEN 1 WHEN 's' THEN 2 WHEN 'm' THEN 3 WHEN 'l' THEN 5 WHEN 'xl' THEN 8 ELSE 0 END";
        $memberStats = (clone $tasksQuery)
            ->whereIn('assignee_id', $memberIds)
            ->select('assignee_id')
            ->selectRaw('COUNT(*) as task_count')
            ->selectRaw('SUM(CASE WHEN status NOT IN (?, ?) THEN 1 ELSE 0 END) as active_tasks', $activeStatuses)
            ->selectRaw('SUM(CASE WHEN due_date IS NOT NULL AND due_date < ? AND status NOT IN (?, ?) THEN 1 ELSE 0 END) as overdue_tasks', [$now->toDateString(), ...$activeStatuses])
            ->selectRaw("SUM($effortPoints) as active_points")
            ->selectRaw('SUM(CASE WHEN effort IS NULL THEN 1 ELSE 0 END) as missing_effort')
            ->groupBy('assignee_id')
            ->get()
            ->keyBy('assignee_id');
        $blockerStats = TaskBlocker::query()
            ->join('tasks', 'tasks.id', '=', 'task_blockers.task_id')
            ->whereIn('tasks.project_id', $projectIds)
            ->whereIn('tasks.assignee_id', $memberIds)
            ->where('task_blockers.status', 'active')
            ->select('tasks.assignee_id')
            ->selectRaw('COUNT(*) as active_blockers')
            ->groupBy('tasks.assignee_id')
            ->pluck('active_blockers', 'assignee_id');
        $plannedStats = DailyPlanItem::query()
            ->join('daily_plans', 'daily_plans.id', '=', 'daily_plan_items.daily_plan_id')
            ->join('tasks', 'tasks.id', '=', 'daily_plan_items.task_id')
            ->whereIn('tasks.project_id', $projectIds)
            ->whereIn('tasks.assignee_id', $memberIds)
            ->whereBetween('daily_plans.plan_date', [$weekStart, $now->copy()->startOfWeek()->addDays(6)->toDateString()])
            ->where('daily_plan_items.state', '!=', 'removed')
            ->select('tasks.assignee_id')
            ->selectRaw("SUM($effortPoints) as planned_points")
            ->groupBy('tasks.assignee_id')
            ->pluck('planned_points', 'assignee_id');
        $teamAttention = $unit?->members()->orderBy('name')->get(['users.id', 'users.name'])->map(function ($member) use ($memberStats, $blockerStats, $plannedStats, $capacities): array {
            $stats = $memberStats->get($member->id);
            $capacity = $capacities->get($member->id);
            $plannedPoints = (int) $plannedStats->get($member->id, 0);
            $activePoints = (int) ($stats?->active_points ?? 0);

            return [
                'id' => $member->id,
                'name' => $member->name,
                'active_tasks' => (int) ($stats?->active_tasks ?? 0),
                'overdue_tasks' => (int) ($stats?->overdue_tasks ?? 0),
                'active_blockers' => (int) $blockerStats->get($member->id, 0),
                'planned_points' => $plannedPoints,
                'active_points' => $activePoints,
                'capacity_points' => $capacity?->points,
                'workload_data_complete' => $capacity !== null && (int) ($stats?->missing_effort ?? 0) === 0,
            ];
        })->values() ?? collect();
        $coordinationSignals = [
            'members_needing_support' => $teamAttention->filter(fn (array $member): bool => $member['overdue_tasks'] > 0 || $member['active_blockers'] > 0)->count(),
            'members_over_capacity' => $teamAttention->filter(fn (array $member): bool => $member['workload_data_complete'] && $member['capacity_points'] !== null && $member['planned_points'] > $member['capacity_points'])->count(),
            'blocked_tasks' => (int) ($taskStats?->blocked_tasks ?? 0),
            'overdue_tasks' => (int) ($taskStats?->overdue_tasks ?? 0),
        ];

        return Inertia::render('unit/Analytics', [
            'workspace' => $workspace->only(['id', 'name', 'timezone']),
            'unit' => $unit?->only(['id', 'name']),
            'filters' => ['period' => $period, 'project' => $projectId],
            'projectOptions' => $projectOptions->values(),
            'stats' => [
                'projects' => $projects->count(),
                'tasks' => $totalTasks,
                'active_tasks' => (int) ($taskStats?->active_tasks ?? 0),
                'done_tasks' => (int) ($taskStats?->done_tasks ?? 0),
                'completion_rate' => $totalTasks > 0 ? (int) round(((int) ($taskStats?->done_tasks ?? 0) / $totalTasks) * 100) : 0,
                'overdue_tasks' => (int) ($taskStats?->overdue_tasks ?? 0),
                'blocked_tasks' => (int) ($taskStats?->blocked_tasks ?? 0),
                'without_assignee' => (int) ($taskStats?->without_assignee ?? 0),
            ],
            'statusCounts' => $statusCounts,
            'trend' => $insightReady ? $trend : collect(),
            'insightReady' => $insightReady,
            'dataQuality' => ['weeks' => $eventWeeks, 'relevant_events' => $relevantEventCount, 'effort_coverage' => $effortCoverage, 'status_event_coverage' => $statusEventCoverage],
            'projects' => $projects->map(fn (Project $project): array => [
                'id' => $project->id,
                'name' => $project->name,
                'identifier' => $project->identifier,
                'tasks' => $project->tasks_count,
                'done_tasks' => $project->done_tasks_count,
                'active_tasks' => $project->active_tasks_count,
                'overdue_tasks' => $project->overdue_tasks_count,
                'blocked_tasks' => $project->blocked_tasks_count,
                'without_assignee' => $project->without_assignee_count,
            ])->values(),
            'activities' => $activities->map(fn (ActivityLog $activity): array => [
                'id' => $activity->id,
                'action' => $activity->action,
                'description' => $activity->description,
                'created_at' => $activity->created_at->toIso8601String(),
                'actor' => $activity->actor?->only(['id', 'name']),
            ])->values(),
            'teamAttention' => $teamAttention,
            'coordinationSignals' => $coordinationSignals,
        ]);
    }
}
