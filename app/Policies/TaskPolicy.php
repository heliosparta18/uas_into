<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    /**
     * Determine whether the user can view any tasks.
     */
    public function viewAny(User $user): bool
    {
        return $this->tokenHasAbility($user, 'tasks:read');
    }

    /**
     * Determine whether the user can view the task.
     */
    public function view(User $user, Task $task): bool
    {
        if (! $this->tokenHasAbility($user, 'tasks:read')) {
            return false;
        }

        return $user->isAdmin() || $task->user_id === $user->id;
    }

    /**
     * Determine whether the user can create tasks.
     */
    public function create(User $user): bool
    {
        return $this->tokenHasAbility($user, 'tasks:create');
    }

    /**
     * Determine whether the user can update the task.
     */
    public function update(User $user, Task $task): bool
    {
        if (! $this->tokenHasAbility($user, 'tasks:update')) {
            return false;
        }

        return $user->isAdmin() || $task->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the task.
     */
    public function delete(User $user, Task $task): bool
    {
        if (! $this->tokenHasAbility($user, 'tasks:delete')) {
            return false;
        }

        return $user->isAdmin() || $task->user_id === $user->id;
    }

    /**
     * Check Sanctum token ability when an API token is attached, or allow when no token is present (e.g. unit tests).
     */
    private function tokenHasAbility(User $user, string $ability): bool
    {
        if ($user->currentAccessToken() === null) {
            return true;
        }

        return $user->tokenCan($ability);
    }
}
