<?php

namespace App\Repositories;

use App\Models\Comment;
use App\Models\Content;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;

class CommentRepository extends BaseRepository
{
    public function __construct(Comment $model)
    {
        parent::__construct($model);
    }

    /** Create comment for an answer */
    public function createForAnswer(string $body, int $answerId): Comment
    {
        return DB::transaction(function () use ($body, $answerId) {
            $timestamp = now();

            $content = Content::create([
                'content_body'     => $body,
                'id_author'        => Auth::id(),
                'creation_date'    => $timestamp,
                'last_edited_date' => $timestamp,
                'id_last_editor'   => Auth::id(),
                'is_deleted'       => false,
            ]);

            return $this->model->create([
                'id'                 => $content->id,
                'parent_answer_id'   => $answerId,
                'parent_comment_id'  => null,
            ]);
        });
    }

    /** Create comment to another comment */
    public function createForComment(string $body, int $parentCommentId): Comment
    {
        return DB::transaction(function () use ($body, $parentCommentId) {
            $timestamp = now();

            $content = Content::create([
                'content_body'     => $body,
                'id_author'        => Auth::id(),
                'creation_date'    => $timestamp,
                'last_edited_date' => $timestamp,
                'id_last_editor'   => Auth::id(),
                'is_deleted'       => false,
            ]);

            return $this->model->create([
                'id'                 => $content->id,
                'parent_answer_id'   => null,
                'parent_comment_id'  => $parentCommentId,
            ]);
        });
    }

    /** Update comment content */
    public function update(Model $model, array $data): bool
    {
        return $model->content->update([
            'content_body'     => $data['content_body'],
            'last_edited_date' => now(),
            'id_last_editor'   => Auth::id(),
        ]);
    }

    /** Soft delete comment */
    public function delete(Model $model): bool
    {
        return $model->content->update([
            'content_body'     => '[deleted]',
            'is_deleted'       => true,
            'last_edited_date' => now(),
            'id_last_editor'   => Auth::id(),
        ]);
    }
}
