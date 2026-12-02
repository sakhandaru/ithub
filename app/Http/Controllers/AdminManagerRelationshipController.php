<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditLog;
use App\Http\Requests\UpdateManagerRelationshipRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AdminManagerRelationshipController extends Controller
{
    public function update(UpdateManagerRelationshipRequest $request, User $user, RecordAuditLog $recordAuditLog): RedirectResponse
    {
        $data = $request->validated();
        $start = CarbonImmutable::parse($data['starts_at'])->startOfDay();

        DB::transaction(function () use ($data, $request, $recordAuditLog, $start, $user): void {
            $active = $user->managerRelationships()->whereNull('ends_at')->latest('starts_at')->first();
            if ($active) {
                $active->update(['ends_at' => $start->subDay()->toDateString()]);
            }

            $after = ['manager_id' => null, 'starts_at' => $start->toDateString()];
            if ($data['manager_id'] !== null) {
                $relationship = $user->managerRelationships()->create([
                    'manager_id' => $data['manager_id'],
                    'starts_at' => $start->toDateString(),
                ]);
                $after['manager_id'] = $relationship->manager_id;
            }

            $recordAuditLog->handle(
                auditable: $user,
                action: 'user.manager_relationship.updated',
                actor: $request->user(),
                workspace: null,
                after: $after,
            );
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'People Manager diperbarui.']);

        return back();
    }
}
