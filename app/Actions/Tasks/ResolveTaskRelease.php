<?php

namespace App\Actions\Tasks;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Validation\ValidationException;

final class ResolveTaskRelease
{
    /** @param array<string, mixed> $attributes */
    public function handle(Project $project, array $attributes, ?Task $task = null): ?string
    {
        $moduleId = $attributes['module_id'] ?? (array_key_exists('module_id', $attributes) ? null : $task?->module_id);
        $milestoneId = $attributes['milestone_id'] ?? (array_key_exists('milestone_id', $attributes) ? null : $task?->milestone_id);
        $moduleReleaseId = $moduleId ? $project->modules()->whereKey($moduleId)->value('release_id') : null;
        $milestoneReleaseId = $milestoneId ? $project->milestones()->whereKey($milestoneId)->value('release_id') : null;

        if ($moduleReleaseId !== null && $milestoneReleaseId !== null && $moduleReleaseId !== $milestoneReleaseId) {
            throw ValidationException::withMessages(['milestone_id' => 'Modul dan milestone harus berasal dari rilis yang sama.']);
        }

        $contextReleaseId = $moduleReleaseId ?? $milestoneReleaseId;
        $requestedReleaseId = $attributes['release_id'] ?? null;

        if ($contextReleaseId !== null && $requestedReleaseId !== null && $contextReleaseId !== $requestedReleaseId) {
            throw ValidationException::withMessages(['release_id' => 'Rilis harus sama dengan rilis modul atau milestone yang dipilih.']);
        }

        if ($contextReleaseId !== null) {
            return $contextReleaseId;
        }

        if (array_key_exists('module_id', $attributes) || array_key_exists('milestone_id', $attributes)) {
            return $requestedReleaseId;
        }

        return $requestedReleaseId ?? $task?->release_id;
    }
}
