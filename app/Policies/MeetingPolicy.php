<?php

namespace App\Policies;

use App\Models\Meeting;
use App\Models\User;

class MeetingPolicy
{
    public function view(User $user, Meeting $meeting): bool
    {
        return ($user->isAdmin() && $meeting->workspace_id === $user->active_workspace_id) || $meeting->created_by_id === $user->getKey()
            || $meeting->participants()->whereKey($user->getKey())->exists()
            || $meeting->units()->whereHas('memberships', fn ($query) => $query->whereBelongsTo($user))->exists()
            || ($meeting->project_id !== null && $user->can('view', $meeting->project));
    }

    public function update(User $user, Meeting $meeting): bool
    {
        return $user->canMutate() && ($meeting->created_by_id === $user->getKey()
            || $meeting->participants()->whereKey($user->getKey())->exists());
    }
}
