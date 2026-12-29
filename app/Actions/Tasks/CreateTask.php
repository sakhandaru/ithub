<?php

namespace App\Actions\Tasks;

use App\Actions\Activity\RecordActivity;
use App\Actions\Attachments\StoreAttachment;
use App\Actions\Audit\RecordAuditLog;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class CreateTask
{
    public function __construct(private RecordAuditLog $recordAuditLog, private RecordActivity $recordActivity, private ResolveTaskRelease $resolveTaskRelease, private StoreAttachment $storeAttachment) {}

    /** @param array<string, mixed> $attributes */
    public function handle(User $creator, Project $project, array $attributes): Task
    {
        return DB::transaction(function () use ($creator, $project, $attributes): Task {
            if (array_key_exists('release_id', $attributes) || array_key_exists('module_id', $attributes) || array_key_exists('milestone_id', $attributes)) {
                $attributes['release_id'] = $this->resolveTaskRelease->handle($project, $attributes);
            }
            $mentionedUserIds = $attributes['mentioned_user_ids'] ?? [];
            $labelIds = $attributes['label_ids'] ?? [];
            /** @var array<int, UploadedFile> $files */
            $files = array_values($attributes['attachments'] ?? []);
            $newLabelName = trim((string) ($attributes['new_label'] ?? ''));
            $attributes = Arr::except($attributes, ['mentioned_user_ids', 'label_ids', 'new_label', 'attachments']);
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
            $replacements = [];
            foreach ($files as $index => $file) {
                $attachment = $this->storeAttachment->handle($creator, $task, $file);
                $parameters = [$lockedProject->workspace, $lockedProject, $task, $attachment];
                $replacements[$index] = str_starts_with($attachment->mime_type, 'image/') ? [
                    'type' => 'taskImage',
                    'attrs' => [
                        'src' => route('workspaces.projects.tasks.attachments.preview', $parameters, false),
                        'alt' => $attachment->original_name,
                        'attachmentId' => $attachment->id,
                    ],
                ] : [
                    'type' => 'taskFile',
                    'attrs' => [
                        'href' => route('workspaces.projects.tasks.attachments.download', $parameters, false),
                        'label' => $attachment->original_name,
                        'attachmentId' => $attachment->id,
                    ],
                ];
            }

            if (str_contains((string) $task->description, '"taskPendingFile"')) {
                $document = json_decode((string) $task->description, true);
                if (is_array($document)) {
                    $task->forceFill(['description' => json_encode($this->replacePendingFiles($document, $replacements), JSON_THROW_ON_ERROR)])->save();
                }
            }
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

    /** @param array<string, mixed> $node
     * @param  array<int, array{type: string, attrs: array<string, string>}>  $replacements
     * @return array<string, mixed>
     */
    private function replacePendingFiles(array $node, array $replacements): array
    {
        if (($node['type'] ?? null) === 'taskPendingFile') {
            $index = $node['attrs']['index'] ?? null;

            return is_int($index) && isset($replacements[$index]) ? $replacements[$index] : ['type' => 'text', 'text' => (string) ($node['attrs']['name'] ?? 'Lampiran')];
        }

        if (isset($node['content']) && is_array($node['content'])) {
            $node['content'] = array_map(fn (array $child): array => $this->replacePendingFiles($child, $replacements), $node['content']);
        }

        return $node;
    }
}
