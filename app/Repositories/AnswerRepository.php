<?php

namespace App\Repositories;

use App\Models\Vote;
use App\Models\Answer;
use App\Models\Content;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;

class AnswerRepository extends BaseRepository
{
    public function __construct(Answer $model)
    {
        parent::__construct($model);
    }

    public function createForQuestion(array $data, int $questionId): Answer
    {
        return DB::transaction(function () use ($data, $questionId) {
            $content = Content::create([
                'content_body'     => $data['content_body'],
                'id_author'        => Auth::id(),
                'creation_date'    => now()->toDateString(),
                'last_edited_date' => now()->toDateString(),
                'id_last_editor'   => Auth::id(),
                'is_deleted'       => false,
            ]);

            $answer = $this->model->create([
                'id'          => $content->id,
                'id_question' => $questionId,
            ]);

            Vote::create([
                'value'      => '+1',             
                'date'       => now()->toDateString(),
                'id_voter'   => Auth::id(),
                'id_content' => $content->id,
            ]);

            return $answer;
        });
    }

    public function update(Model $model, array $data): bool
    {
        return DB::transaction(function () use ($model, $data) {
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
            return $model->content->update([
                'is_deleted'       => true,
                'content_body'     => '[deleted]',
                'id_last_editor'   => Auth::id(),
                'last_edited_date' => now()->toDateString(),
            ]);
        });
    }

    public function findByIdWithDetails(int $id): ?Answer
    {
        return $this->model
            ->with([
                'content.author',      
                'question.content',     
                'votes',                
                'comments.content.author', 
                'comments.votes',          
                'comments.replies.content.author', 
                'comments.replies.votes'
            ])
            ->find($id);
    }
}
