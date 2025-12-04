<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    public function create(User $user): bool
    {
        return !$user->is_banned;
    }

    public function update(User $user, Comment $comment): bool
    {
        return $user->id === $comment->content->id_author
            && !$comment->content->is_deleted;
    }


    public function delete(User $user, Comment $comment): bool
    {
        return ($user->id === $comment->content->id_author || $user->isAdmin())
            && !$comment->content->is_deleted;
    }


    public function reply(User $user, Comment $comment): bool
    {
        return !$comment->content->is_deleted && !$user->is_banned;
    }
}