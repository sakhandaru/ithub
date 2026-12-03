<?php

namespace App\Models;

use App\Enums\SystemRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string|null $username
 * @property string|null $avatar
 * @property string|null $email
 * @property string|null $google_id
 * @property SystemRole $system_role
 * @property bool $is_active
 * @property bool $can_create_projects
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property string|null $active_workspace_id
 * @property string|null $active_unit_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'username', 'avatar', 'email', 'google_id', 'password', 'system_role', 'is_active', 'can_create_projects'])]
#[Hidden(['password', 'google_id', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable;

    protected function avatar(): Attribute
    {
        return Attribute::get(function (?string $value): ?string {
            if ($value === null || $value === '') {
                return null;
            }

            $path = parse_url($value, PHP_URL_PATH) ?: $value;

            if (str_starts_with($path, '/storage/avatars/')) {
                return $path;
            }

            if (str_starts_with($path, 'avatars/')) {
                return '/storage/'.$path;
            }

            return $value;
        });
    }

    /** @return BelongsTo<Workspace, $this> */
    public function activeWorkspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'active_workspace_id');
    }

    /** @return BelongsTo<Unit, $this> */
    public function activeUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'active_unit_id');
    }

    /** @return HasMany<WorkspaceMembership, $this> */
    public function workspaceMemberships(): HasMany
    {
        return $this->hasMany(WorkspaceMembership::class);
    }

    /** @return BelongsToMany<Workspace, $this> */
    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'workspace_memberships')
            ->withPivot(['id', 'role', 'invited_by_id', 'joined_at'])
            ->withTimestamps();
    }

    /** @return HasMany<UnitMembership, $this> */
    public function unitMemberships(): HasMany
    {
        return $this->hasMany(UnitMembership::class);
    }

    /** @return BelongsToMany<Unit, $this> */
    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class, 'unit_memberships')
            ->withPivot(['id', 'added_by_id'])
            ->withTimestamps();
    }

    /** @return HasMany<ProjectMembership, $this> */
    public function projectMemberships(): HasMany
    {
        return $this->hasMany(ProjectMembership::class);
    }

    /** @return BelongsToMany<Project, $this> */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_memberships')
            ->withPivot(['id', 'role', 'added_by_id', 'joined_at'])
            ->withTimestamps();
    }

    /** @return HasMany<SavedView, $this> */
    public function savedViews(): HasMany
    {
        return $this->hasMany(SavedView::class);
    }

    /** @return HasMany<Task, $this> */
    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assignee_id');
    }

    /** @return HasMany<Task, $this> */
    public function requestedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'requester_id');
    }

    /** @return HasMany<Task, $this> */
    public function createdTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'created_by_id');
    }

    /** @return HasMany<ManagerRelationship, $this> */
    public function managerRelationships(): HasMany
    {
        return $this->hasMany(ManagerRelationship::class);
    }

    /** @return HasMany<ManagerRelationship, $this> */
    public function directReports(): HasMany
    {
        return $this->hasMany(ManagerRelationship::class, 'manager_id');
    }

    /** @return HasMany<CapacityProfile, $this> */
    public function capacityProfiles(): HasMany
    {
        return $this->hasMany(CapacityProfile::class);
    }

    /** @return HasMany<DailyPlan, $this> */
    public function dailyPlans(): HasMany
    {
        return $this->hasMany(DailyPlan::class);
    }

    /** @return HasMany<TaskBlocker, $this> */
    public function openedBlockers(): HasMany
    {
        return $this->hasMany(TaskBlocker::class, 'opened_by_id');
    }

    /** @return HasMany<UnitLead, $this> */
    public function unitLeadAssignments(): HasMany
    {
        return $this->hasMany(UnitLead::class);
    }

    public function isAdmin(): bool
    {
        return $this->system_role === SystemRole::Admin;
    }

    public function isAuditor(): bool
    {
        return $this->system_role === SystemRole::Auditor;
    }

    public function canMutate(): bool
    {
        return ! $this->isAuditor();
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasMany<Attachment, $this> */
    public function uploadedAttachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'uploaded_by_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'system_role' => SystemRole::class,
            'is_active' => 'boolean',
            'can_create_projects' => 'boolean',
        ];
    }
}
