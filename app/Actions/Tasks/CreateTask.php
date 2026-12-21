<?php

namespace App\Actions\Tasks;

use App\Actions\Activity\RecordActivity;
use App\Actions\Audit\RecordAuditLog;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class CreateTask
{
    public function __construct(private RecordAuditLog $recordAuditLog, private RecordActivity $recordActivity, private ResolveTaskRelease $resolveTaskRelease) {}

    /** @param array<string, mixed> $attributes */
    public function handle(User $creator, Project $project, array $attributes): Task
    {
        return DB::transaction(function () use ($creator, $project, $attributes): Task {
            if (array_key_exists('release_id', $attributes) || array_key_exists('module_id', $attributes) || array_key_exists('milestone_id', $attributes)) {
                $attributes['release_id'] = $this->resolveTaskRelease->handle($project, $attributes);
            }
            $mentionedUserIds = $attributes['mentioned_user_ids'] ?? [];
            $labelIds = $attributes['label_ids'] ?? [];
            $newLabelName = trim((string) ($attributes['new_label'] ?? ''));
            $attributes = Arr::except($attributes, ['mentioned_user_ids', 'label_ids', 'new_label']);
            $lockedProject = Project::query()->whereKey($project->getKey())->lockForUpdate()->firstOrFail();
            $lockedProject->loadMissing('unit');
            $number = max($lockedProject->next_task_number, ($lockedProject->tasks()->max('number') ?? 0) + 1);
            $lockedProject->update(['next_task_number' => $number + 1]);

            $task = $lockedProject->tasks()->create([
                ...$attributes,
                'number' => $number,
                'identifier' => $lockedProject->identifier.'-'.$number,
                'status' => $attributes['status'] ?? $lockedProject->unit?->default_status ?? TaskStatus::Backlog,
                'priority' => $attributes['priority'] ?? $lockedProject->unit?->default_priority,
                'requester_id' => $attributes['requester_id'] ?? $creator->getKey(),
                'created_by_id' => $creator->getKey(),
                'assignee_id' => $attributes['assignee_id'] ?? $lockedProject->default_assignee_id ?? $lockedProject->unit?->default_assignee_id,
            ]);
            $task->labels()->sync($labelIds);
            if ($newLabelName !== '') {
                $task->labels()->create(['project_id' => $lockedProject->getKey(), 'name' => $newLabelName]);
            }
            $this->recordAuditLog->handle(
                auditable: $task,
                action: 'task.created',
                actor: $creator,
                workspace: $lockedProject->workspace,
                after: [
                    'identifier' => $task->identifier,
                    'title' => $task->title,
                    'status' => $task->status->value,
                    'label_ids' => $labelIds,
                    'new_label' => $newLabelName !== '' ? $newLabelName : null,
                    'mentioned_user_ids' => $mentionedUserIds,
                ],
            );
            $this->recordActivity->handle($task, 'task.created', $creator, $lockedProject->workspace, 'Task dibuat.', ['identifier' => $task->identifier]);

            $task->mentionedUsers()->sync($mentionedUserIds);
            $task->mentionedUsers()->get()->reject(fn (User $user): bool => $user->is($creator))->each(fn (User $user): mixed => $user->notify(new TaskNotification(
                'mention',
                'Anda ditandai pada Task',
                $task->identifier.' · '.$task->title.' oleh '.$creator->name,
                route('workspaces.projects.tasks.show', [$lockedProject->workspace, $lockedProject, $task]),
            )));

            return $task->load(['project', 'assignee', 'requester', 'creator', 'mentionedUsers:id,name', 'labels']);
        });
    }
}
