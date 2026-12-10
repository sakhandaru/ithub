<?php

namespace App\Policies;

use App\Enums\ProjectRole;
use App\Enums\WorkspaceRole;
use App\Models\Project;
use App\Models\Task;
use App\Models\UnitLead;
use App\Models\User;

class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        return Project::query()->whereKey($task->project_id)->visibleTo($user)->exists();
    }

    public function create(User $user, Project $project): bool
    {
        return $user->canMutate()
            && ! $project->isArchived()
            && $this->canWorkInProject($user, $project);
    }

    public function update(User $user, Task $task): bool
    {
        return $user->canMutate()
            && ! $task->project->isArchived()
            && ($this->isProjectAdmin($user, $task->project)
                || ($this->isContributor($user, $task->project)
                    && ($task->assignee_id === $user->getKey() || $task->created_by_id === $user->getKey())));
    }

    public function transition(User $user, Task $task): bool
    {
        return $this->update($user, $task);
    }

    public function assign(User $user, Task $task): bool
    {
        return $user->canMutate()
            && ! $task->project->isArchived()
            && ($this->isProjectAdmin($user, $task->project)
                || $this->isContributor($user, $task->project)
                || UnitLead::query()->where('unit_id', $task->project->unit_id)->where('user_id', $user->id)->exists());
    }

    public function comment(User $user, Task $task): bool
    {
        return $user->canMutate()
            && ! $task->project->isArchived()
            && $this->canCommentInProject($user, $task->project);
    }

    public function attach(User $user, Task $task): bool
    {
        return $this->comment($user, $task);
    }

    private function canWorkInProject(User $user, Project $project): bool
    {
        return $this->projectRole($user, $project)?->canWorkOnTasks() === true
            || $this->workspaceIsAdmin($user, $project);
    }

    private function canCommentInProject(User $user, Project $project): bool
    {
        return $this->workspaceIsAdmin($user, $project)
            || $this->projectRole($user, $project)?->canComment() === true;
    }

    private function isProjectAdmin(User $user, Project $project): bool
    {
        return $this->workspaceIsAdmin($user, $project)
            || $this->projectRole($user, $project)?->canManageProject() === true;
    }

    private function isContributor(User $user, Project $project): bool
    {
        return $this->projectRole($user, $project)?->canWorkOnTasks() === true;
    }

    private function projectRole(User $user, Project $project): ?ProjectRole
    {
        $membership = $project->memberships()->whereBelongsTo($user)->first();

        return $membership === null
            ? null
            : ProjectRole::from((string) $membership->getRawOriginal('role'));
    }

    private function workspaceIsAdmin(User $user, Project $project): bool
    {
        return $project->workspace->memberships()
            ->where('user_id', $user->getKey())
            ->whereIn('role', [WorkspaceRole::Owner->value, WorkspaceRole::WorkspaceAdmin->value])
            ->exists();
    }
}
