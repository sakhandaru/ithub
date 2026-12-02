<?php

use App\Actions\Workspaces\CreateWorkspace;
use App\Models\Project;
use App\Models\User;

test('project archive routes move a project between active and archived views', function () {
    $owner = User::factory()->create();
    $workspace = app(CreateWorkspace::class)->handle($owner, 'Engineering', 'Asia/Jakarta');
    $project = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'unit_id' => $workspace->units->first()->id,
        'created_by_id' => $owner->id,
    ]);

    $this->actingAs($owner)
        ->post(route('workspaces.projects.archive', [$workspace, $project]))
        ->assertRedirect(route('workspaces.projects.show', [$workspace, $project]));

    $this->assertDatabaseHas('projects', ['id' => $project->id, 'archived_by_id' => $owner->id]);

    $this->actingAs($owner)
        ->post(route('workspaces.projects.restore', [$workspace, $project]))
        ->assertRedirect(route('workspaces.projects.show', [$workspace, $project]));

    $this->assertDatabaseHas('projects', ['id' => $project->id, 'archived_at' => null, 'archived_by_id' => null]);
});

test('active projects cannot be deleted permanently', function () {
    $owner = User::factory()->create();
    $workspace = app(CreateWorkspace::class)->handle($owner, 'Engineering', 'Asia/Jakarta');
    $project = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'unit_id' => $workspace->units->first()->id,
        'created_by_id' => $owner->id,
    ]);

    $this->actingAs($owner)
        ->delete(route('workspaces.projects.destroy', [$workspace, $project]))
        ->assertForbidden();

    $this->assertModelExists($project);
});

test('archived projects can be deleted permanently', function () {
    $owner = User::factory()->create();
    $workspace = app(CreateWorkspace::class)->handle($owner, 'Engineering', 'Asia/Jakarta');
    $project = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'unit_id' => $workspace->units->first()->id,
        'created_by_id' => $owner->id,
        'archived_at' => now(),
        'archived_by_id' => $owner->id,
    ]);

    $this->actingAs($owner)
        ->delete(route('workspaces.projects.destroy', [$workspace, $project]))
        ->assertRedirect(route('workspaces.projects.index', $workspace));

    $this->assertModelMissing($project);
});
