<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDailyPlanItemRequest;
use App\Http\Requests\UpdateDailyPlanItemRequest;
use App\Models\DailyPlan;
use App\Models\DailyPlanItem;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class DailyPlanController extends Controller
{
    public function store(StoreDailyPlanItemRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $planDate = CarbonImmutable::parse($data['plan_date'])->startOfDay();
        $plan = DailyPlan::query()
            ->where('user_id', $request->user()->id)
            ->whereDate('plan_date', $planDate)
            ->first();

        if ($plan === null) {
            $plan = DailyPlan::query()->create([
                'user_id' => $request->user()->id,
                'plan_date' => $planDate,
            ]);
        }
        $position = (int) $plan->items()->max('position') + 1;
        $plan->items()->firstOrCreate(
            ['task_id' => $data['task_id']],
            ['category' => $data['category'] ?? 'supporting', 'position' => $position],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Task ditambahkan ke rencana hari ini.']);

        return back();
    }

    public function update(UpdateDailyPlanItemRequest $request, DailyPlanItem $item): RedirectResponse
    {
        $item->update($request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rencana kerja diperbarui.']);

        return back();
    }

    public function destroy(UpdateDailyPlanItemRequest $request, DailyPlanItem $item): RedirectResponse
    {
        $item->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Task dikeluarkan dari rencana.']);

        return back();
    }
}
