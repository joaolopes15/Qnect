<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Question;
use App\Repositories\VoteRepository;
use Illuminate\Http\Request;
use Exception;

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
            if (!$answer || !$answer->content) {
                return $this->sendError('Answer not found.', [], 404);
            }

            $result = $this->voteRepository->handleVote(
                $answer->id,
                $request->value
            );

            return $this->sendResponse($result, 'Vote registered successfully.');

        } catch (Exception $e) {
            return $this->sendError('Error processing vote: ' . $e->getMessage(), [], 500);
        }
    }

    public function voteQuestion(Request $request, Question $question)
    {
        $this->authorize('vote', $question);

        $request->validate([
            'value' => 'required|in:+1,-1',
        ]);

        try {
            if (!$question || !$question->content) {
                return $this->sendError('Question not found.', [], 404);
            }

            $result = $this->voteRepository->handleVote(
                $question->id,
                $request->value
            );

            return $this->sendResponse($result, 'Vote registered successfully.');

        } catch (Exception $e) {
            return $this->sendError('Error processing vote: ' . $e->getMessage(), [], 500);
        }
    }
}
