<?php

namespace App\Http\Controllers;

use App\Models\CapacityProfile;
use App\Models\ManagerRelationship;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PerformanceManagerController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $actor = $request->user();
        $today = CarbonImmutable::now('Asia/Jakarta');
        $hasActiveReports = ManagerRelationship::query()->where('manager_id', $actor->id)->whereDate('starts_at', '<=', $today->toDateString())->where(fn ($query) => $query->whereNull('ends_at')->orWhereDate('ends_at', '>=', $today->toDateString()))->exists();
        abort_unless($actor->isAdmin() || $hasActiveReports, 403);
        $period = $request->string('period')->toString();
        $period = in_array($period, ['7', '30', '90', 'custom'], true) ? $period : '7';
        $periodEnd = $today->startOfDay();
        $periodStart = $periodEnd->subDays(match ($period) {
            '30' => 29,
            '90' => 89,
            default => 6,
        });

        if ($period === 'custom') {
            $parseDate = static function (string $value): ?CarbonImmutable {
                try {
                    $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
                } catch (\Throwable) {
                    return null;
                }

                return $date === false || $date->format('Y-m-d') !== $value ? null : $date->startOfDay();
            };
            $customStart = $parseDate($request->string('start_date')->toString());
            $customEnd = $parseDate($request->string('end_date')->toString());

            if ($customStart !== null && $customEnd !== null && $customStart->lte($customEnd)) {
                $periodStart = $customStart;
                $periodEnd = $customEnd;
            } else {
                $period = '7';
            }
        }

        $periodStartDate = $periodStart->toDateString();
        $periodEndDate = $periodEnd->toDateString();
        $capacityStart = $periodStart->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
        $capacityEnd = $periodEnd->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
        $directReportIds = $actor->isAdmin()
            ? User::query()->where('id', '!=', $actor->id)->where('is_active', true)->pluck('id')
            : ManagerRelationship::query()->where('manager_id', $actor->id)->whereDate('starts_at', '<=', $today->toDateString())->where(fn ($query) => $query->whereNull('ends_at')->orWhereDate('ends_at', '>=', $today->toDateString()))->pluck('user_id');
        $members = User::query()->whereIn('id', $directReportIds)->orderBy('name')->get(['id', 'name', 'email']);
        $tasks = Task::query()
            ->whereIn('assignee_id', $directReportIds)
            ->where(fn ($query) => $query->whereNull('start_date')->orWhere('start_date', '<=', $periodEndDate))
            ->where(fn ($query) => $query->whereNull('due_date')->orWhere('due_date', '>=', $periodStartDate))
            ->visibleTo($actor)
            ->select(['id', 'assignee_id', 'project_id', 'identifier', 'title', 'status', 'start_date', 'due_date', 'effort'])
            ->with([
                'project:id,workspace_id,name,identifier',
                'blockers' => fn ($query) => $query->where('status', 'active'),
                'dailyPlanItems' => fn ($query) => $query
                    ->where('state', '!=', 'removed')
                    ->whereHas('dailyPlan', fn ($planQuery) => $planQuery->whereBetween('plan_date', [$periodStartDate, $periodEndDate])),
                'dailyPlanItems.dailyPlan' => fn ($query) => $query->whereBetween('plan_date', [$periodStartDate, $periodEndDate]),
            ])
            ->get()
            ->groupBy('assignee_id');
        $capacities = CapacityProfile::query()->whereIn('user_id', $directReportIds)->whereBetween('week_start', [$capacityStart, $capacityEnd])->get()->groupBy('user_id');

        return Inertia::render('PerformanceManager', [
            'period' => $period,
            'periodStart' => $periodStartDate,
            'periodEnd' => $periodEndDate,
            'members' => $members->map(function ($member) use ($tasks, $capacities, $periodStart, $periodEnd): array {
                $memberTasks = $tasks->get($member->id, collect());
                $activeTasks = $memberTasks->reject(fn ($task): bool => in_array($task->status->value, ['done', 'canceled'], true));
                $plannedItems = $memberTasks
                    ->flatMap->dailyPlanItems
                    ->filter(fn ($item): bool => $item->dailyPlan?->plan_date?->betweenIncluded($periodStart, $periodEnd) === true && $item->state !== 'removed')
                    ->unique('task_id');
                $memberCapacities = $capacities->get($member->id, collect());

                return [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                    'active_tasks' => $activeTasks->count(),
                    'overdue_tasks' => $activeTasks->filter(fn ($task): bool => $task->due_date?->lt(CarbonImmutable::now('Asia/Jakarta')->toDateString()) === true)->count(),
                    'active_blockers' => $memberTasks->filter(fn ($task): bool => $task->blockers->contains('status', 'active'))->count(),
                    'blocker_details' => $memberTasks->flatMap(fn ($task) => $task->blockers->where('status', 'active')->map(fn ($blocker): array => [
                        'id' => $blocker->id,
                        'task_id' => $task->id,
                        'task_identifier' => $task->identifier,
                        'task_title' => $task->title,
                        'workspace_id' => $task->project?->workspace_id,
                        'project_id' => $task->project_id,
                        'type' => $blocker->type,
                        'description' => $blocker->description,
                        'waiting_on' => $blocker->waiting_on,
                        'help_needed' => $blocker->help_needed,
                    ]))->values()->all(),
                    'planned_points' => $plannedItems->sum(fn ($item): int => $memberTasks->firstWhere('id', $item->task_id)?->effort?->points() ?? 0),
                    'active_points' => $activeTasks->sum(fn ($task): int => $task->effort?->points() ?? 0),
                    'capacity_points' => $memberCapacities->isEmpty() ? null : $memberCapacities->sum('points'),
                ];
            })->values(),
        ]);
    }
}
