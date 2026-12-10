<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tutorial_id', 'title', 'content', 'position'])]
class TutorialChapter extends Model
{
    use HasUlids;

    /** @return BelongsTo<Tutorial, $this> */
    public function tutorial(): BelongsTo
    {
        return $this->belongsTo(Tutorial::class);
    }

    /** @return HasMany<TutorialChapterCompletion, $this> */
    public function completions(): HasMany
    {
        return $this->hasMany(TutorialChapterCompletion::class);
    }
}
