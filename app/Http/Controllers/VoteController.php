<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Question;
use App\Repositories\VoteRepository;
use App\Repositories\BadgeRepository;
use Exception;
use Illuminate\Http\Request;

class VoteController extends Controller
{
    protected VoteRepository $voteRepository;
    protected BadgeRepository $badgeRepository;

    public function __construct(VoteRepository $voteRepository, BadgeRepository $badgeRepository)
    {
        $this->voteRepository = $voteRepository;
        $this->badgeRepository = $badgeRepository;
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

            try {
                $this->badgeRepository->checkAndAwardBadges(auth()->user());
                if ($request->value === '+1') {
                    $this->badgeRepository->checkAndAwardBadges($answer->content->author);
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

            try {
                $this->badgeRepository->checkAndAwardBadges(auth()->user());
                if ($request->value === '+1') {
                    $this->badgeRepository->checkAndAwardBadges($question->content->author);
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
