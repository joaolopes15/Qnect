<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class QuestionPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Question $question): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return !$user->is_banned;
    }

    public function vote(User $user, Question $question): bool
    {
        return !$user->is_banned && !$question->content->is_deleted;
    }

    public function update(User $user, Question $question)
    {
        return !$user->is_banned
            && !$question->content->is_deleted
            && ($user->id == $question->content->id_author);
    }

    public function editTags(User $user, Question $question): bool
    {
        return !$user->is_banned 
            && !$question->content->is_deleted 
            && ($user->id == $question->content->id_author || $user->isModerator());
    }

    public function delete(User $user, Question $question)
    {
        return !$user->is_banned
            && !$question->content->is_deleted
            && ($user->id == $question->content->id_author || $user->isModerator());
    }

    public function restore(User $user, Question $question): bool
    {
        return false;
    }

    public function forceDelete(User $user, Question $question): bool
    {
        return false;
    }
}