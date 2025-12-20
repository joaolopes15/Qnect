<?php

namespace App\Repositories;

use App\Models\Notification;
use App\Models\Vote;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class VoteRepository extends BaseRepository
{
    protected NotificationRepository $notificationRepository;

    public function __construct(Vote $model, NotificationRepository $notificationRepository)
    {
        parent::__construct($model);
        $this->notificationRepository = $notificationRepository;
    }

    public function handleVote(int $contentId, string $voteValue, ?int $userId = null): array
    {
        $userId = $userId ?? Auth::id();

        return DB::transaction(function () use ($contentId, $voteValue, $userId) {
            $existingVote = $this->model
                ->where('id_voter', $userId)
                ->where('id_content', $contentId)
                ->first();

            $newVoteId = null;

            if ($existingVote) {
                if ($existingVote->value === $voteValue) {
                    $voteNotification = DB::table('new_vote_notification')
                        ->where('id_vote', $existingVote->id)
                        ->first();
                    
                    if ($voteNotification) {
                        DB::table('new_vote_notification')
                            ->where('id_vote', $existingVote->id)
                            ->delete();
                        
                        Notification::where('id', $voteNotification->id)->delete();
                    }
                    
                    $existingVote->delete();
                    $action = 'removed';
                } else {
                    $existingVote->value = $voteValue;
                    $existingVote->date = now()->toDateString();
                    $existingVote->save();
                    $newVoteId = $existingVote->id;
                    $this->updateVoteNotificationTimestamp($existingVote->id);
                    $action = 'updated';
                }
            } else {
                $newVote = $this->model->create([
                    'value' => $voteValue,
                    'date' => now()->toDateString(),
                    'id_voter' => $userId,
                    'id_content' => $contentId,
                ]);
                $newVoteId = $newVote->id;
                $action = 'created';
            }

            if (($action === 'created' || $action === 'updated') && $newVoteId) {
                DB::afterCommit(function () use ($newVoteId) {
                    $this->notificationRepository->broadcastForVote($newVoteId);
                });
            }

            $voteCount = $this->getVoteCount($contentId);
            $userVote = $this->getUserVote($contentId, $userId);

            return [
                'vote_count' => $voteCount,
                'user_vote' => $userVote,
                'action' => $action,
            ];
        });
    }

    private function updateVoteNotificationTimestamp(int $voteId): void
    {
        $voteNotification = DB::table('new_vote_notification')
            ->where('id_vote', $voteId)
            ->first();
        
        if ($voteNotification) {
            DB::table('notification')
                ->where('id', $voteNotification->id)
                ->update([
                    'date' => DB::raw('NOW()'),
                    'is_read' => false
                ]);
        }
    }

    public function getVoteCount(int $contentId): int
    {
        return $this->model
            ->where('id_content', $contentId)
            ->selectRaw("COALESCE(SUM(CASE value WHEN '+1' THEN 1 WHEN '-1' THEN -1 ELSE 0 END), 0) as total")
            ->value('total');
    }

    public function getUserVote(int $contentId, ?int $userId = null): ?string
    {
        $userId = $userId ?? Auth::id();
        
        $vote = $this->model
            ->where('id_voter', $userId)
            ->where('id_content', $contentId)
            ->first();

        return $vote ? $vote->value : null;
    }
}
