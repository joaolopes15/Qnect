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

        Answer::create([
            'id'          => $content->id,
            'id_question' => $question->id,
        ]);

        return redirect()->route('questions.show', $question->id)
                         ->with('success', 'Your answer has been posted!');
    }

    public function update(Request $request, Answer $answer)
    {
        $this->authorize('update', $answer);

        $data = $request->validate([
            'content_body' => 'required|string',
        ]);

        $answer->content->update([
            'content_body' => $data['content_body'],
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'content_body' => nl2br(e($answer->content->content_body)),
            ]);
        }

        return redirect()->back()->with('success', 'Answer updated successfully.');
    }

    public function destroy($questionId, $answerId)
    {
        $answer = Answer::findOrFail($answerId);

        $this->authorize('delete', $answer);
        
        if (auth()->id() !== $answer->content->id_author) {
            abort(403);
        }

        $answer->content->update([
            'is_deleted' => true,
            'content_body' => '[deleted]',
            'id_last_editor' => auth()->id(),
            'last_edited_date' => now()->toDateString(),
        ]);

        return redirect()->back()->with('success', 'Answer deleted successfully.');
    }
}
