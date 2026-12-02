<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'plan_date'])]
class DailyPlan extends Model
{
    use HasUlids;

    protected function casts(): array
    {
        return ['plan_date' => 'immutable_date'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<DailyPlanItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(DailyPlanItem::class)->orderBy('position');
    }
}
