<?php

namespace App\Http\Controllers;

use App\Events\NewVoteNotification as NewVoteEvent;
use App\Models\Answer;
use App\Models\Content;
use App\Models\Notification;
use App\Models\Question;
use App\Models\Vote;
use App\Repositories\NotificationRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
                    $existingVote->update([
                        'value' => $voteValue,
                        'date' => now()->toDateString()
                    ]);
                    $this->updateVoteNotificationTimestamp($existingVote->id);
                    $action = 'updated';
                    $newVoteId = $existingVote->id; 
                }
            } else {
                $newVote = Vote::create([
                    'value' => $voteValue,
                    'date' => now()->toDateString(),
                    'id_voter' => $userId,
                    'id_content' => $contentId,
                ]);
                
                $newVoteId = $newVote->id;
                $action = 'created';
            }

            DB::commit();

            if (($action === 'created' || $action === 'updated') && $newVoteId) {
                app(NotificationRepository::class)->broadcastForVote($newVoteId);
            }
            else if ($action === 'created' && $newVoteId) {
                $this->broadcastVoteNotification($contentId, $newVoteId, $userId);
            }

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
    
    private function broadcastVoteNotification(int $contentId, int $voteId, int $voterId): void
    {
        try {
            $content = Content::find($contentId);
            
            if (!$content || $content->id_author === $voterId) {
                return;
            }
            
            $notification = Notification::where('id_reader', $content->id_author)
                ->whereHas('voteNotification', function($q) use ($voteId) {
                    $q->where('id_vote', $voteId);
                })
                ->orderBy('date','desc')
                ->first();
            
            if ($notification) {
                $notificationRepo = app(NotificationRepository::class);
                $displayData = $notificationRepo->getNotificationDisplayData($notification);
                
                if ($displayData) {
                    event(new NewVoteEvent($notification, $displayData));
                }
            }
        } catch (Exception $e) {
            \Log::error('Failed to broadcast vote notification: ' . $e->getMessage());
        }
    }
    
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