<?php

use App\Actions\Tasks\CreateTask;
use App\Actions\Tasks\TransitionTask;
use App\Actions\Workspaces\CreateWorkspace;
use App\Enums\SystemRole;
use App\Enums\TaskEffort;
use App\Enums\TaskStatus;
use App\Enums\WorkspaceRole;
use App\Models\TaskStatusEvent;
use App\Models\User;
use App\Models\WorkspaceMembership;

test('admin can keep one active people manager while preserving relationship history', function (): void {
    $admin = User::factory()->create(['system_role' => SystemRole::Admin]);
    $user = User::factory()->create();
    $firstManager = User::factory()->create();
    $secondManager = User::factory()->create();

    $this->actingAs($admin)->patch(route('admin.users.manager.update', $user), [
        'manager_id' => $firstManager->id,
        'starts_at' => '2026-11-24',
    ])->assertRedirect();
    $this->actingAs($admin)->patch(route('admin.users.manager.update', $user), [
        'manager_id' => $secondManager->id,
        'starts_at' => '2026-11-27',
    ])->assertRedirect();

    expect($user->managerRelationships()->whereNull('ends_at')->first()->manager_id)->toBe($secondManager->id);
    $this->assertDatabaseHas('manager_relationships', ['user_id' => $user->id, 'manager_id' => $firstManager->id, 'ends_at' => '2026-11-26 00:00:00']);
    $this->assertDatabaseHas('audit_logs', ['action' => 'user.manager_relationship.updated']);
});

test('non-admin cannot manage people manager relationships', function (): void {
    $user = User::factory()->create();
    $manager = User::factory()->create();

    $this->actingAs($user)->patch(route('admin.users.manager.update', $user), [
        'manager_id' => $manager->id,
        'starts_at' => '2026-11-27',
    ])->assertForbidden();
});

test('a unit can have multiple leads who must be unit members', function (): void {
    $owner = User::factory()->create();
    $workspace = app(CreateWorkspace::class)->handle($owner, 'Engineering', 'Asia/Jakarta');
    $unit = $workspace->units()->firstOrFail();
    $firstLead = User::factory()->create();
    $secondLead = User::factory()->create();
    foreach ([$firstLead, $secondLead] as $lead) {
        WorkspaceMembership::factory()->create(['workspace_id' => $workspace->id, 'user_id' => $lead->id, 'role' => WorkspaceRole::Member]);
        $unit->memberships()->create(['user_id' => $lead->id, 'added_by_id' => $owner->id]);
    }

    $this->actingAs($owner)->post(route('workspaces.units.leads.store', [$workspace, $unit]), ['user_id' => $firstLead->id])->assertRedirect();
    $this->actingAs($owner)->post(route('workspaces.units.leads.store', [$workspace, $unit]), ['user_id' => $secondLead->id])->assertRedirect();

    expect($unit->leads()->count())->toBe(2);
    $this->assertDatabaseHas('audit_logs', ['action' => 'unit.lead.assigned', 'workspace_id' => $workspace->id]);
});

test('capacity normalizes the requested date to the monday of its work week', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('admin.users.capacity.update', $user), [
        'week_start' => '2026-11-27',
        'points' => 20,
        'reason' => 'Default pilot capacity',
    ])->assertRedirect();

    $this->assertDatabaseHas('capacity_profiles', ['user_id' => $user->id, 'week_start' => '2026-11-23 00:00:00', 'points' => 20]);
});

test('task effort exposes its points and status transitions create structured events', function (): void {
    $owner = User::factory()->create();
    $workspace = app(CreateWorkspace::class)->handle($owner, 'Engineering', 'Asia/Jakarta');
    $project = $workspace->projects()->create([
        'unit_id' => $workspace->units()->firstOrFail()->id,
        'name' => 'Portal',
        'identifier' => 'PORTAL',
        'visibility' => 'workspace',
        'created_by_id' => $owner->id,
        'project_lead_id' => $owner->id,
    ]);
    $project->memberships()->create(['user_id' => $owner->id, 'role' => 'project_admin', 'joined_at' => now()]);
    $task = app(CreateTask::class)->handle($owner, $project, ['title' => 'Kalibrasi workload', 'effort' => TaskEffort::L]);

    expect($task->fresh()->effort)->toBe(TaskEffort::L)
        ->and($task->fresh()->effort->points())->toBe(5);

    app(TransitionTask::class)->handle($owner, $task, TaskStatus::InProgress);

    expect(TaskStatusEvent::query()->where('task_id', $task->id)->first()->to_status)->toBe(TaskStatus::InProgress);
});
