<?php

namespace App\Repositories;

use App\Models\Badge;
use App\Models\User;
use App\Models\Notification;
use App\Models\NewBadgeNotification;
use App\Events\NewBadgeNotification as NewBadgeNotificationEvent;
use Illuminate\Support\Facades\DB;

class BadgeRepository extends BaseRepository
{
    protected NotificationRepository $notificationRepository;

    public function __construct(Badge $model, NotificationRepository $notificationRepository)
    {
        parent::__construct($model);
        $this->notificationRepository = $notificationRepository;
    }

    public function checkAndAwardBadges(User $user): array
    {
        $lockId = crc32("badge_check_user_{$user->id}");
        
        $acquired = DB::selectOne("SELECT pg_try_advisory_lock(?) as acquired", [$lockId])->acquired;
        
        if (!$acquired) {
            \Log::info('Badge check skipped - already in progress', ['user_id' => $user->id]);
            return [];
        }
        
        try {
            \Log::info('checkAndAwardBadges called', ['user_id' => $user->id]);
            
            $awarded = [];

            $badges = [
                Badge::HELPER => fn() => $this->checkHelper($user),
                Badge::CURIOUS => fn() => $this->checkCurious($user),
                Badge::EXPERT => fn() => $this->checkExpert($user),
                Badge::VOTER => fn() => $this->checkVoter($user),
                Badge::POPULAR => fn() => $this->checkPopular($user),
            ];

            foreach ($badges as $badgeId => $checkFunction) {
                try {
                    $hasBadge = DB::table('reader_badge')
                        ->where('id_reader', $user->id)
                        ->where('id_badge', $badgeId)
                        ->exists();
                        
                    if (!$hasBadge && $checkFunction()) {
                        \Log::info('Awarding badge', ['user_id' => $user->id, 'badge_id' => $badgeId]);
                        $this->awardBadge($user, $badgeId);
                        $awarded[] = $badgeId;
                    }
                } catch (\Exception $e) {
                    \Log::error('Badge check error for badge ' . $badgeId . ': ' . $e->getMessage());
                }
            }

            return $awarded;
        } catch (\Exception $e) {
            \Log::error('Badge checking error: ' . $e->getMessage());
            return [];
        } finally {
            DB::statement("SELECT pg_advisory_unlock(?)", [$lockId]);
        }
    }

    public function awardNewcomerBadge(User $user): void
    {
        try {
            if (!$user->hasBadge(Badge::NEWCOMER)) {
                $this->awardBadge($user, Badge::NEWCOMER);
            }
        } catch (\Exception $e) {
            \Log::error('Error awarding newcomer badge: ' . $e->getMessage());
        }
    }

    protected function awardBadge(User $user, int $badgeId): void
    {
        \Log::info('awardBadge called', ['user_id' => $user->id, 'badge_id' => $badgeId]);
        
        try {
            DB::transaction(function () use ($user, $badgeId) {
                $exists = DB::table('reader_badge')
                    ->where('id_reader', $user->id)
                    ->where('id_badge', $badgeId)
                    ->lockForUpdate()
                    ->exists();
                
                if ($exists) {
                    return;
                }

                DB::table('reader_badge')->insert([
                    'id_reader' => $user->id,
                    'id_badge' => $badgeId,
                ]);

                DB::afterCommit(function () use ($user, $badgeId) {
                    $this->notificationRepository->broadcastForBadge($user->id, $badgeId);
                });
            });
        } catch (\Illuminate\Database\QueryException $e) {
            \Log::warning('Database error in awardBadge', ['error' => $e->getMessage()]);
            if ($e->getCode() !== '23505') { 
                throw $e;
            }
        }
    }

    protected function checkHelper(User $user): bool
    {
        $answerCount = DB::table('answer')
            ->join('content', 'answer.id', '=', 'content.id')
            ->where('content.id_author', $user->id)
            ->where('content.is_deleted', false)
            ->count();

        return $answerCount >= 100;
    }

    protected function checkCurious(User $user): bool
    {
        $questionCount = DB::table('question')
            ->join('content', 'question.id', '=', 'content.id')
            ->where('content.id_author', $user->id)
            ->where('content.is_deleted', false)
            ->count();

        return $questionCount >= 100;
    }

    protected function checkExpert(User $user): bool
    {
        $acceptedCount = DB::table('accepted_answer')
            ->join('answer', 'accepted_answer.answer_id', '=', 'answer.id')
            ->join('content', 'answer.id', '=', 'content.id')
            ->join('question', 'answer.id_question', '=', 'question.id')
            ->join('content as question_content', 'question.id', '=', 'question_content.id')
            ->where('content.id_author', $user->id)
            ->where('content.is_deleted', false)
            ->whereColumn('content.id_author', '!=', 'question_content.id_author')
            ->count();

        return $acceptedCount >= 10;
    }

    protected function checkVoter(User $user): bool
    {
        $voteCount = DB::table('vote')
            ->join('content', 'vote.id_content', '=', 'content.id')
            ->where('vote.id_voter', $user->id)
            ->whereColumn('vote.id_voter', '!=', 'content.id_author')
            ->count();

        return $voteCount >= 100;
    }

    protected function checkPopular(User $user): bool
    {
        $maxUpvotes = DB::table('question')
            ->join('content', 'question.id', '=', 'content.id')
            ->leftJoin('vote', 'content.id', '=', 'vote.id_content')
            ->where('content.id_author', $user->id)
            ->where('content.is_deleted', false)
            ->groupBy('question.id')
            ->selectRaw("SUM(CASE WHEN vote.value = '+1' THEN 1 ELSE 0 END) as upvotes")
            ->orderByDesc('upvotes')
            ->value('upvotes');

        return $maxUpvotes !== null && $maxUpvotes >= 100;
    }
}
