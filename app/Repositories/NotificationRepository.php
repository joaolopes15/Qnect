<?php

namespace App\Repositories;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class NotificationRepository extends BaseRepository
{
    public function __construct(Notification $model)
    {
        parent::__construct($model);
    }

    public function getUserNotifications(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return Notification::where('id_reader', $user->id)
            ->where(function ($query) {
                $query->whereHas('answerNotification.answer.content', function ($q) {
                    $q->where('is_deleted', false);
                })
                    ->orWhereHas('voteNotification.vote.content', function ($q) {
                        $q->where('is_deleted', false);
                    })
                    ->orWhereHas('badgeNotification');
            })
            ->with([
                'answerNotification.answer.content.author',
                'answerNotification.answer.question.content',
                'voteNotification.vote.voter',
                'voteNotification.vote.content.question',
                'voteNotification.vote.content.answer',
                'badgeNotification.badge',
            ])
            ->orderBy('date', 'desc')
            ->paginate($perPage);
    }

    public function getUnreadCount(User $user): int
    {
        return $this->getUnreadNotifications($user)->count();
    }

    public function getUnreadNotifications(User $user)
    {
        return Notification::where('id_reader', $user->id)
            ->where('is_read', false)
            ->where(function ($query) {
                $query->whereHas('answerNotification.answer.content', function ($q) {
                    $q->where('is_deleted', false);
                })
                    ->orWhereHas('voteNotification.vote.content', function ($q) {
                        $q->where('is_deleted', false);
                    })
                    ->orWhereHas('badgeNotification');
            })
            ->get();
    }

    public function broadcastForVote(int $voteId): void
    {
        $voteNotification = DB::table('new_vote_notification')
            ->where('id_vote', $voteId)
            ->first();
        if ($voteNotification) {
            $notification = Notification::find($voteNotification->id);

            if ($notification) {
                $displayData = $this->getNotificationDisplayData($notification);
                if ($displayData) {
                    event(new \App\Events\NewVoteNotification($notification, $displayData));
                }
            }
        }
    }

    public function broadcastForBadge(int $userId, int $badgeId): void
    {
        $notification = Notification::where('id_reader', $userId)
            ->whereHas('badgeNotification', function ($query) use ($badgeId) {
                $query->where('id_badge', $badgeId);
            })
            ->latest('id')
            ->with('badgeNotification.badge')
            ->first();

        if ($notification) {
            $displayData = $this->getNotificationDisplayData($notification);
            
            if ($displayData) {
                event(new \App\Events\NewBadgeNotification($notification, $displayData));
            }
        }
    }

    public function markAllAsRead(User $user): int
    {
        return Notification::where('id_reader', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }

    public function getNotificationDisplayData(Notification $notification): ?array
    {
        $type = $notification->getType();

        if ($type === 'answer') {
            $answer = $notification->answerNotification?->answer;
            if (! $answer || ! $answer->content || $answer->content->is_deleted) {
                return null;
            }

            // Check if the notification recipient is the question author
            $questionAuthorId = $answer->question->content->id_author;
            $isQuestionAuthor = $notification->id_reader === $questionAuthorId;

            $message = $isQuestionAuthor
                ? $answer->content->author->username.' answered your question'
                : $answer->content->author->username.' answered a question you follow';

            return [
                'message' => $message,
                'question_title' => $answer->question->title ?? ($isQuestionAuthor ? 'your question' : 'a question'),
                'question_id' => $answer->id_question,
                'answer_id' => $answer->id,
                'author' => $answer->content->author->username,
                'author_picture' => $answer->content->author->getProfilePicture(),
                'author_url' => route('users.show', $answer->content->author),
                'link_url' => route('questions.show', $answer->id_question).'#answer-'.$answer->id,
            ];
        }

        if ($type === 'vote') {
            $vote = $notification->voteNotification?->vote;
            if (! $vote || ! $vote->content || $vote->content->is_deleted) {
                return null;
            }

            $content = $vote->content;
            $voteType = $vote->value > 0 ? 'upvoted' : 'downvoted';

            if ($content->question()->exists()) {
                $question = $content->question;

                return [
                    'message' => $vote->voter->username.' '.$voteType.' your question',
                    'question_title' => $question->title ?? 'your question',
                    'question_id' => $question->id,
                    'voter' => $vote->voter->username,
                    'voter_picture' => $vote->voter->getProfilePicture(),
                    'voter_url' => route('users.show', $vote->voter),
                    'vote_value' => $vote->value,
                    'link_url' => route('questions.show', $question->id),
                ];
            }

            if ($content->answer()->exists()) {
                $answer = $content->answer;

                return [
                    'message' => $vote->voter->username.' '.$voteType.' your answer',
                    'question_title' => $answer->question->title ?? 'a question',
                    'question_id' => $answer->id_question,
                    'answer_id' => $answer->id,
                    'voter' => $vote->voter->username,
                    'voter_picture' => $vote->voter->getProfilePicture(),
                    'voter_url' => route('users.show', $vote->voter),
                    'vote_value' => $vote->value,
                    'link_url' => route('questions.show', $answer->id_question).'#answer-'.$answer->id,
                ];
            }
        }

        if ($type === 'badge') {
            $badgeNotification = $notification->badgeNotification;
            if (!$badgeNotification || !$badgeNotification->badge) {
                return null;
            }

            $badge = $badgeNotification->badge;

            return [
                'message' => 'You earned a new badge: ' . $badge->name,
                'badge_name' => $badge->name,
                'badge_description' => $badge->description,
                'badge_icon' => $badge->icon,
                'link_url' => route('profile.show'),
            ];
        }

        return null;
    }

    public function delete(Model $model): bool
    {
        return DB::transaction(function () use ($model) {
            $model->answerNotification()->delete();
            $model->voteNotification()->delete();
            $model->badgeNotification()->delete();

            return $model->delete();
        });
    }
}
