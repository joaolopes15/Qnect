<?php

namespace App\Repositories;

use App\Models\Content;
use App\Models\Question;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;

class QuestionRepository extends BaseRepository
{
    public function __construct(Question $model)
    {
        parent::__construct($model);
    }

    public function getFeed(int $perPage, string $sort, ?string $tag)
    {
        $query = $this->model->query()
            ->join('content', 'question.id', '=', 'content.id')
            ->leftJoin('vote', 'content.id', '=', 'vote.id_content')
            ->select('question.id', 'question.title', 'content.content_body', 'content.id_author', 'content.creation_date')
            ->selectRaw("COALESCE(SUM(CASE vote.value WHEN '+1' THEN 1 WHEN '-1' THEN -1 END), 0) as votes")
            ->groupBy('question.id', 'question.title', 'content.content_body', 'content.id_author', 'content.creation_date')
            ->with(['content.author', 'tags']);

        if ($sort === 'votes') {
            $query->orderByDesc('votes');
        } else {
            $query->orderByDesc('content.creation_date');
        }

        if ($tag) {
            $query->whereHas('tags', function ($q) use ($tag) {
                $q->where('name', $tag);
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function findByIdWithDetails(int $id): ?Question
    {
        $question = $this->model->with([
            'content.author', 
            'tags', 
            'answers.content.author',
            'answers.votes'
        ])->find($id);

        if ($question) {
            // Sort answers by votes
            $sortedAnswers = $question->answers
                ->sortByDesc(function ($answer) {
                    return $answer->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1);
                });

            $question->setRelation('answers', $sortedAnswers->values());
        }

        return $question;
    }

    public function create(array $data): Question
    {
        return DB::transaction(function () use ($data) {
            $content = Content::create([
                'content_body'     => $data['content_body'],
                'id_author'        => Auth::id(),
                'creation_date'    => now()->toDateString(),
                'last_edited_date' => now()->toDateString(),
                'id_last_editor'   => Auth::id(),
                'is_deleted'       => false,
            ]);

            return $this->model->create([
                'id'    => $content->id,
                'title' => $data['title'],
            ]);
        });
    }

    public function update(Model $model, array $data): bool
    {
        return DB::transaction(function () use ($model, $data) {
            // Update Question-specific fields
            if (isset($data['title'])) {
                $model->update(['title' => $data['title']]);
            }

            // Update Content fields
            $contentData = [
                'last_edited_date' => now()->toDateString(),
                'id_last_editor'   => Auth::id(),
            ];

            if (isset($data['content_body'])) {
                $contentData['content_body'] = $data['content_body'];
            }

            return $model->content->update($contentData);
        });
    }

    public function delete(Model $model): bool
    {
        return DB::transaction(function () use ($model) {
            $model->content->update([
                'is_deleted'       => true,
                'content_body'     => '[deleted]',
                'id_last_editor'   => Auth::id(),
                'last_edited_date' => now()->toDateString(),
            ]);

            return $model->update([
                'title' => '[deleted]',
            ]);
        });
    }
}
