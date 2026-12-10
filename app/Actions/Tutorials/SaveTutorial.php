<?php

namespace App\Actions\Tutorials;

use App\Actions\Audit\RecordAuditLog;
use App\Models\Tutorial;
use App\Models\TutorialChapter;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaveTutorial
{
    public function __construct(private RecordAuditLog $recordAuditLog) {}

    /** @param array{title: string, summary?: ?string, is_published: bool|string|int, chapters: list<array{id?: ?string, title: string, content: string}>} $attributes */
    public function handle(User $actor, array $attributes, ?Tutorial $tutorial = null): Tutorial
    {
        return DB::transaction(function () use ($actor, $attributes, $tutorial): Tutorial {
            $before = $tutorial?->only(['title', 'summary', 'is_published']);
            $chapters = $attributes['chapters'];
            unset($attributes['chapters']);

            $attributes['slug'] = $this->uniqueSlug($attributes['title'], $tutorial);
            $attributes['is_published'] = (bool) $attributes['is_published'];

            if ($tutorial === null) {
                $tutorial = Tutorial::create([...$attributes, 'created_by_id' => $actor->getKey()]);
            } else {
                $tutorial->update($attributes);
            }

            $oldChapters = $tutorial->chapters()->get();
            $existingIds = collect($chapters)->pluck('id')->filter()->values();
            $existing = $oldChapters->keyBy('id');
            $unknownIds = $existingIds->diff($existing->keys());

            if ($unknownIds->isNotEmpty()) {
                throw ValidationException::withMessages(['chapters' => 'Salah satu chapter tidak termasuk dalam tutorial ini.']);
            }

            TutorialChapter::query()
                ->where('tutorial_id', $tutorial->getKey())
                ->increment('position', $oldChapters->count() + count($chapters) + 1);
            $retainedIds = [];

            foreach ($chapters as $index => $chapterData) {
                $chapterId = $chapterData['id'] ?? null;
                $chapterAttributes = [
                    'title' => $chapterData['title'],
                    'content' => $chapterData['content'],
                    'position' => $index + 1,
                ];

                if ($chapterId !== null) {
                    $chapter = $existing->get($chapterId);
                    $chapter->refresh();
                    $chapter->update($chapterAttributes);
                } else {
                    $chapter = $tutorial->chapters()->create($chapterAttributes);
                }

                $retainedIds[] = $chapter->getKey();
            }

            TutorialChapter::query()
                ->where('tutorial_id', $tutorial->getKey())
                ->whereNotIn('id', $retainedIds)
                ->delete();
            $tutorial->refresh();

            $this->recordAuditLog->handle(
                auditable: $tutorial,
                action: $before === null ? 'tutorial.created' : 'tutorial.updated',
                actor: $actor,
                workspace: null,
                before: $before,
                after: [...$tutorial->only(['title', 'summary', 'is_published']), 'chapter_count' => count($retainedIds)],
            );

            return $tutorial;
        });
    }

    private function uniqueSlug(string $title, ?Tutorial $tutorial): string
    {
        $baseSlug = Str::slug($title) ?: 'tutorial';
        $slug = $baseSlug;
        $suffix = 2;

        while (Tutorial::query()->where('slug', $slug)->when($tutorial, fn ($query) => $query->where('id', '!=', $tutorial->getKey()))->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
