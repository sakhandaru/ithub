<?php

use App\Actions\Projects\CreateProject;
use App\Actions\Tasks\CreateTask;
use App\Actions\Workspaces\CreateWorkspace;
use App\Models\Task;
use App\Models\User;

test('global and unit task scopes show tasks assigned to the current user', function () {
    $owner = User::factory()->create();
    $workspace = app(CreateWorkspace::class)->handle($owner, 'Engineering', 'Asia/Jakarta');
    $unit = $workspace->units->firstOrFail();
    $project = app(CreateProject::class)->handle($owner, $workspace, [
        'name' => 'Portal Internal',
        'identifier' => 'PORTAL',
        'unit_id' => $unit->id,
        'visibility' => 'workspace',
        'status' => 'active',
    ]);
    $task = app(CreateTask::class)->handle($owner, $project, ['title' => 'Review deployment', 'assignee_id' => $owner->id]);

    $this->actingAs($owner)
        ->get(route('my-tasks'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('MyTasks')
            ->where('scope', 'global')
            ->where('tasks.0.id', $task->id));

    $this->actingAs($owner)
        ->get(route('my-tasks', ['unit' => $unit->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('MyTasks')
            ->where('scope', 'unit')
            ->where('unit.id', $unit->id)
            ->where('tasks.0.id', $task->id));
});

test('my tasks paginates assigned tasks', function (): void {
    $owner = User::factory()->create();
    $workspace = app(CreateWorkspace::class)->handle($owner, 'Engineering', 'Asia/Jakarta');
    $project = app(CreateProject::class)->handle($owner, $workspace, [
        'name' => 'Portal Internal', 'identifier' => 'PORTAL', 'unit_id' => $workspace->units->first()->id,
        'visibility' => 'workspace', 'status' => 'active',
    ]);
    Task::factory()
        ->count(51)
        ->for($project)
        ->for($owner, 'requester')
        ->for($owner, 'creator')
        ->for($owner, 'assignee')
        ->create();

    $this->actingAs($owner)
        ->get(route('my-tasks', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('MyTasks')
            ->has('tasks', 1)
            ->where('pagination.total', 51)
            ->where('pagination.current_page', 2)
            ->where('pagination.last_page', 2));
});
