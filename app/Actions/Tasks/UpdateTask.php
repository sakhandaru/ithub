<?php

namespace App\Actions\Tasks;

use App\Actions\Activity\RecordActivity;
use App\Actions\Audit\RecordAuditLog;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class UpdateTask
{
    public function __construct(private RecordAuditLog $recordAuditLog, private RecordActivity $recordActivity, private ResolveTaskRelease $resolveTaskRelease) {}

    /** @param array<string, mixed> $attributes */
    public function handle(User $actor, Task $task, array $attributes): Task
    {
        return DB::transaction(function () use ($actor, $task, $attributes): Task {
            $mentionedUserIds = $attributes['mentioned_user_ids'] ?? null;
            $attributes = Arr::except($attributes, ['mentioned_user_ids']);
            if (array_key_exists('release_id', $attributes) || array_key_exists('module_id', $attributes) || array_key_exists('milestone_id', $attributes)) {
                $attributes['release_id'] = $this->resolveTaskRelease->handle($task->project, $attributes, $task);
            }
            $before = $task->only(array_keys($attributes));
            if ($mentionedUserIds !== null) {
                $before['mentioned_user_ids'] = $task->mentionedUsers()->orderBy('users.id')->pluck('users.id')->all();
            }
            $task->update($attributes);

            if ($mentionedUserIds !== null) {
                $previousMentionIds = $task->mentionedUsers()->pluck('users.id')->all();
                $task->mentionedUsers()->sync($mentionedUserIds);

                $task->mentionedUsers()->whereNotIn('users.id', $previousMentionIds)->get()->reject(fn (User $user): bool => $user->is($actor))->each(fn (User $user): mixed => $user->notify(new TaskNotification(
                    'mention',
                    'Anda ditandai pada Task',
                    $task->identifier.' · '.$task->title.' oleh '.$actor->name,
                    route('workspaces.projects.tasks.show', [$task->project->workspace, $task->project, $task]),
                )));
            }

            $this->recordAuditLog->handle(
                auditable: $task,
                action: 'task.updated',
                actor: $actor,
                workspace: $task->project->workspace,
                before: $before,
                after: array_merge($task->only(array_keys($attributes)), $mentionedUserIds !== null ? ['mentioned_user_ids' => collect($mentionedUserIds)->sort()->values()->all()] : []),
            );
            $updatedFields = array_keys($attributes);
            if ($mentionedUserIds !== null) {
                $updatedFields[] = 'mentioned_user_ids';
            }
            $this->recordActivity->handle($task, 'task.updated', $actor, $task->project->workspace, 'Task diperbarui.', ['fields' => $updatedFields]);

            return $task->fresh(['project', 'assignee', 'requester', 'creator', 'mentionedUsers:id,name']);
        });
    }
}
