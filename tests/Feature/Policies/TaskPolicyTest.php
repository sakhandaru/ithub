<?php

use App\Actions\Projects\CreateProject;
use App\Actions\Workspaces\CreateWorkspace;
use App\Enums\ProjectRole;
use App\Models\Task;
use App\Models\User;

test('project contributors can create tasks but viewers cannot', function () {
    $owner = User::factory()->create();
    $contributor = User::factory()->create();
    $viewer = User::factory()->create();
    $workspace = app(CreateWorkspace::class)->handle($owner, 'Engineering', 'Asia/Jakarta');
    $project = app(CreateProject::class)->handle($owner, $workspace, [
        'name' => 'Portal Internal',
        'identifier' => 'PORTAL',
        'unit_id' => $workspace->units->first()->id,
        'visibility' => 'workspace',
    ]);
    foreach ([$contributor, $viewer] as $user) {
        $workspace->memberships()->create(['user_id' => $user->id, 'role' => 'member', 'invited_by_id' => $owner->id, 'joined_at' => now()]);
    }
    $project->memberships()->create(['user_id' => $contributor->id, 'role' => ProjectRole::Contributor, 'joined_at' => now()]);
    $project->memberships()->create(['user_id' => $viewer->id, 'role' => ProjectRole::Viewer, 'joined_at' => now()]);
    $task = Task::factory()->create([
        'project_id' => $project->id,
        'requester_id' => $owner->id,
        'created_by_id' => $owner->id,
        'identifier' => 'PORTAL-1',
        'number' => 1,
    ]);

    expect($contributor->can('create', [Task::class, $project]))->toBeTrue()
        ->and($contributor->can('assign', $task))->toBeTrue()
        ->and($viewer->can('assign', $task))->toBeFalse()
        ->and($viewer->can('create', [Task::class, $project]))->toBeFalse()
        ->and($viewer->can('view', $task))->toBeTrue();
});

test('project choices expose task creation permission on pages outside a project', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $workspace = app(CreateWorkspace::class)->handle($owner, 'Engineering', 'Asia/Jakarta');
    $unit = $workspace->units->first();
    $member->forceFill(['active_workspace_id' => $workspace->id, 'active_unit_id' => $unit->id])->save();
    $workspace->memberships()->create(['user_id' => $member->id, 'role' => 'member', 'invited_by_id' => $owner->id, 'joined_at' => now()]);

    foreach ([['Alpha', 'ALPHA', ProjectRole::Contributor], ['Beta', 'BETA', ProjectRole::Viewer]] as [$name, $identifier, $role]) {
        $project = app(CreateProject::class)->handle($owner, $workspace, [
            'name' => $name,
            'identifier' => $identifier,
            'unit_id' => $unit->id,
            'visibility' => 'workspace',
        ]);
        $project->memberships()->create(['user_id' => $member->id, 'role' => $role, 'joined_at' => now()]);
    }

    $this->actingAs($member)->get(route('my-tasks'))->assertOk()->assertInertia(fn ($page) => $page
        ->component('MyTasks')
        ->where('projectContext.available.0.identifier', 'ALPHA')
        ->where('projectContext.available.0.can_create_task', true)
        ->where('projectContext.available.1.identifier', 'BETA')
        ->where('projectContext.available.1.can_create_task', false));
});
