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
        return false;
    }

    public function vote(User $user, Answer $answer): bool
    {
        return !$answer->content->is_deleted;
    }

    public function reply(User $user, Answer $answer): bool
    {
        return !$answer->content->is_deleted;
    }

    public function update(User $user, Answer $answer)
    {
        return !$answer->content->is_deleted
            && ($user->id == $answer->content->id_author);
    }

    public function delete(User $user, Answer $answer): bool
    {
        return !$answer->content->is_deleted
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