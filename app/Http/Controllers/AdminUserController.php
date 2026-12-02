<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditLog;
use App\Enums\SystemRole;
use App\Http\Requests\StoreAdminUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;

class AdminUserController extends Controller
{
    public function store(StoreAdminUserRequest $request, RecordAuditLog $recordAuditLog): RedirectResponse
    {
        $data = $request->validated();
        $user = User::query()->create([
            'name' => $data['name'] ?? Str::before($data['email'], '@'),
            'email' => $data['email'],
            'password' => Str::random(64),
            'system_role' => SystemRole::from($data['system_role']),
            'is_active' => true,
        ]);
        $recordAuditLog->handle(
            auditable: $user,
            action: 'user.created',
            actor: $request->user(),
            workspace: null,
            after: ['name' => $user->name, 'email' => $user->email, 'system_role' => $user->system_role->value],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Email user diizinkan. User dapat masuk menggunakan Google.']);

        return to_route('admin.management', ['section' => 'users', 'user' => $user->id]);
    }
}
