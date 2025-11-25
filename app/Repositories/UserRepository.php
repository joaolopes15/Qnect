<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

class UserRepository extends BaseRepository
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    public function getPaginated(int $perPage): LengthAwarePaginator
    {
        return $this->model->orderBy('id', 'asc')->paginate($perPage);
    }

    public function create(array $data): User
    {
        $data['registration_date'] = $data['registration_date'] ?? now();
        $data['is_banned'] = $data['is_banned'] ?? false;

        return parent::create($data);
    }

    public function update(Model $user, array $data): bool
    {
        if (empty($data['password'])) {
             unset($data['password']);
        }

        return parent::update($user, $data);
    }

    public function getUserQuestions(User $user, int $perPage = 10)
    {
        return $user->questions()
            ->with('content')
            ->withCount('answers')
            ->with(['content' => fn($q) => $q->withCount('votes')])
            ->paginate($perPage);
    }

    public function getUserAnswers(User $user, int $perPage = 10)
    {
        return $user->answers()
            ->with('content')
            ->with('question.content')
            ->withCount('comments')
            ->with(['content' => fn($q) => $q->withCount('votes')])
            ->paginate($perPage);
    }
}
