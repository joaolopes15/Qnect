<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BadgeService
{
    /**
     * Check and award all applicable badges for a user
     */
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

            // Check each badge type
            $badges = [
                Badge::HELPER => fn() => $this->checkHelper($user),
                Badge::CURIOUS => fn() => $this->checkCurious($user),
                Badge::EXPERT => fn() => $this->checkExpert($user),
                Badge::VOTER => fn() => $this->checkVoter($user),
                Badge::POPULAR => fn() => $this->checkPopular($user),
                // Badge::CONSISTENT => fn() => $this->checkConsistent($user), // Removed for now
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
            // Log error but don't break the flow
            \Log::error('Badge checking error: ' . $e->getMessage());
            return [];
        } finally {
            // Release the lock
            DB::statement("SELECT pg_advisory_unlock(?)", [$lockId]);
        }
    }

    /**
     * Award the Newcomer badge to a new user
     */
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

    /**
     * Award a badge to a user
     */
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
                    \Log::info('Badge already exists, skipping', ['user_id' => $user->id, 'badge_id' => $badgeId]);
                    return;
                }

                \Log::info('Inserting badge', ['user_id' => $user->id, 'badge_id' => $badgeId]);
                
                DB::table('reader_badge')->insert([
                    'id_reader' => $user->id,
                    'id_badge' => $badgeId,
                ]);

                $notificationId = DB::table('notification')->insertGetId([
                    'id_reader' => $user->id,
                    'date' => now(),
                    'is_read' => false,
                ]);

                \Log::info('Created notification', ['notification_id' => $notificationId, 'badge_id' => $badgeId]);

                DB::table('new_badge_notification')->insert([
                    'id' => $notificationId,
                    'id_badge' => $badgeId,
                ]);

                $notification = \App\Models\Notification::with('badgeNotification.badge')
                    ->find($notificationId);

                if ($notification) {
                    $repository = app(\App\Repositories\NotificationRepository::class);
                    $displayData = $repository->getNotificationDisplayData($notification);
                    
                    if ($displayData) {
                        \Log::info('Broadcasting badge notification', ['notification_id' => $notificationId]);
                        event(new \App\Events\NewBadgeNotification($notification, $displayData));
                    }
                }
            });
        } catch (\Illuminate\Database\QueryException $e) {
            \Log::warning('Database error in awardBadge', ['error' => $e->getMessage(), 'code' => $e->getCode()]);
            // If it's a duplicate key error, silently ignore (badge already awarded)
            if ($e->getCode() !== '23505') { // PostgreSQL unique violation code
                throw $e;
            }
        }
    }

    /**
     * Check if user qualifies for Helper badge (100 answers)
     */
    protected function checkHelper(User $user): bool
    {
        $answerCount = DB::table('answer')
            ->join('content', 'answer.id', '=', 'content.id')
            ->where('content.id_author', $user->id)
            ->where('content.is_deleted', false)
            ->count();

        return $answerCount >= 100;
    }

    /**
     * Check if user qualifies for Curious badge (100 questions)
     */
    protected function checkCurious(User $user): bool
    {
        $questionCount = DB::table('question')
            ->join('content', 'question.id', '=', 'content.id')
            ->where('content.id_author', $user->id)
            ->where('content.is_deleted', false)
            ->count();

        return $questionCount >= 100;
    }

    /**
     * Check if user qualifies for Expert badge (10 accepted answers)
     */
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

    /**
     * Check if user qualifies for Voter badge (100 votes)
     */
    protected function checkVoter(User $user): bool
    {
        $voteCount = DB::table('vote')
            ->join('content', 'vote.id_content', '=', 'content.id')
            ->where('vote.id_voter', $user->id)
            ->whereColumn('vote.id_voter', '!=', 'content.id_author')
            ->count();

        return $voteCount >= 100;
    }

    /**
     * Check if user qualifies for Popular badge (100+ upvotes on a single question)
     */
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

    /**
     * Check if user qualifies for Consistent badge (30 days straight posting)
     */
    protected function checkConsistent(User $user): bool
    {
        // Get all dates when user posted content
        $postDates = DB::table('content')
            ->where('id_author', $user->id)
            ->where('is_deleted', false)
            ->selectRaw('DATE(creation_date) as post_date')
            ->distinct()
            ->orderBy('post_date')
            ->pluck('post_date')
            ->map(fn($date) => new \DateTime($date))
            ->toArray();

        if (count($postDates) < 30) {
            return false;
        }

        // Check for 30 consecutive days
        $maxStreak = 1;
        $currentStreak = 1;

        for ($i = 1; $i < count($postDates); $i++) {
            $diff = $postDates[$i]->diff($postDates[$i - 1])->days;
            
            if ($diff === 1) {
                $currentStreak++;
                $maxStreak = max($maxStreak, $currentStreak);
            } else {
                $currentStreak = 1;
            }
        }

        return $maxStreak >= 30;
    }
}
