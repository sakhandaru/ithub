<?php

use App\Actions\Workspaces\CreateWorkspace;
use App\Enums\SystemRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\WorkspaceMembership;
use Illuminate\Support\Facades\Notification;

test('only admins can access global management areas', function (): void {
    $admin = User::factory()->create(['system_role' => SystemRole::Admin]);
    $user = User::factory()->create(['system_role' => SystemRole::User]);

    $this->actingAs($admin)->get(route('admin.management', 'users'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/Users'));

    $this->actingAs($user)->get(route('admin.management', 'users'))->assertForbidden();
});

test('admins can update login roles but the last admin cannot be demoted', function (): void {
    $admin = User::factory()->create(['system_role' => SystemRole::Admin]);
    $user = User::factory()->create(['system_role' => SystemRole::User]);

    $this->actingAs($admin)->put(route('admin.users.role.update', $user), ['system_role' => SystemRole::Auditor->value])
        ->assertRedirect();
    expect($user->fresh()->system_role)->toBe(SystemRole::Auditor);

    $this->actingAs($admin)->put(route('admin.users.role.update', $admin), ['system_role' => SystemRole::User->value])
        ->assertSessionHasErrors('system_role');
});

test('admin management units includes project and member counts', function (): void {
    $admin = User::factory()->create(['system_role' => SystemRole::Admin]);
    app(CreateWorkspace::class)->handle($admin, 'Engineering', 'Asia/Jakarta');

    $this->actingAs($admin)->get(route('admin.management', 'units'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/Units')->where('section', 'units')
            ->where('units.0.memberships_count', 1)->where('units.0.projects_count', 0)
            ->has('units.0.leads')->has('units.0.archived_at'));
});

test('admin audit log uses the activity table data and paginates entries', function (): void {
    $admin = User::factory()->create(['system_role' => SystemRole::Admin]);
    $workspace = app(CreateWorkspace::class)->handle($admin, 'Engineering', 'Asia/Jakarta');
    AuditLog::factory()->count(10)->create(['workspace_id' => $workspace->id, 'actor_id' => $admin->id]);

    $this->actingAs($admin)->get(route('admin.management', 'audit-log'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/AuditLog')
            ->has('activities', 10)
            ->has('activities.0.entity')
            ->has('activities.0.workspace')
            ->missing('activities.0.before')
            ->where('activityPagination.total', 11)
            ->where('activityPagination.last_page', 2));
});

test('admins can filter users and open user details', function (): void {
    $admin = User::factory()->create(['system_role' => SystemRole::Admin]);
    $target = User::factory()->create(['name' => 'Rina Developer', 'email' => 'rina@example.com']);
    User::factory()->create(['name' => 'Other User', 'email' => 'other@example.com']);

    $this->actingAs($admin)->get(route('admin.management', ['section' => 'users', 'search' => 'Rina', 'user' => $target->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Users')
            ->where('filters.search', 'Rina')
            ->where('selectedUser.id', $target->id)
            ->has('users', 1));
});

test('admins can create and update a user account', function (): void {
    Notification::fake();
    $admin = User::factory()->create(['system_role' => SystemRole::Admin]);

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'email' => 'operator@example.com',
        'system_role' => SystemRole::User->value,
    ])->assertRedirect();

    $user = User::query()->where('email', 'operator@example.com')->firstOrFail();
    expect($user->is_active)->toBeTrue()
        ->and($user->name)->toBe('operator');
    Notification::assertNothingSent();

    $this->actingAs($admin)->patch(route('admin.users.profile.update', $user), [
        'name' => 'Updated Operator',
        'email' => 'updated@example.com',
    ])->assertRedirect();

    expect($user->fresh()->name)->toBe('Updated Operator')
        ->and($user->fresh()->email)->toBe('updated@example.com');
});

test('admins cannot deactivate themselves or the last active admin', function (): void {
    $admin = User::factory()->create(['system_role' => SystemRole::Admin]);
    $otherAdmin = User::factory()->create(['system_role' => SystemRole::Admin]);

    $this->actingAs($admin)->patch(route('admin.users.status.update', $admin), ['is_active' => false])
        ->assertSessionHasErrors('is_active');

    $otherAdmin->update(['is_active' => false]);

    $this->actingAs($admin)->patch(route('admin.users.status.update', $admin), ['is_active' => false])
        ->assertSessionHasErrors('is_active');
});

test('admins can delete another user but not themselves or the last active admin', function (): void {
    $admin = User::factory()->create(['system_role' => SystemRole::Admin]);
    $user = User::factory()->create();

    $this->actingAs($admin)->delete(route('admin.users.destroy', $user))
        ->assertRedirect(route('admin.management', ['section' => 'users']));

    expect(User::query()->find($user->id))->toBeNull();

    $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))
        ->assertSessionHasErrors('user');

    expect(User::query()->find($admin->id))->not->toBeNull();
});

test('activating a pending user adds them to the primary workspace', function (): void {
    $admin = User::factory()->create(['system_role' => SystemRole::Admin]);
    $workspace = app(CreateWorkspace::class)->handle($admin, 'Engineering', 'Asia/Jakarta');
    $user = User::factory()->create(['is_active' => false]);

    $this->actingAs($admin)->patch(route('admin.users.status.update', $user), ['is_active' => true])
        ->assertRedirect();

    expect($user->fresh()->is_active)->toBeTrue();
    expect(WorkspaceMembership::query()
        ->where('workspace_id', $workspace->id)
        ->where('user_id', $user->id)
        ->where('role', 'member')
        ->exists())->toBeTrue();
});

test('inactive users cannot log in', function (): void {
    $user = User::factory()->create(['is_active' => false]);

    $this->post(route('login.store'), ['username' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('username');

    expect(auth()->check())->toBeFalse();
});

test('admin user management paginates users', function (): void {
    $admin = User::factory()->create(['system_role' => SystemRole::Admin]);
    User::factory()->count(50)->create();

    $this->actingAs($admin)->get(route('admin.management', ['section' => 'users', 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('usersPagination.current_page', 2)
            ->where('usersPagination.total', 51)
            ->has('users', 1));
});

test('example', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('login'));
});
