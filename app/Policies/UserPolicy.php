<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $currentUser, User $user): bool
    {
        return $currentUser->id === $user->id || $currentUser->isAdmin();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $currentUser, ?User $user = null): bool
    {
        if ($user === null || $currentUser->id === $user->id) {
            return true;
        }
        
        return $currentUser->isAdmin();
    }

    public function promoteToModerator(User $currentUser, User $user): bool
    {
        return $currentUser->isAdmin() && $currentUser->id !== $user->id;
    }

    public function promoteToAdministrator(User $currentUser, User $user): bool
    {
        return $currentUser->isAdmin() && $currentUser->id !== $user->id;
    }

    public function demoteFromModerator(User $currentUser, User $user): bool
    {
        return $currentUser->isAdmin() && $currentUser->id !== $user->id;
    }

    public function demoteFromAdministrator(User $currentUser, User $user): bool
    {
        return $currentUser->isAdmin() && $currentUser->id !== $user->id;
    }

    public function ban(User $currentUser, User $user): bool
    {
        return $currentUser->isAdmin() && $currentUser->id !== $user->id;
    }

    public function unban(User $currentUser, User $user): bool
    {
        return $currentUser->isAdmin() && $currentUser->id !== $user->id;
    }
}
