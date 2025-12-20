<?php

namespace App\Policies;

use App\Models\Answer;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AnswerPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Answer $answer): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return !$user->is_banned;
    }

    public function vote(User $user, Answer $answer): bool
    {
        return !$user->is_banned && !$answer->content->is_deleted;
    }

    public function reply(User $user, Answer $answer): bool
    {
        return !$user->is_banned && !$answer->content->is_deleted;
    }


    public function accept(User $user, Answer $answer): bool
    {
        if ($user->is_banned) {
            return false;
        }

        if ($answer->content->is_deleted) {
            return false;
        }

        if ($answer->question->content->is_deleted) {
            return false;
        }

        return $user->id === $answer->question->content->id_author;
    }

    public function unaccept(User $user, Answer $answer): bool
    {
        if ($user->is_banned) {
            return false;
        }

        if ($answer->question->content->is_deleted) {
            return false;
        }

        return $user->id === $answer->question->content->id_author;
    }

    public function update(User $user, Answer $answer)
    {
        return !$user->is_banned
            && !$answer->content->is_deleted
            && ($user->id == $answer->content->id_author || $user->isModerator());
    }

    public function delete(User $user, Answer $answer): bool
    {
        return !$user->is_banned
            && !$answer->content->is_deleted
            && ($user->id == $answer->content->id_author || $user->isModerator());
    }

    public function restore(User $user, Answer $answer): bool
    {
        return false;
    }

    public function forceDelete(User $user, Answer $answer): bool
    {
        return false;
    }
}