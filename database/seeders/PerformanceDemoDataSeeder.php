<?php

namespace Database\Seeders;

use App\Enums\TaskEffort;
use App\Enums\TaskStatus;
use App\Models\CapacityProfile;
use App\Models\DailyPlan;
use App\Models\DailyPlanItem;
use App\Models\ManagerRelationship;
use App\Models\Task;
use App\Models\TaskBlocker;
use App\Models\TaskStatusEvent;
use App\Models\Unit;
use App\Models\UnitLead;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PerformanceDemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::query()->whereIn('email', [
            'saka@example.com', 'wifki@example.com', 'rizki@example.com', 'yudha@example.com',
            'dinda@example.com', 'bima@example.com', 'nabila@example.com', 'fajar@example.com',
        ])->get()->keyBy('email');
        $unit = Unit::query()->where('name', 'Development')->first();

        if (! $unit || $users->count() < 4) {
            $this->command?->warn('Performance demo dilewati: Unit Development atau akun demo belum tersedia.');

            return;
        }

        $admin = $users['saka@example.com'];
        $manager = $users['wifki@example.com'];
        $unitLead = $users['rizki@example.com'];
        $members = $unit->members()->whereKey($users->pluck('id'))->get()->keyBy('email');
        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $weekStart = $today->startOfWeek(CarbonImmutable::MONDAY);

        DB::transaction(function () use ($unit, $admin, $manager, $unitLead, $members, $today, $weekStart): void {
            foreach ($members as $member) {
                if ($member->id === $manager->id) {
                    continue;
                }

                ManagerRelationship::query()->updateOrCreate(
                    ['user_id' => $member->id, 'ends_at' => null],
                    ['manager_id' => $manager->id, 'starts_at' => $weekStart->subMonths(2)->toDateString()],
                );
            }

            UnitLead::query()->firstOrCreate(['unit_id' => $unit->id, 'user_id' => $unitLead->id], ['assigned_by_id' => $admin->id]);
            UnitLead::query()->firstOrCreate(['unit_id' => $unit->id, 'user_id' => $manager->id], ['assigned_by_id' => $admin->id]);

            foreach ($members as $member) {
                $capacityAttributes = ['points' => $member->id === $unitLead->id ? 16 : 20, 'reason' => $member->id === $unitLead->id ? 'Alokasi koordinasi Unit.' : null];
                $capacity = CapacityProfile::query()->where('user_id', $member->id)->whereDate('week_start', $weekStart->toDateString())->first();
                $capacity ? $capacity->update($capacityAttributes) : CapacityProfile::query()->create(['user_id' => $member->id, 'week_start' => $weekStart->toDateString(), ...$capacityAttributes]);
            }

            $tasks = $unit->projects()->with('tasks')->get()->pluck('tasks')->flatten()->values();
            foreach ($tasks as $index => $task) {
                $task->forceFill(['effort' => TaskEffort::cases()[$index % count(TaskEffort::cases())]])->save();
                TaskStatusEvent::query()->firstOrCreate(
                    ['task_id' => $task->id, 'to_status' => $task->status->value],
                    ['actor_id' => $task->assignee_id ?? $admin->id, 'from_status' => null, 'reason' => 'Status history dari data demo.'],
                );
            }

            $assignedTasks = $tasks->filter(fn (Task $task): bool => $task->assignee_id !== null)->values();
            foreach ($assignedTasks->take(5) as $index => $task) {
                $planDate = $today->addDays($index % 3)->toDateString();
                $plan = DailyPlan::query()->where('user_id', $task->assignee_id)->whereDate('plan_date', $planDate)->first();
                $plan ??= DailyPlan::query()->create(['user_id' => $task->assignee_id, 'plan_date' => $planDate]);
                DailyPlanItem::query()->updateOrCreate(
                    ['daily_plan_id' => $plan->id, 'task_id' => $task->id],
                    ['category' => $index === 0 ? 'focus' : 'supporting', 'state' => 'planned', 'position' => $index],
                );
            }

            $blockedTask = $tasks->first(fn (Task $task): bool => $task->status === TaskStatus::Blocked);
            if ($blockedTask) {
                TaskBlocker::query()->firstOrCreate(
                    ['task_id' => $blockedTask->id, 'status' => 'active'],
                    ['opened_by_id' => $blockedTask->assignee_id ?? $manager->id, 'type' => 'dependency', 'description' => 'Menunggu keputusan dependency untuk melanjutkan pekerjaan.', 'help_needed' => 'Bantu konfirmasi owner dependency.', 'waiting_on' => 'Product Operations', 'owner_id' => $manager->id, 'target_date' => $today->addDays(2)->toDateString(), 'opened_at' => $today->setTime(10, 0)],
                );
            }

            foreach ($members->take(4) as $index => $member) {
            }
        });

        $this->command?->info('Performance demo berhasil di-seed.');
    }
}
