<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Question;
use App\Repositories\AnswerRepository;
use Illuminate\Http\Request;
use Exception;

class AnswerController extends Controller
{
    protected AnswerRepository $answerRepository;

    public function __construct(AnswerRepository $answerRepository)
    {
        $this->answerRepository = $answerRepository;
    }

    public function store(Request $request, Question $question)
    {
        $this->authorize('create', Answer::class);

        $request->validate([
            'content_body' => 'required|string',
        ]);

        try {
            $answer = $this->answerRepository->createForQuestion(
                $request->only('content_body'),
                $question->id
            );

            if ($request->wantsJson()) {
                 $answer->load('content');

                $data = [
                    'id' => $answer->id,
                    'content_body' => $answer->content->content_body,
                    'author' => auth()->user()->username,
                    'author_picture' => auth()->user()->getProfilePicture(),
                    'author_profile_url' => url('/users/' . auth()->user()->username),
                    'creation_date' => $answer->content->creation_date,
                    'last_edited_date' => $answer->content->last_edited_date,
                    'last_editor_username' => $answer->content->lastEditor->username ?? 'Unknown',
                    'last_editor_url' => url('/users/' . ($answer->content->lastEditor->username ?? '')),
                    'can_update' => auth()->user()->can('update', $answer),
                    'can_delete' => auth()->user()->can('delete', $answer),
                    'can_reply' => auth()->user()->can('reply', $answer),
                    'can_accept' => auth()->user()->can('accept', $answer),
                    'update_url' => route('answers.update', $answer->id),
                    'delete_url' => route('answers.destroy', ['question' => $question->id, 'answer' => $answer->id]),
                    'reply_url' => route('answers.comments.store', $answer->id),
                    'accept_url' => route('answers.accept', $answer->id),
                    'current_user' => auth()->user()->username,
                    'vote_count' => 1,
                    'user_vote'  => '+1',
                ];

                return $this->sendResponse($data, 'Your answer has been posted!');
            }

            return redirect()->route('questions.show', $question->id)
                            ->with('success', 'Your answer has been posted!');
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->sendError('Error creating answer.', [], 500);
            }
            return back()->withErrors('Error creating answer.');
        }
    }

    public function update(Request $request, Answer $answer)
    {
        $this->authorize('update', $answer);

        $request->validate([
            'content_body' => 'required|string',
        ]);

        try {
            $this->answerRepository->update($answer, $request->only('content_body'));

            if ($request->wantsJson()) {
                return $this->sendResponse([
                    'body' => $request->content_body,
                    'id' => $answer->id
                ], 'Answer successfully updated!');
            }

            return redirect()->back()->with('success', 'Answer successfully updated!');
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->sendError('Error updating answer.', [], 500);
            }
            return back()->withErrors('Error updating answer.');
        }
    }

    public function destroy(Request $request, $questionId, $answerId)
    {
        try {
            $answer = $this->answerRepository->find((int)$answerId);

            if (!$answer) {
                 if ($request->wantsJson()) {
                    return $this->sendError('Answer not found.', [], 404);
                }
                abort(404);
            }

            $this->authorize('delete', $answer);

            $this->answerRepository->delete($answer);

            if ($request->wantsJson()) {
                return $this->sendResponse([
                    'id' => $answer->id,
                    'content_body' => '[deleted]',
                    'is_deleted' => true
                ], 'Answer deleted successfully.');
            }

            return redirect()->back()->with('success', 'Answer deleted successfully.');
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->sendError('Error deleting answer.', [], 500);
            }
            return back()->withErrors('Error deleting answer.');
        }
    }

    public function show(Request $request, $id)
    {
        try {
            $answer = $this->answerRepository->findByIdWithDetails((int)$id);

            if (!$answer) {
                if ($request->wantsJson()) {
                    return $this->sendError('Answer not found.', [], 404);
                }
                abort(404);
            }

            if ($request->wantsJson()) {
                return $this->sendResponse($answer, 'Answer retrieved successfully.');
            }

            return view('answers.show', compact('answer'));

        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->sendError('Error fetching answer.', [], 500);
            }
            abort(404);
        }
    }

    public function accept(Request $request, Answer $answer)
    {
        $this->authorize('accept', $answer);

        try {
            $this->answerRepository->acceptAnswer($answer->id_question, $answer->id);

            if ($request->wantsJson()) {
                return $this->sendResponse([
                    'answer_id' => $answer->id,
                    'question_id' => $answer->id_question,
                    'is_accepted' => true,
                ], 'Answer marked as accepted!');
            }

            return redirect()->back()->with('success', 'Answer marked as accepted!');
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->sendError('Error accepting answer.', [], 500);
            }
            return back()->withErrors('Error accepting answer.');
        }
    }

    public function unaccept(Request $request, Answer $answer)
    {
        $this->authorize('unaccept', $answer);

        try {
            $this->answerRepository->unacceptAnswer($answer->id_question);

            if ($request->wantsJson()) {
                return $this->sendResponse([
                    'answer_id' => $answer->id,
                    'question_id' => $answer->id_question,
                    'is_accepted' => false,
                ], 'Answer is no longer accepted.');
            }

            return redirect()->back()->with('success', 'Answer is no longer accepted.');
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->sendError('Error removing accepted status.', [], 500);
            }
            return back()->withErrors('Error removing accepted status.');
        }
    }
}
