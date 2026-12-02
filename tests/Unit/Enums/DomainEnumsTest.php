<?php

use App\Enums\ProjectRole;
use App\Enums\ProjectVisibility;
use App\Enums\ReleaseStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\WorkspaceRole;

test('domain enums expose the agreed persisted values', function (string $enum, array $values) {
    expect(array_column($enum::cases(), 'value'))->toBe($values);
})->with([
    'workspace roles' => [WorkspaceRole::class, ['owner', 'workspace_admin', 'member', 'guest']],
    'project roles' => [ProjectRole::class, ['project_admin', 'contributor', 'commenter', 'viewer']],
    'project visibility' => [ProjectVisibility::class, ['workspace', 'unit', 'private']],
    'release statuses' => [ReleaseStatus::class, ['planned', 'active', 'deploy', 'canceled']],
    'task statuses' => [TaskStatus::class, ['backlog', 'in_progress', 'review', 'done', 'blocked', 'canceled']],
    'task priorities' => [TaskPriority::class, ['urgent', 'high', 'medium', 'low']],
]);
