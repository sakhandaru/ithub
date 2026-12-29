<?php

namespace App\Actions\Comments;

use App\Actions\Activity\RecordActivity;
use App\Models\Comment;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateComment
{
    public function __construct(private RecordActivity $recordActivity) {}

    /** @param array<int, int|string> $mentionedUserIds */
    public function handle(User $actor, Task $task, string $body, array $mentionedUserIds = []): Comment
    {
        return DB::transaction(function () use ($actor, $task, $body, $mentionedUserIds): Comment {
            $comment = $task->comments()->create(['user_id' => $actor->getKey(), 'body' => $body]);
            $this->recordActivity->handle($task, 'task.comment.created', $actor, $task->project->workspace, 'Komentar ditambahkan.', ['comment_id' => $comment->id]);
            $mentionedIds = collect($mentionedUserIds)->map(fn (int|string $id): int => (int) $id)->unique()->all();
            $mentionedRecipients = User::query()->whereKey($mentionedIds)->get()->reject(fn (User $user): bool => $user->is($actor));
            $recipients = collect([$task->assignee, $task->requester, $task->creator])
                ->filter()
                ->unique('id')
                ->reject(fn (User $user): bool => $user->is($actor) || in_array((int) $user->getKey(), $mentionedIds, true));
            $url = route('workspaces.projects.tasks.show', [$task->project->workspace, $task->project, $task]);

            $mentionedRecipients->each(fn (User $user) => $user->notify(new TaskNotification(
                'mention',
                'Anda disebut dalam komentar',
                $task->identifier.' · '.$task->title.' oleh '.$actor->name,
                $url,
            )));
            $recipients->each(fn (User $user) => $user->notify(new TaskNotification(
                'comment',
                $actor->name.' menambahkan komentar',
                $task->identifier.' · '.$task->title.': '.$this->commentExcerpt($comment->body),
                $url,
            )));

            return $comment->load('user');
        });
    }

    private function commentExcerpt(string $body): string
    {
        $document = json_decode($body, true);
        if (! is_array($document) || ($document['type'] ?? null) !== 'doc') {
            return Str::of($body)->squish()->limit(160)->toString();
        }

        $text = [];
        $collectText = static function (array $node) use (&$collectText, &$text): void {
            if (($node['type'] ?? null) === 'text' && is_string($node['text'] ?? null)) {
                $text[] = $node['text'];
            }

            foreach ($node['content'] ?? [] as $child) {
                if (is_array($child)) {
                    $collectText($child);
                }
            }
        };
        $collectText($document);

        return Str::of($text === [] ? 'Lampiran' : implode(' ', $text))->squish()->limit(160)->toString();
    }
}
