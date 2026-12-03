<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CapacityProfile;
use App\Models\Project;
use App\Models\Unit;
use App\Models\User;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminManagementController extends Controller
{
    public function __invoke(Request $request, ?string $section = 'overview'): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $allowedSections = ['overview', 'users', 'units', 'audit-log'];
        abort_unless(in_array($section, $allowedSections, true), 404);

        if ($section === 'audit-log') {
            $perPage = $request->integer('per_page', 10);
            if (! in_array($perPage, [10, 25, 50], true)) {
                $perPage = 10;
            }

            $auditPage = AuditLog::query()
                ->with(['actor:id,name,avatar', 'workspace:id,name'])
                ->latest('created_at')
                ->paginate($perPage)
                ->withQueryString();

            return Inertia::render('admin/AuditLog', [
                'activities' => $auditPage->getCollection()->map(function (AuditLog $audit): array {
                    $label = data_get($audit->after, 'name')
                        ?? data_get($audit->after, 'title')
                        ?? data_get($audit->before, 'name')
                        ?? data_get($audit->before, 'title')
                        ?? $audit->auditable_id;

                    return [
                        'id' => $audit->id,
                        'action' => $audit->action,
                        'created_at' => $audit->created_at->toIso8601String(),
                        'actor' => $audit->actor?->only(['id', 'name', 'avatar']),
                        'workspace' => $audit->workspace?->only(['name']),
                        'entity' => [
                            'type' => $audit->auditable_type ? class_basename($audit->auditable_type) : 'Sistem',
                            'label' => (string) $label,
                            'href' => null,
                        ],
                    ];
                })->values(),
                'activityPagination' => [
                    'current_page' => $auditPage->currentPage(),
                    'last_page' => $auditPage->lastPage(),
                    'total' => $auditPage->total(),
                    'from' => $auditPage->firstItem(),
                    'to' => $auditPage->lastItem(),
                    'previous_url' => $auditPage->previousPageUrl(),
                    'next_url' => $auditPage->nextPageUrl(),
                    'per_page' => $auditPage->perPage(),
                ],
            ]);
        }

        $search = trim($request->string('search')->toString());
        $role = $request->string('role')->toString();
        $status = $request->string('status', 'all')->toString();
        $usersQuery = User::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->when(in_array($role, ['admin', 'user', 'auditor'], true), fn ($query) => $query->where('system_role', $role))
            ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('name');
        $usersPage = $section === 'users'
            ? $usersQuery->paginate(50)->withQueryString()
            : null;
        $selectedId = $request->integer('user');
        $selectedUser = $selectedId > 0
            ? User::query()->with([
                'unitMemberships.unit.workspace:id,name',
                'projectMemberships.project.workspace:id,name',
                'managerRelationships.manager:id,name,email',
            ])->find($selectedId)
            : null;

        return Inertia::render(match ($section) {
            'users' => 'admin/Users',
            'units' => 'admin/Units',
            default => 'admin/Administration',
        }, [
            'section' => $section,
            'filters' => ['search' => $search, 'role' => $role, 'status' => $status, 'user' => $selectedUser?->id],
            'stats' => [
                'users' => User::query()->count(),
                'active_users' => User::query()->where('is_active', true)->count(),
                'units' => Unit::query()->count(),
                'projects' => Project::query()->whereNull('archived_at')->count(),
                'audit_events' => AuditLog::query()->count(),
            ],
            'users' => $usersPage?->getCollection()->values() ?? [],
            'usersPagination' => $usersPage ? [
                'current_page' => $usersPage->currentPage(),
                'last_page' => $usersPage->lastPage(),
                'total' => $usersPage->total(),
                'from' => $usersPage->firstItem(),
                'to' => $usersPage->lastItem(),
                'previous_url' => $usersPage->previousPageUrl(),
                'next_url' => $usersPage->nextPageUrl(),
            ] : null,
            'selectedUser' => $section === 'users' && $selectedUser ? [
                'id' => $selectedUser->id,
                'name' => $selectedUser->name,
                'username' => $selectedUser->username,
                'email' => $selectedUser->email,
                'uses_google_login' => $selectedUser->google_id !== null,
                'system_role' => $selectedUser->system_role->value,
                'is_active' => $selectedUser->is_active,
                'can_create_projects' => $selectedUser->can_create_projects,
                'created_at' => $selectedUser->created_at?->toIso8601String(),
                'units' => $selectedUser->unitMemberships->map(fn ($membership): array => [
                    'id' => $membership->id,
                    'unit_id' => $membership->unit_id,
                    'unit_name' => $membership->unit->name,
                    'workspace_id' => $membership->unit->workspace_id,
                ])->values(),
                'projects' => $selectedUser->projectMemberships->map(fn ($membership): array => [
                    'id' => $membership->id,
                    'project_id' => $membership->project_id,
                    'project_name' => $membership->project->name,
                    'project_identifier' => $membership->project->identifier,
                    'workspace_id' => $membership->project->workspace_id,
                    'role' => $membership->role->value,
                    'role_label' => $membership->role->label(),
                ])->values(),
                'manager' => $selectedUser->managerRelationships->first()?->manager?->only(['id', 'name', 'email']),
                'capacity' => CapacityProfile::query()->where('user_id', $selectedUser->id)->whereDate('week_start', CarbonImmutable::now()->startOfWeek(CarbonImmutable::MONDAY))->first()?->only(['week_start', 'points', 'reason']),
            ] : null,
            'managers' => $section === 'users' ? User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']) : [],
            'availableUnits' => $section === 'users' ? Unit::query()->with('workspace:id,name')->orderBy('name')->get(['id', 'workspace_id', 'name']) : [],
            'availableProjects' => $section === 'users' ? Project::query()->whereNull('archived_at')->with('workspace:id,name')->orderBy('name')->get(['id', 'workspace_id', 'name', 'identifier']) : [],
            'units' => $section === 'units' ? Unit::query()->with('leads.user:id,name,avatar')->withCount(['memberships', 'projects'])->orderBy('name')->get() : [],
            'workspaceId' => $section === 'units' ? Workspace::query()->value('id') : null,
        ]);
    }
}
