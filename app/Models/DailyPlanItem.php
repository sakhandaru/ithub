<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['daily_plan_id', 'task_id', 'category', 'state', 'position', 'carried_over_to'])]
class DailyPlanItem extends Model
{
    use HasUlids;

    protected function casts(): array
    {
        return ['position' => 'integer', 'carried_over_to' => 'immutable_date'];
    }

    /** @return BelongsTo<DailyPlan, $this> */
    public function dailyPlan(): BelongsTo
    {
        return $this->belongsTo(DailyPlan::class);
    }

    /** @return BelongsTo<Task, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
