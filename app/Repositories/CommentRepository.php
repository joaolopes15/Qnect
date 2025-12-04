<?php

namespace App\Repositories;

use App\Models\Comment;
use App\Models\Content;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;

class CommentRepository extends BaseRepository
{
    public function __construct(Comment $model)
    {
        parent::__construct($model);
    }


    public function createForAnswer(array $data, int $answerId): Comment
    {
        return $this->createCommentInternal($data, [
            'parent_answer_id' => $answerId,
            'parent_comment_id' => null
        ]);
    }


    public function createForComment(array $data, int $parentCommentId): Comment
    {
        return $this->createCommentInternal($data, [
            'parent_answer_id' => null,
            'parent_comment_id' => $parentCommentId
        ]);
    }

    protected function createCommentInternal(array $data, array $foreignKeys): Comment
    {
        return DB::transaction(function () use ($data, $foreignKeys) {
            $content = Content::create([
                'content_body'     => $data['content_body'],
                'id_author'        => Auth::id(),
                'creation_date'    => now()->toDateString(),
                'last_edited_date' => now()->toDateString(),
                'id_last_editor'   => Auth::id(),
                'is_deleted'       => false,
            ]);

            $commentData = array_merge([
                'id' => $content->id, 
            ], $foreignKeys);

            $comment = $this->model->create($commentData);

            $comment->load('content.author');
            
            return $comment;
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

    public function findByIdWithDetails(int $id): ?Comment
    {
        return $this->model
            ->with([
                'content.author',
                'votes',
                'replies.content.author' 
            ])
            ->find($id);
    }
}