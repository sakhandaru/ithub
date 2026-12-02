<?php

use App\Actions\Projects\CreateProject;
use App\Actions\Workspaces\CreateWorkspace;
use App\Models\ActivityLog;
use App\Models\User;

test('project updates paginate', function (): void {
    $owner = User::factory()->create();
    $workspace = app(CreateWorkspace::class)->handle($owner, 'Engineering', 'Asia/Jakarta');
    $project = app(CreateProject::class)->handle($owner, $workspace, [
        'name' => 'Portal Internal',
        'identifier' => 'PORTAL',
        'unit_id' => $workspace->units->first()->id,
        'visibility' => 'workspace',
    ]);

    $project->updates()->createMany(array_fill(0, 21, [
        'author_id' => $owner->id,
        'health' => 'on_track',
        'summary' => 'Update project',
    ]));

    $this->actingAs($owner)->get(route('workspaces.projects.updates', [$workspace, $project, 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('updatesPagination.current_page', 2)
            ->where('updatesPagination.total', 21)
            ->has('updates', 1));
});

test('project and workspace activity paginate', function (): void {
    $owner = User::factory()->create();
    $workspace = app(CreateWorkspace::class)->handle($owner, 'Engineering', 'Asia/Jakarta');
    $project = app(CreateProject::class)->handle($owner, $workspace, [
        'name' => 'Portal Internal',
        'identifier' => 'PORTAL',
        'unit_id' => $workspace->units->first()->id,
        'visibility' => 'workspace',
    ]);

    ActivityLog::factory()->count(51)->create([
        'workspace_id' => $workspace->id,
        'actor_id' => $owner->id,
        'subject_type' => $project->getMorphClass(),
        'subject_id' => $project->id,
    ]);

    $this->actingAs($owner)->get(route('workspaces.projects.activity', [$workspace, $project, 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('activityPagination.current_page', 2)
            ->where('activityPagination.total', 52)
            ->has('activities', 2));

    $this->actingAs($owner)->get(route('workspaces.activity', [$workspace, 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('activityPagination.current_page', 2)
            ->where('activityPagination.total', 52)
            ->has('activities', 2));
});
