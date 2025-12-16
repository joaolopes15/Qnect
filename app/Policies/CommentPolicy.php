<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CommentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Comment $comment): bool
    {
        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return !$user->is_banned;
    }

    public function vote(User $user, Comment $comment): bool
    {
        return false;
    }

    public function reply(User $user, Comment $comment): bool
    {
        return !$user->is_banned && !$comment->content->is_deleted;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Comment $comment)
    {
        return !$user->is_banned
            && !$comment->content->is_deleted
            && ($user->id == $comment->content->id_author || $user->isModeratorOrAdmin());
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Comment $comment): bool
    {
        return !$user->is_banned
            && !$comment->content->is_deleted
            && ($user->id == $comment->content->id_author || $user->isModeratorOrAdmin());
    }


    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Comment $comment): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Comment $comment): bool
    {
        return false;
    }
}
