<?php

namespace App\Repositories;

use App\Events\NewAnswerNotification as NewAnswerEvent;
use App\Models\Answer;
use App\Models\Content;
use App\Models\Notification;
use App\Models\Vote;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AnswerRepository extends BaseRepository
{
    public function __construct(Answer $model)
    {
        parent::__construct($model);
    }

    public function createForQuestion(array $data, int $questionId): Answer
    {
        return DB::transaction(function () use ($data, $questionId) {
            $timestamp = now();

            $content = Content::create([
                'content_body'     => $data['content_body'],
                'id_author'        => Auth::id(),
                'creation_date'    => $timestamp,
                'last_edited_date' => $timestamp,
                'id_last_editor'   => Auth::id(),
                'is_deleted'       => false,
            ]);

            $answer = $this->model->create([
                'id'          => $content->id,
                'id_question' => $questionId,
            ]);

            Vote::create([
                'value'      => '+1',             
                'date'       => $timestamp,
                'id_voter'   => Auth::id(),
                'id_content' => $content->id,
            ]);

            DB::afterCommit(function () use ($answer) {
                $this->broadcastAnswerNotification($answer);
            });

            return $answer;
        });
    }

    private function broadcastAnswerNotification(Answer $answer): void
    {
        try {
            $notifications = Notification::whereHas('answerNotification', function ($q) use ($answer) {
                $q->where('id_answer', $answer->id);
            })->get();
            $notificationRepo = app(NotificationRepository::class);
            foreach ($notifications as $notification) {
                $displayData = $notificationRepo->getNotificationDisplayData($notification);
                if ($displayData) {
                    event(new NewAnswerEvent($notification, $displayData));
                }
            }
        } catch (\Exception $e) {
            \Log::error('Failed to broadcast answer notification: ' . $e->getMessage());
        }
    }

    public function update(Model $model, array $data): bool
    {
        return DB::transaction(function () use ($model, $data) {
            $contentData = [
                'last_edited_date' => now(),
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
                'last_edited_date' => now(),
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

    public function acceptAnswer(int $questionId, int $answerId): bool
    {
        return DB::table('accepted_answer')->upsert(
            [
                'question_id' => $questionId,
                'answer_id' => $answerId,
            ],
            ['question_id'],
            ['answer_id']
        ) > 0;
    }

    public function unacceptAnswer(int $questionId): bool
    {
        return DB::table('accepted_answer')
            ->where('question_id', $questionId)
            ->delete() > 0;
    }
}
