<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Content;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnswerController extends Controller
{
    public function store(Request $request, Question $question)
    {
        $request->validate([
            'content_body' => 'required|string',
        ]);

        $content = Content::create([
            'content_body'     => $request->input('content_body'),
            'id_author'        => Auth::id(),
            'creation_date'    => now()->toDateString(),
            'last_edited_date' => now()->toDateString(),
            'id_last_editor'   => Auth::id(),
            'is_deleted'       => false,
        ]);

        $content->refresh();

        $answer = Answer::create([
            'id'          => $content->id,
            'id_question' => $question->id,
        ]);

        if ($request->wantsJson()) {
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
    }

    public function update(Request $request, Answer $answer)
    {
        $this->authorize('update', $answer);

        $request->validate([
            'content_body' => 'required|string',
        ]);

        $answer->content->update([
            'content_body' => $request->content_body,
            'last_edited_date' => now()->toDateString(),
            'id_last_editor' => \Illuminate\Support\Facades\Auth::id(),
        ]);

        if ($request->wantsJson()) {
            return $this->sendResponse([
                'body' => $answer->content->content_body,
                'id' => $answer->id
            ], 'Answer successfully updated!');
        }

        return redirect()->back()->with('success', 'Answer successfully updated!');
    }

    public function destroy(Request $request, $questionId, $answerId)
    {
        $answer = Answer::findOrFail($answerId);

        $this->authorize('delete', $answer);

        if (auth()->id() !== $answer->content->id_author) {
            if ($request->wantsJson()) {
                return $this->sendError('Unauthorized', [], 403);
            }
            abort(403);
        }

        $answer->content->update([
            'is_deleted' => true,
            'content_body' => '[deleted]',
            'id_last_editor' => auth()->id(),
            'last_edited_date' => now()->toDateString(),
        ]);

        if ($request->wantsJson()) {
            return $this->sendResponse([], 'Answer deleted successfully.');
        }

        return redirect()->back()->with('success', 'Answer deleted successfully.');
    }
}
