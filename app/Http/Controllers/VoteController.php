<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Comment;
use App\Models\Vote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class VoteController extends Controller
{
    public function voteAnswer(Request $request, Answer $answer)
    {
        $request->validate([
            'value' => 'required|in:+1,-1',
        ]);

        try {
            $userId = Auth::id();
            $voteValue = $request->value;

            if (!$answer || !$answer->content) {
                return $this->sendError('Answer not found.', [], 404);
            }

            $existingVote = Vote::where('id_voter', $userId)
                                ->where('id_content', $answer->id)
                                ->first();

            DB::beginTransaction();

            if ($existingVote) {
                if ($existingVote->value === $voteValue) {
                    DB::table('new_vote_notification')->where('id_vote', $existingVote->id)->delete();
                    $existingVote->delete();
                    $action = 'removed';
                } else {
                    $existingVote->value = $voteValue;
                    $existingVote->date = now()->toDateString();
                    $existingVote->save();
                    $action = 'updated';
                }
            } else {
                Vote::create([
                    'value' => $voteValue,
                    'date' => now()->toDateString(),
                    'id_voter' => $userId,
                    'id_content' => $answer->id,
                ]);
                $action = 'created';
            }

            DB::commit();

            $voteCount = Vote::where('id_content', $answer->id)
                             ->get()
                             ->sum(fn($v) => $v->value === '+1' ? 1 : -1);

            $userVote = Vote::where('id_voter', $userId)
                            ->where('id_content', $answer->id)
                            ->first();

            return $this->sendResponse([
                'vote_count' => $voteCount,
                'user_vote' => $userVote ? $userVote->value : null,
                'action' => $action,
            ], 'Vote registered successfully.');

        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError('Error processing vote: ' . $e->getMessage(), [], 500);
        }
    }

    public function voteQuestion(Request $request, Question $question)
    {
        $request->validate([
            'value' => 'required|in:+1,-1',
        ]);

        try {
            $userId = Auth::id();
            $voteValue = $request->value;

            if (!$question || !$question->content) {
                return $this->sendError('Question not found.', [], 404);
            }

            $existingVote = Vote::where('id_voter', $userId)
                                ->where('id_content', $question->id)
                                ->first();

            DB::beginTransaction();

            if ($existingVote) {
                if ($existingVote->value === $voteValue) {
                    DB::table('new_vote_notification')->where('id_vote', $existingVote->id)->delete();
                    $existingVote->delete();
                    $action = 'removed';
                } else {
                    $existingVote->value = $voteValue;
                    $existingVote->date = now()->toDateString();
                    $existingVote->save();
                    $action = 'updated';
                }
            } else {
                Vote::create([
                    'value' => $voteValue,
                    'date' => now()->toDateString(),
                    'id_voter' => $userId,
                    'id_content' => $question->id,
                ]);
                $action = 'created';
           }

            DB::commit();

           $voteCount = Vote::where('id_content', $question->id)
                             ->get()
                             ->sum(fn($v) => $v->value === '+1' ? 1 : -1);

            $userVote = Vote::where('id_voter', $userId)
                            ->where('id_content', $question->id)
                            ->first();

            return $this->sendResponse([
                'vote_count' => $voteCount,
                'user_vote' => $userVote ? $userVote->value : null,
                'action' => $action,
            ], 'Vote registered successfully.');

        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError('Error processing vote: ' . $e->getMessage(), [], 500);
        }
    }

    public function voteComment(Request $request, Comment $comment)
    {
        $request->validate([
            'value' => 'required|in:+1,-1',
        ]);
    
        try {
            $userId = Auth::id();
            $voteValue = $request->value;
    
            if (!$comment || !$comment->content) {
                return $this->sendError('Comment not found.', [], 404);
            }
    
            $existingVote = Vote::where('id_voter', $userId)
                                ->where('id_content', $comment->id)
                                ->first();
    
            DB::beginTransaction();
    
            if ($existingVote) {
                if ($existingVote->value === $voteValue) {
                    DB::table('new_vote_notification')->where('id_vote', $existingVote->id)->delete();
                    $existingVote->delete();
                    $action = 'removed';
                } else {
                    $existingVote->value = $voteValue;
                    $existingVote->date = now()->toDateString();
                    $existingVote->save();
                    $action = 'updated';
                }
            } else {
                Vote::create([
                    'value' => $voteValue,
                    'date' => now()->toDateString(),
                    'id_voter' => $userId,
                    'id_content' => $comment->id,
                ]);
                $action = 'created';
            }
    
            DB::commit();
    
            $voteCount = Vote::where('id_content', $comment->id)
                             ->get()
                             ->sum(fn($v) => $v->value === '+1' ? 1 : -1);
    
            $userVote = Vote::where('id_voter', $userId)
                            ->where('id_content', $comment->id)
                            ->first();
    
            return $this->sendResponse([
                'vote_count' => $voteCount,
                'user_vote' => $userVote ? $userVote->value : null,
                'action' => $action,
            ], 'Vote registered successfully.');
    
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError('Error processing vote: ' . $e->getMessage(), [], 500);
        }
    }
}
