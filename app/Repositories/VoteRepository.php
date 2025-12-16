<?php

namespace App\Repositories;

use App\Models\Vote;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class VoteRepository extends BaseRepository
{
    public function __construct(Vote $model)
    {
        parent::__construct($model);
    }

    /**
     * Handle voting on content (question or answer)
     * 
     * @param int $contentId The content ID to vote on
     * @param string $voteValue The vote value (+1 or -1)
     * @param int|null $userId The user ID (defaults to authenticated user)
     * @return array ['vote_count', 'user_vote', 'action']
     */
    public function handleVote(int $contentId, string $voteValue, ?int $userId = null): array
    {
        $userId = $userId ?? Auth::id();

        return DB::transaction(function () use ($contentId, $voteValue, $userId) {
            $existingVote = $this->model
                ->where('id_voter', $userId)
                ->where('id_content', $contentId)
                ->first();

            if ($existingVote) {
                if ($existingVote->value === $voteValue) {
                    // Remove vote if clicking the same button
                    DB::table('new_vote_notification')
                        ->where('id_vote', $existingVote->id)
                        ->delete();
                    $existingVote->delete();
                    $action = 'removed';
                } else {
                    // Update vote if clicking opposite button
                    $existingVote->value = $voteValue;
                    $existingVote->date = now()->toDateString();
                    $existingVote->save();
                    $action = 'updated';
                }
            } else {
                // Create new vote
                $this->model->create([
                    'value' => $voteValue,
                    'date' => now()->toDateString(),
                    'id_voter' => $userId,
                    'id_content' => $contentId,
                ]);
                $action = 'created';
            }

            // Calculate total vote count
            $voteCount = $this->getVoteCount($contentId);

            // Get current user's vote
            $userVote = $this->getUserVote($contentId, $userId);

            return [
                'vote_count' => $voteCount,
                'user_vote' => $userVote,
                'action' => $action,
            ];
        });
    }

    /**
     * Get the total vote count for a content
     * 
     * @param int $contentId
     * @return int
     */
    public function getVoteCount(int $contentId): int
    {
        return $this->model
            ->where('id_content', $contentId)
            ->get()
            ->sum(fn($v) => $v->value === '+1' ? 1 : -1);
    }

    /**
     * Get a user's vote on a specific content
     * 
     * @param int $contentId
     * @param int|null $userId
     * @return string|null
     */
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
