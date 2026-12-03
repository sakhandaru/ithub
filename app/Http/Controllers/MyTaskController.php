<?php

namespace App\Http\Controllers;

use App\Actions\Tasks\TransitionTask;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\Unit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MyTaskController extends Controller
{
    public function global(Request $request): Response
    {
        $user = $request->user();
        $unit = null;
        $unitId = $request->string('unit')->toString();

        if ($unitId !== '') {
            $unit = Unit::query()->findOrFail($unitId);
            Gate::authorize('view', $unit);
        }

        $unitIds = $unit ? collect([$unit->id]) : $user->unitMemberships()->pluck('unit_id');

        $view = $request->string('view', 'all')->toString();
        $view = in_array($view, ['all', 'today', 'week', 'unscheduled', 'waiting', 'blocked', 'overdue', 'completed'], true) ? $view : 'all';

        return $this->render($user, $unitIds, $unit, $view, app(TransitionTask::class));
    }

    public function unit(Unit $unit): RedirectResponse
    {
        Gate::authorize('view', $unit);

        return to_route('my-tasks', ['unit' => $unit->id]);
    }

    /**
     * @param  Collection<int, string>  $unitIds
     */
    private function render(User $user, Collection $unitIds, ?Unit $unit, string $view, TransitionTask $transitionTask): Response
    {
        $projects = Project::query()
            ->visibleTo($user)
            ->whereIn('unit_id', $unitIds)
            ->whereNull('archived_at')
            ->with(['unit:id,name', 'workspace:id,name'])
            ->get(['id', 'workspace_id', 'unit_id', 'name', 'identifier']);

        $baseTaskQuery = Task::query()
            ->where('assignee_id', $user->id)
            ->whereIn('project_id', $projects->pluck('id'));

        $now = CarbonImmutable::now('Asia/Jakarta');
        $today = $now->toDateString();
        $weekStart = $now->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
        $weekEnd = $now->endOfWeek(CarbonImmutable::SUNDAY)->toDateString();
        $applyView = function ($query, string $requestedView) use ($today, $weekStart, $weekEnd): mixed {
            return match ($requestedView) {
                'today' => $query->whereHas('dailyPlanItems', fn ($planItemQuery) => $planItemQuery
                    ->where('state', '!=', 'removed')
                    ->whereHas('dailyPlan', fn ($dailyPlanQuery) => $dailyPlanQuery->whereDate('plan_date', $today))),
                'week' => $query->whereHas('dailyPlanItems', fn ($planItemQuery) => $planItemQuery
                    ->where('state', '!=', 'removed')
                    ->whereHas('dailyPlan', fn ($dailyPlanQuery) => $dailyPlanQuery->whereBetween('plan_date', [$weekStart, $weekEnd]))),
                'unscheduled' => $query->whereDoesntHave('dailyPlanItems', fn ($planItemQuery) => $planItemQuery
                    ->where('state', '!=', 'removed')
                    ->whereHas('dailyPlan', fn ($dailyPlanQuery) => $dailyPlanQuery->whereBetween('plan_date', [$weekStart, $weekEnd]))),
                'waiting' => $query->whereHas('blockers', fn ($blockerQuery) => $blockerQuery->where('status', 'active')->whereNotNull('waiting_on')),
                'blocked' => $query->where(function ($blockedQuery): void {
                    $blockedQuery->where('status', TaskStatus::Blocked->value)
                        ->orWhereHas('blockers', fn ($blockerQuery) => $blockerQuery->where('status', 'active'));
                }),
                'overdue' => $query->whereNotNull('due_date')->whereDate('due_date', '<', $today)->whereNotIn('status', [TaskStatus::Done->value, TaskStatus::Canceled->value]),
                'completed' => $query->where('status', TaskStatus::Done->value),
                default => $query,
            };
        };
        $taskPage = $applyView(clone $baseTaskQuery, $view)
            ->with([
                'project:id,workspace_id,unit_id,name,identifier',
                'project.unit:id,name',
                'labels:id,name,color',
                'dailyPlanItems' => fn ($query) => $query
                    ->where('state', '!=', 'removed')
                    ->whereHas('dailyPlan', fn ($planQuery) => $planQuery->whereDate('plan_date', $today)),
                'dailyPlanItems.dailyPlan' => fn ($query) => $query->whereDate('plan_date', $today),
                'blockers' => fn ($query) => $query->where('status', 'active'),
            ])
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->orderByDesc('created_at')
            ->paginate(50)
            ->withQueryString();
        $tasks = collect($taskPage->items());
        $activeTasksCount = (clone $baseTaskQuery)->whereNotIn('status', [TaskStatus::Done->value, TaskStatus::Canceled->value])->count();
        $views = collect(['all', 'today', 'week', 'unscheduled', 'waiting', 'blocked', 'overdue', 'completed'])
            ->mapWithKeys(fn (string $item): array => [$item => $applyView(clone $baseTaskQuery, $item)->count()]);

        return Inertia::render('MyTasks', [
            'scope' => $unit ? 'unit' : 'global',
            'view' => $view,
            'unit' => $unit?->only(['id', 'name', 'workspace_id']),
            'units' => $user->units()->with('workspace:id,name')->orderBy('name')->get(['units.id', 'units.name', 'units.workspace_id'])->map(fn (Unit $availableUnit): array => [
                'id' => $availableUnit->id,
                'name' => $availableUnit->name,
                'workspace_id' => $availableUnit->workspace_id,
                'workspace_name' => $availableUnit->workspace?->name,
            ])->values(),
            'tasks' => $tasks->map(fn (Task $task): array => $this->taskSummary($task))->values(),
            'allowedTransitions' => $tasks->mapWithKeys(function (Task $task) use ($transitionTask): array {
                $status = TaskStatus::from((string) $task->getRawOriginal('status'));

                return [$task->id => array_map(static fn (TaskStatus $target): string => $target->value, $transitionTask->allowedStatuses($status))];
            })->all(),
            'views' => $views,
            'stats' => [
                'total' => $views['all'],
                'active' => $activeTasksCount,
                'overdue' => $views['overdue'],
                'completed' => $views['completed'],
            ],
            'pagination' => [
                'current_page' => $taskPage->currentPage(),
                'last_page' => $taskPage->lastPage(),
                'total' => $taskPage->total(),
                'from' => $taskPage->firstItem(),
                'to' => $taskPage->lastItem(),
                'previous_url' => $taskPage->previousPageUrl(),
                'next_url' => $taskPage->nextPageUrl(),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function taskSummary(Task $task): array
    {
        $status = TaskStatus::from((string) $task->getRawOriginal('status'));
        $priority = $task->getRawOriginal('priority') ? TaskPriority::from((string) $task->getRawOriginal('priority')) : null;

        return [
            'id' => $task->id,
            'identifier' => $task->identifier,
            'title' => $task->title,
            'status' => $status->value,
            'status_label' => $status->label(),
            'priority_label' => $priority?->label(),
            'due_date' => $task->due_date?->toDateString(),
            'workspace_id' => $task->project->workspace_id,
            'project_id' => $task->project_id,
            'project_name' => $task->project->name,
            'project_identifier' => $task->project->identifier,
            'unit_name' => $task->project->unit?->name,
            'effort' => $task->effort?->value,
            'effort_label' => $task->effort?->label(),
            'effort_points' => $task->effort?->points(),
            'planned_today' => $task->dailyPlanItems->contains(fn ($item): bool => $item->dailyPlan?->plan_date?->isToday() === true && $item->state !== 'removed'),
            'has_active_blocker' => $task->blockers->contains('status', 'active'),
        ];
    }
}
