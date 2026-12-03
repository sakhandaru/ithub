<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditLog;
use App\Enums\SystemRole;
use App\Http\Requests\DeleteAdminUserRequest;
use App\Http\Requests\StoreAdminUserRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AdminUserController extends Controller
{
    public function destroy(DeleteAdminUserRequest $request, User $user, RecordAuditLog $recordAuditLog): RedirectResponse
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => 'Anda tidak dapat menghapus akun sendiri.']);
        }

        if ($user->isAdmin() && $user->is_active && User::query()->where('system_role', SystemRole::Admin->value)->where('is_active', true)->count() === 1) {
            throw ValidationException::withMessages(['user' => 'Sistem harus memiliki minimal satu Admin aktif.']);
        }

        try {
            DB::transaction(function () use ($recordAuditLog, $request, $user): void {
                $recordAuditLog->handle(
                    auditable: $user,
                    action: 'user.deleted',
                    actor: $request->user(),
                    workspace: null,
                    before: [
                        'name' => $user->name,
                        'username' => $user->username,
                        'email' => $user->email,
                        'system_role' => $user->system_role->value,
                    ],
                );
                $user->delete();
            });
        } catch (QueryException) {
            throw ValidationException::withMessages(['user' => 'Pengguna masih memiliki riwayat yang tidak dapat dihapus. Nonaktifkan akun ini saja.']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengguna dihapus.']);

        return to_route('admin.management', ['section' => 'users']);
    }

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
