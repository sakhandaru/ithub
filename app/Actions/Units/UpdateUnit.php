<?php

namespace App\Actions\Units;

use App\Actions\Audit\RecordAuditLog;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateUnit
{
    public function __construct(private RecordAuditLog $recordAuditLog) {}

    /** @param array<string, mixed> $attributes */
    public function handle(User $actor, Unit $unit, array $attributes): Unit
    {
        return DB::transaction(function () use ($actor, $unit, $attributes): Unit {
            $before = $unit->only(['name', 'description', 'default_assignee_id', 'default_status', 'default_priority', 'default_view']);
            $unit->update($attributes);

            $this->recordAuditLog->handle(
                auditable: $unit,
                action: 'unit.updated',
                actor: $actor,
                workspace: $unit->workspace,
                before: $before,
                after: $unit->only(['name', 'description', 'default_assignee_id', 'default_status', 'default_priority', 'default_view']),
            );

            return $unit;
        });
    }
}
