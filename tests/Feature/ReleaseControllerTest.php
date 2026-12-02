<?php

use App\Actions\Workspaces\CreateWorkspace;
use App\Enums\ProjectRole;
use App\Models\Project;
use App\Models\User;

function releaseUpdateContext(): array
{
    $owner = User::factory()->create();
    $workspace = app(CreateWorkspace::class)->handle($owner, 'Engineering', 'Asia/Jakarta');
    $project = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'unit_id' => $workspace->units->first()->id,
        'created_by_id' => $owner->id,
    ]);
    $project->memberships()->create(['user_id' => $owner->id, 'role' => ProjectRole::ProjectAdmin, 'joined_at' => now()]);
    $release = $project->releases()->create(['name' => 'Rilis 1.0', 'status' => 'planned']);

    return [$owner, $workspace, $project, $release];
}

test('project admins can update a release from its detail route', function () {
    [$owner, $workspace, $project, $release] = releaseUpdateContext();

    $this->actingAs($owner)
        ->patch(route('workspaces.projects.releases.update', [$workspace, $project, $release]), [
            'name' => 'Rilis 1.1',
            'description' => 'Paket perubahan terbaru.',
            'target_date' => '2026-12-20',
            'status' => 'active',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('releases', [
        'id' => $release->id,
        'name' => 'Rilis 1.1',
        'description' => 'Paket perubahan terbaru.',
        'status' => 'active',
    ]);
    expect($release->fresh()->target_date->toDateString())->toBe('2026-12-20');
    $this->assertDatabaseHas('audit_logs', ['action' => 'release.updated', 'auditable_id' => $release->id]);
    $this->assertDatabaseHas('activity_logs', ['action' => 'release.updated', 'subject_id' => $release->id]);
});

test('release detail exposes status options and manage permission', function () {
    [$owner, $workspace, $project, $release] = releaseUpdateContext();

    $this->actingAs($owner)
        ->get(route('workspaces.projects.releases.show', [$workspace, $project, $release]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('projects/ReleaseShow')
            ->where('release.status', 'planned')
            ->where('canManage', true)
            ->where('statuses.0.label', 'Direncanakan')
            ->where('statuses.1.label', 'Aktif')
            ->where('statuses.2.label', 'Deploy')
            ->where('statuses.3.label', 'Dibatalkan'));
});

test('contributors cannot update a release', function () {
    [$owner, $workspace, $project, $release] = releaseUpdateContext();
    $contributor = User::factory()->create();
    $workspace->memberships()->create(['user_id' => $contributor->id, 'role' => 'member', 'invited_by_id' => $owner->id, 'joined_at' => now()]);
    $project->memberships()->create(['user_id' => $contributor->id, 'role' => ProjectRole::Contributor, 'joined_at' => now()]);

    $this->actingAs($contributor)
        ->patch(route('workspaces.projects.releases.update', [$workspace, $project, $release]), [
            'name' => 'Tidak boleh',
            'description' => null,
            'target_date' => null,
            'status' => 'active',
        ])
        ->assertForbidden();
});

test('release updates reject retired status values', function () {
    [$owner, $workspace, $project, $release] = releaseUpdateContext();

    $this->actingAs($owner)
        ->patch(route('workspaces.projects.releases.update', [$workspace, $project, $release]), [
            'name' => 'Rilis 1.1',
            'description' => null,
            'target_date' => null,
            'status' => 'released',
        ])
        ->assertSessionHasErrors('status');

    expect($release->fresh()->status->value)->toBe('planned');
});

test('archived project releases are read-only', function () {
    [$owner, $workspace, $project, $release] = releaseUpdateContext();
    $project->update(['archived_at' => now()]);

    $this->actingAs($owner)
        ->patch(route('workspaces.projects.releases.update', [$workspace, $project, $release]), [
            'name' => 'Tidak boleh',
            'description' => null,
            'target_date' => null,
            'status' => 'active',
        ])
        ->assertForbidden();
});
