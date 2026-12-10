<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tutorial_chapter_id', 'user_id', 'completed_at'])]
class TutorialChapterCompletion extends Model
{
    use HasUlids;

    protected function casts(): array
    {
        return ['completed_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<TutorialChapter, $this> */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(TutorialChapter::class, 'tutorial_chapter_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
