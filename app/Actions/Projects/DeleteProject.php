<?php

namespace App\Actions\Projects;

use App\Actions\Activity\RecordActivity;
use App\Actions\Audit\RecordAuditLog;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteProject
{
    public function __construct(private RecordAuditLog $recordAuditLog, private RecordActivity $recordActivity) {}

    public function handle(User $actor, Project $project): void
    {
        DB::transaction(function () use ($actor, $project): void {
            $workspace = $project->workspace;
            $projectData = $project->only(['id', 'identifier', 'name']);

            $this->recordAuditLog->handle(
                auditable: $project,
                action: 'project.deleted',
                actor: $actor,
                workspace: $workspace,
                before: $projectData,
            );
            $this->recordActivity->handle($project, 'project.deleted', $actor, $workspace, 'Project dihapus.', $projectData);
            $project->delete();
        });
    }
}
