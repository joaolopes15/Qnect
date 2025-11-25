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

                $editBtn = auth()->user()->can('update', $answer) ?
                    '<button id="edit-answer-btn-' . $answer->id . '" class="bg-gray-200 px-2 py-1 rounded text-sm hover:bg-gray-300">Edit</button>' : '';

                $deleteForm = auth()->user()->can('delete', $answer) ?
                    '<form action="' . route('answers.destroy', ['question' => $question->id, 'answer' => $answer->id]) . '" method="POST" onsubmit="return confirm(\'Are you sure?\');" class="inline-block">
                        ' . csrf_field() . method_field('DELETE') . '
                        <button class="bg-red-600 text-white px-2 py-1 rounded text-sm hover:bg-red-700">Delete</button>
                    </form>' : '';

                $html = '
                <div id="answer-' . $answer->id . '">
                    <div class="answer-card bg-white border rounded shadow p-4 hover:shadow-lg transition relative">
                        <p id="display-answer-' . $answer->id . '" class="text-gray-700 mb-2">' . nl2br(e($answer->content->content_body)) . '</p>
                        <p class="text-xs text-gray-500">Author: ' . auth()->user()->username . ' | Votes: 0</p>
                        <div class="absolute bottom-2 right-2 flex gap-2">' . $editBtn . $deleteForm . '</div>
                    </div>
                    <div id="edit-answer-form-' . $answer->id . '" class="hidden border p-4 rounded bg-gray-50 mb-4">
                        <form action="' . route('answers.update', $answer->id) . '" method="POST" class="space-y-2">
                            ' . csrf_field() . method_field('PATCH') . '
                            <textarea name="content_body" rows="3" class="w-full border rounded p-2">' . e($answer->content->content_body) . '</textarea>
                            <div class="flex gap-2">
                                <button type="submit" class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700">Save</button>
                                <button type="button" class="cancel-btn bg-gray-300 px-3 py-1 rounded hover:bg-gray-400">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>';

                return $this->sendResponse(['answer_html' => $html, 'answer' => $answer], 'Your answer has been posted!');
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

    public function destroy(Request $request, $answerId)
    {
        try {
            $answer = $this->answerRepository->find($answerId);

            if (!$answer) {
                 if ($request->wantsJson()) {
                    return $this->sendError('Answer not found.', [], 404);
                }
                abort(404);
            }

            $this->authorize('delete', $answer);

            if (auth()->id() !== $answer->content->id_author) {
                if ($request->wantsJson()) {
                    return $this->sendError('Unauthorized', [], 403);
                }
                abort(403);
            }

            $this->answerRepository->delete($answer);

            if ($request->wantsJson()) {
                return $this->sendResponse([], 'Answer deleted successfully.');
            }

            return redirect()->back()->with('success', 'Answer deleted successfully.');
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->sendError('Error deleting answer.', [], 500);
            }
            return back()->withErrors('Error deleting answer.');
        }
    }
}
