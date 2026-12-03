<?php

use App\Actions\Projects\CreateProject;
use App\Actions\Tasks\CreateTask;
use App\Actions\Workspaces\CreateWorkspace;
use App\Enums\ProjectRole;
use App\Models\DailyPlan;
use App\Models\User;

function dailyPlanFixture(): array
{
    $owner = User::factory()->create();
    $assignee = User::factory()->create();
    $workspace = app(CreateWorkspace::class)->handle($owner, 'Engineering', 'Asia/Jakarta');
    $workspace->memberships()->create(['user_id' => $assignee->id, 'role' => 'member', 'joined_at' => now()]);
    $project = app(CreateProject::class)->handle($owner, $workspace, [
        'name' => 'Internal Portal',
        'identifier' => 'PORTAL',
        'unit_id' => $workspace->units()->firstOrFail()->id,
        'visibility' => 'workspace',
    ]);
    $project->memberships()->create(['user_id' => $assignee->id, 'role' => ProjectRole::Contributor, 'joined_at' => now()]);
    $task = app(CreateTask::class)->handle($owner, $project, ['title' => 'Review deployment', 'assignee_id' => $assignee->id]);

    return [$assignee, $task];
}

test('user can add an assigned task to the daily plan once', function (): void {
    [$user, $task] = dailyPlanFixture();

    $this->actingAs($user)->post(route('daily-plan.items.store'), [
        'plan_date' => '2026-11-27',
        'task_id' => $task->id,
        'category' => 'focus',
    ])->assertRedirect();
    $this->actingAs($user)->post(route('daily-plan.items.store'), [
        'plan_date' => '2026-11-27',
        'task_id' => $task->id,
        'category' => 'focus',
    ])->assertRedirect();

    expect(DailyPlan::query()->where('user_id', $user->id)->firstOrFail()->items()->count())->toBe(1);
});

test('user cannot add another users task to the daily plan', function (): void {
    [$user, $task] = dailyPlanFixture();
    $other = User::factory()->create();

    $this->actingAs($other)->post(route('daily-plan.items.store'), [
        'plan_date' => '2026-11-27',
        'task_id' => $task->id,
    ])->assertSessionHasErrors('task_id');
});

test('user can mark a daily plan item as completed', function (): void {
    [$user, $task] = dailyPlanFixture();

    $this->actingAs($user)->post(route('daily-plan.items.store'), [
        'plan_date' => '2026-11-27',
        'task_id' => $task->id,
    ]);

    $item = DailyPlan::query()->where('user_id', $user->id)->firstOrFail()->items()->firstOrFail();

    $this->actingAs($user)->patch(route('daily-plan.items.update', $item), ['state' => 'completed'])
        ->assertRedirect();

    expect($item->fresh()->state)->toBe('completed');
});
