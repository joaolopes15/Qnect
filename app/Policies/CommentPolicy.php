<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CommentPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Comment $comment): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function vote(User $user, Comment $comment): bool
    {
        return false;
    }

    public function reply(User $user, Comment $comment): bool
    {
        return !$comment->content->is_deleted;
    }

    public function update(User $user, Comment $comment)
    {
        return !$comment->content->is_deleted
            && ($user->id == $comment->content->id_author);
    }

    public function delete(User $user, Comment $comment): bool
    {
        return !$comment->content->is_deleted
            && ($user->id == $comment->content->id_author || $user->isModerator());
    }

    public function restore(User $user, Comment $comment): bool
    {
        return false;
    }

    public function forceDelete(User $user, Comment $comment): bool
    {
        return false;
    }
}