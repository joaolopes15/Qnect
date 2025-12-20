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
        return $this->model
            ->where('username', 'NOT LIKE', 'deleted-%')
            ->orderBy('id', 'asc')
            ->paginate($perPage);
    }

    public function search(string $term, int $limit = 10)
    {
        if (empty(trim($term))) {
            return collect([]);
        }

        return $this->model
            ->where('username', 'NOT LIKE', 'deleted-%')
            ->where('username', 'ILIKE', '%' . $term . '%')
            ->limit($limit)
            ->get();
    }

    public function searchPaginated(string $term, int $perPage = 10)
    {
        if (empty(trim($term))) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage);
        }

        return $this->model
            ->where('username', 'NOT LIKE', 'deleted-%')
            ->where('username', 'ILIKE', '%' . $term . '%')
            ->paginate($perPage, ['*'], 'users_page')
            ->withQueryString();
    }

    public function create(array $data): User
    {
        $data['registration_date'] = $data['registration_date'] ?? now();
        $data['is_banned'] = $data['is_banned'] ?? false;

        $isOauth = ! empty($data['id_oauth']);
        if (! $isOauth && (empty($data['password']) || is_null($data['password']))) {
            throw new \InvalidArgumentException('Password is required for non-OAuth users.');
        }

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
            ->join('content', 'question.id', '=', 'content.id')
            ->leftJoin('vote', 'content.id', '=', 'vote.id_content')
            ->select('question.*')
            ->selectRaw("COALESCE(SUM(CASE vote.value WHEN '+1' THEN 1 WHEN '-1' THEN -1 END), 0) as vote_count")
            ->groupBy('question.id')
            ->with(['content.author', 'tags', 'votes'])
            ->paginate($perPage);
    }

    public function getUserAnswers(User $user, int $perPage = 10)
    {
        $answers = $user->answers()
            ->with(['question.content', 'content.author', 'content.votes'])
            ->withCount('comments')
            ->paginate($perPage);

        $answers->each(function ($answer) {
            $answer->content->votes_count = $answer->content->votes->sum(function ($vote) {
                return $vote->value === '+1' ? 1 : ($vote->value === '-1' ? -1 : 0);
            });
        });

        return $answers;
    }

    public function getAllUserQuestions(User $user)
    {
        return $user->questions()
            ->join('content', 'question.id', '=', 'content.id')
            ->leftJoin('vote', 'content.id', '=', 'vote.id_content')
            ->select('question.*')
            ->selectRaw("COALESCE(SUM(CASE vote.value WHEN '+1' THEN 1 WHEN '-1' THEN -1 END), 0) as vote_count")
            ->groupBy('question.id')
            ->with(['content.author', 'tags', 'votes'])
            ->get();
    }

    public function getAllUserAnswers(User $user)
    {
        $answers = $user->answers()
            ->with(['question.content', 'content.author', 'content.votes'])
            ->withCount('comments')
            ->get();

        $answers->each(function ($answer) {
            $answer->content->votes_count = $answer->content->votes->sum(function ($vote) {
                return $vote->value === '+1' ? 1 : ($vote->value === '-1' ? -1 : 0);
            });
        });

        return $answers;
    }

    public function deleteAccount(User $user): bool
    {
        $data = [
            'username' => 'deleted-' . $user->id,
            'email' => $user->email . '-deleted',
            'password' => null,
            'profile_picture' => null,
            'id_oauth' => null,
        ];

        return parent::update($user, $data);
    }
}
