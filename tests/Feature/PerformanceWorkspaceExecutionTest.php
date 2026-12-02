<?php

use App\Actions\Projects\CreateProject;
use App\Actions\Tasks\CreateTask;
use App\Actions\Tasks\TransitionTask;
use App\Actions\Workspaces\CreateWorkspace;
use App\Enums\ProjectRole;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\AuditLog;
use App\Models\ManagerRelationship;
use App\Models\TaskBlocker;
use App\Models\UnitLead;
use App\Models\User;
use App\Notifications\TaskNotification;

function executionFixture(): array
{
    $owner = User::factory()->create();
    $assignee = User::factory()->create();
    $workspace = app(CreateWorkspace::class)->handle($owner, 'Execution', 'Asia/Jakarta');
    $workspace->memberships()->create(['user_id' => $assignee->id, 'role' => 'member', 'joined_at' => now()]);
    $project = app(CreateProject::class)->handle($owner, $workspace, [
        'name' => 'Delivery',
        'identifier' => 'DEL',
        'unit_id' => $workspace->units()->firstOrFail()->id,
        'visibility' => 'workspace',
        'status' => 'active',
    ]);
    $project->memberships()->create(['user_id' => $assignee->id, 'role' => ProjectRole::Contributor, 'joined_at' => now()]);
    $task = app(CreateTask::class)->handle($owner, $project, ['title' => 'Ship release', 'assignee_id' => $assignee->id]);

    return [$assignee, $task];
}

test('assigned contributor can open and resolve one active blocker', function (): void {
    [$user, $task] = executionFixture();

    $this->actingAs($user)->post(route('workspaces.projects.tasks.blockers.store', [$task->project->workspace, $task->project, $task]), [
        'type' => 'dependency',
        'description' => 'Menunggu akses staging',
        'help_needed' => 'Minta admin membuka akses',
    ])->assertRedirect();

    $blocker = TaskBlocker::query()->firstOrFail();
    expect($blocker->status)->toBe('active')
        ->and(ActivityLog::query()->where('action', 'task.blocker.created')->where('subject_id', $task->id)->exists())->toBeTrue();

    $this->actingAs($user)->patch(route('workspaces.projects.tasks.blockers.update', [$task->project->workspace, $task->project, $blocker]), [
        'status' => 'resolved',
        'resolution_note' => 'Akses sudah diberikan.',
    ])->assertRedirect();

    expect($blocker->refresh()->status)->toBe('resolved')
        ->and($blocker->resolved_by_id)->toBe($user->id)
        ->and(ActivityLog::query()->where('action', 'task.blocker.resolved')->where('subject_id', $task->id)->exists())->toBeTrue();
});

test('one task cannot have two active blockers', function (): void {
    [$user, $task] = executionFixture();

    $payload = ['type' => 'dependency', 'description' => 'Menunggu keputusan'];
    $this->actingAs($user)->post(route('workspaces.projects.tasks.blockers.store', [$task->project->workspace, $task->project, $task]), $payload)->assertRedirect();
    $this->actingAs($user)->post(route('workspaces.projects.tasks.blockers.store', [$task->project->workspace, $task->project, $task]), $payload)->assertStatus(422);
});

test('blocking a task creates blocker history and notifies its assignee', function (): void {
    [$assignee, $task] = executionFixture();
    $actor = $task->project->workspace->memberships()->where('role', 'owner')->firstOrFail()->user;
    app(TransitionTask::class)->handle($actor, $task, TaskStatus::InProgress);
    app(TransitionTask::class)->handle($actor, $task->fresh(), TaskStatus::Blocked, 'Menunggu akses staging');

    expect($task->fresh()->blockers()->where('status', 'active')->count())->toBe(1)
        ->and($assignee->notifications()->where('type', TaskNotification::class)->count())->toBeGreaterThan(0);
});

test('only an approved performance viewer can open a member profile', function (): void {
    [$user] = executionFixture();
    $manager = User::factory()->create();
    ManagerRelationship::query()->create(['user_id' => $user->id, 'manager_id' => $manager->id, 'starts_at' => '2026-11-01']);
    $outsider = User::factory()->create();

    $this->actingAs($outsider)->get(route('performance.members.show', $user))->assertForbidden();
    $this->actingAs($manager)->get(route('performance.members.show', $user))->assertSuccessful();
    expect(
        AuditLog::query()->where('action', 'performance.member_profile.viewed')->where('actor_id', $manager->id)->exists(),
    )->toBeTrue();
});

test('task inventory exposes the personal work views', function (): void {
    [$user] = executionFixture();

    $this->actingAs($user)->get(route('my-tasks', ['view' => 'blocked']))->assertSuccessful();
    $this->actingAs($user)->get(route('my-tasks', ['view' => 'unscheduled']))->assertSuccessful();
});

test('people manager can open the team performance workspace', function (): void {
    [$user] = executionFixture();
    $manager = User::factory()->create();
    ManagerRelationship::query()->create(['user_id' => $user->id, 'manager_id' => $manager->id, 'starts_at' => '2026-11-01']);

    $this->actingAs($manager)->get(route('performance.team'))->assertSuccessful();
});

test('team performance applies a custom period to coordination data', function (): void {
    $this->travelTo('2026-11-29 12:00:00');
    [$user, $task] = executionFixture();
    $manager = User::factory()->create();
    ManagerRelationship::query()->create(['user_id' => $user->id, 'manager_id' => $manager->id, 'starts_at' => '2026-11-01']);
    $task->project->workspace->memberships()->create(['user_id' => $manager->id, 'role' => 'member', 'joined_at' => now()]);
    $task->project->memberships()->create(['user_id' => $manager->id, 'role' => ProjectRole::Contributor, 'joined_at' => now()]);
    $this->actingAs($manager)
        ->get(route('performance.team', ['period' => 'custom', 'start_date' => '2026-11-20', 'end_date' => '2026-11-21']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('period', 'custom')
            ->where('periodStart', '2026-11-20')
            ->where('periodEnd', '2026-11-21'));
});

test('team performance keeps active blockers visible when their task is canceled', function (): void {
    [$user, $task] = executionFixture();
    $manager = User::factory()->create();
    ManagerRelationship::query()->create(['user_id' => $user->id, 'manager_id' => $manager->id, 'starts_at' => '2026-11-01']);
    $task->project->workspace->memberships()->create(['user_id' => $manager->id, 'role' => 'member', 'joined_at' => now()]);
    $task->project->memberships()->create(['user_id' => $manager->id, 'role' => ProjectRole::Contributor, 'joined_at' => now()]);
    TaskBlocker::query()->create([
        'task_id' => $task->id,
        'opened_by_id' => $user->id,
        'type' => 'dependency',
        'description' => 'Menunggu keputusan.',
        'status' => 'active',
        'opened_at' => now(),
    ]);
    $task->update(['status' => TaskStatus::Canceled]);

    $this->actingAs($manager)->get(route('performance.team'))
        ->assertInertia(fn ($page) => $page
            ->where('members.0.active_blockers', 1)
            ->where('members.0.blocker_details.0.description', 'Menunggu keputusan.'));
});

test('unit analytics is restricted to admins and unit leads', function (): void {
    [$user, $task] = executionFixture();
    $workspace = $task->project->workspace;
    $unit = $task->project->unit;
    $user->forceFill(['active_workspace_id' => $workspace->id, 'active_unit_id' => $unit->id])->save();

    $this->actingAs($user)->get(route('workspaces.analytics', $workspace))->assertForbidden();

    UnitLead::query()->create(['unit_id' => $unit->id, 'user_id' => $user->id, 'assigned_by_id' => $workspace->memberships()->where('role', 'owner')->value('user_id')]);
    $this->actingAs($user)->get(route('workspaces.analytics', $workspace))->assertSuccessful();
});

test('unit lead can reassign an eligible project task', function (): void {
    [$user, $task] = executionFixture();
    $workspace = $task->project->workspace;
    $unit = $task->project->unit;
    $user->forceFill(['active_workspace_id' => $workspace->id, 'active_unit_id' => $unit->id])->save();
    UnitLead::query()->create(['unit_id' => $unit->id, 'user_id' => $user->id, 'assigned_by_id' => $workspace->memberships()->where('role', 'owner')->value('user_id')]);
    $newAssignee = User::factory()->create();
    $task->project->memberships()->create(['user_id' => $newAssignee->id, 'role' => ProjectRole::Contributor, 'joined_at' => now()]);

    $this->actingAs($user)->patch(route('workspaces.projects.tasks.assign', [$workspace, $task->project, $task]), ['assignee_id' => $newAssignee->id])->assertRedirect();

    expect($task->refresh()->assignee_id)->toBe($newAssignee->id);
});
