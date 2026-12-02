<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCapacityProfileRequest;
use App\Models\CapacityProfile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class CapacityProfileController extends Controller
{
    public function update(UpdateCapacityProfileRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $weekStart = CarbonImmutable::parse($data['week_start'])->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
        CapacityProfile::query()->updateOrCreate(
            ['user_id' => $user->id, 'week_start' => $weekStart],
            ['points' => $data['points'], 'reason' => $data['reason'] ?? null],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kapasitas mingguan diperbarui.']);

        return back();
    }
}
