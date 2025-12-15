<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Vote;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class VoteController extends Controller
{
    public function voteAnswer(Request $request, Answer $answer)
    {
        $request->validate(['value' => 'required|in:+1,-1']);
        return $this->handleVote($request->value, $answer->id);
    }

    public function voteQuestion(Request $request, Question $question)
    {
        $request->validate(['value' => 'required|in:+1,-1']);
        return $this->handleVote($request->value, $question->id);
    }

    private function handleVote(string $voteValue, int $contentId)
    {
        try {
            $userId = Auth::id();
            $existingVote = Vote::where('id_voter', $userId)
                                ->where('id_content', $contentId)
                                ->first();

            DB::beginTransaction();

            if ($existingVote) {
                if ($existingVote->value === $voteValue) {
                    // Remove vote - delete notification completely
                    $voteNotification = DB::table('new_vote_notification')
                                           ->where('id_vote', $existingVote->id)
                                           ->first();
                    
                    if ($voteNotification) {
                        // Delete the new_vote_notification record first
                        DB::table('new_vote_notification')
                          ->where('id_vote', $existingVote->id)
                          ->delete();
                        
                        // Delete the parent notification completely
                        Notification::where('id', $voteNotification->id)->delete();
                    }
                    
                    // Now safe to delete the vote
                    $existingVote->delete();
                    $action = 'removed';
                } else {
                    // Update vote - notification already exists, just update timestamp
                    $existingVote->update([
                        'value' => $voteValue,
                        'date' => now()->toDateString()
                    ]);
                    $this->updateVoteNotificationTimestamp($existingVote->id);
                    $action = 'updated';
                }
            } else {
                // Create new vote - database trigger will automatically create notification
                Vote::create([
                    'value' => $voteValue,
                    'date' => now()->toDateString(),
                    'id_voter' => $userId,
                    'id_content' => $contentId,
                ]);
                
                $action = 'created';
            }

            DB::commit();

            $voteCount = Vote::where('id_content', $contentId)
                             ->get()
                             ->sum(fn($v) => $v->value === '+1' ? 1 : -1);

            $userVote = Vote::where('id_voter', $userId)
                            ->where('id_content', $contentId)
                            ->value('value');

            return $this->sendResponse([
                'vote_count' => $voteCount,
                'user_vote' => $userVote,
                'action' => $action,
            ], 'Vote registered successfully.');

        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError('Error processing vote: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * Update notification timestamp when vote changes (upvote ↔ downvote)
     */
    private function updateVoteNotificationTimestamp(int $voteId): void
    {
        $voteNotification = DB::table('new_vote_notification')
                               ->where('id_vote', $voteId)
                               ->first();
        
        if ($voteNotification) {
            Notification::where('id', $voteNotification->id)
                        ->update([
                            'date' => now(),
                            'is_read' => false
                        ]);
        }
    }
}