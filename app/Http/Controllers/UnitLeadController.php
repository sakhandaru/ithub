<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditLog;
use App\Http\Requests\StoreUnitLeadRequest;
use App\Models\Unit;
use App\Models\UnitLead;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class UnitLeadController extends Controller
{
    public function store(StoreUnitLeadRequest $request, Workspace $workspace, Unit $unit, RecordAuditLog $recordAuditLog): RedirectResponse
    {
        $lead = $unit->leads()->firstOrCreate(
            ['user_id' => $request->integer('user_id')],
            ['assigned_by_id' => $request->user()->id],
        );
        $recordAuditLog->handle(
            auditable: $lead,
            action: 'unit.lead.assigned',
            actor: $request->user(),
            workspace: $unit->workspace,
            after: ['unit_id' => $unit->id, 'user_id' => $lead->user_id],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Unit Lead ditambahkan.']);

        return back();
    }

    public function destroy(Workspace $workspace, Unit $unit, UnitLead $lead, RecordAuditLog $recordAuditLog): RedirectResponse
    {
        abort_unless($lead->unit_id === $unit->id, 404);
        $recordAuditLog->handle(
            auditable: $lead,
            action: 'unit.lead.removed',
            actor: request()->user(),
            workspace: $unit->workspace,
            before: ['unit_id' => $unit->id, 'user_id' => $lead->user_id],
        );
        $lead->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Unit Lead dihapus.']);

        return back();
    }
}
