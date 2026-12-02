<?php

namespace App\Actions\Releases;

use App\Actions\Activity\RecordActivity;
use App\Actions\Audit\RecordAuditLog;
use App\Models\Release;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateRelease
{
    public function __construct(private RecordAuditLog $recordAuditLog, private RecordActivity $recordActivity) {}

    /** @param array<string, mixed> $attributes */
    public function handle(User $actor, Release $release, array $attributes): Release
    {
        return DB::transaction(function () use ($actor, $release, $attributes): Release {
            $before = $release->only(array_keys($attributes));
            $release->update($attributes);

            $this->recordAuditLog->handle(
                auditable: $release,
                action: 'release.updated',
                actor: $actor,
                workspace: $release->project->workspace,
                before: $before,
                after: $release->only(array_keys($attributes)),
            );
            $this->recordActivity->handle($release, 'release.updated', $actor, $release->project->workspace, 'Rilis diperbarui.', ['fields' => array_keys($attributes)]);

            return $release->refresh();
        });
    }
}
