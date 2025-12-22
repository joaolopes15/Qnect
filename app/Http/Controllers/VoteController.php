<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Question;
use App\Repositories\VoteRepository;
use Exception;
use Illuminate\Http\Request;

class VoteController extends Controller
{
    protected VoteRepository $voteRepository;

    public function __construct(VoteRepository $voteRepository)
    {
        $this->voteRepository = $voteRepository;
    }

    public function voteAnswer(Request $request, Answer $answer)
    {
        $this->authorize('vote', $answer);

        $request->validate([
            'value' => 'required|in:+1,-1',
        ]);

        try {
            $result = $this->voteRepository->handleVote(
                $answer->id,
                $request->value
            );

            // Try to check badges for voter and content author (non-blocking)
            try {
                app(\App\Services\BadgeService::class)->checkAndAwardBadges(auth()->user());
                if ($request->value === '+1') {
                    app(\App\Services\BadgeService::class)->checkAndAwardBadges($answer->content->author);
                }
            } catch (\Exception $e) {
                \Log::warning('Badge check failed after vote: ' . $e->getMessage());
            }

            return $this->sendResponse($result, 'Vote registered successfully.');

        } catch (Exception $e) {
            return $this->sendError('Error processing vote: '.$e->getMessage(), [], 500);
        }
    }

    public function voteQuestion(Request $request, Question $question)
    {
        $this->authorize('vote', $question);

        $request->validate([
            'value' => 'required|in:+1,-1',
        ]);

        try {
            $result = $this->voteRepository->handleVote(
                $question->id,
                $request->value
            );

            // Try to check badges for voter and content author (non-blocking)
            try {
                app(\App\Services\BadgeService::class)->checkAndAwardBadges(auth()->user());
                if ($request->value === '+1') {
                    app(\App\Services\BadgeService::class)->checkAndAwardBadges($question->content->author);
                }
            } catch (\Exception $e) {
                \Log::warning('Badge check failed after vote: ' . $e->getMessage());
            }

            return $this->sendResponse($result, 'Vote registered successfully.');

        } catch (Exception $e) {
            return $this->sendError('Error processing vote: '.$e->getMessage(), [], 500);
        }
    }
}
