<?php

namespace App\Http\Controllers;

use App\Models\Content;
use Illuminate\Http\Request;
use App\Models\Question;
use Illuminate\Support\Facades\Auth;

class QuestionController extends Controller
{
    public function index(Request $request)
    {
        $limit = $request->query('limit', 20);
        $offset = $request->query('offset', 0);
        $sort = $request->query('sort', 'votes'); 
        $tag = $request->query('tag'); 
        $search = $request->query('search');

        $query = Question::query()
            ->join('content', 'question.id', '=', 'content.id')
            ->leftJoin('vote', 'content.id', '=', 'vote.id_content')
            ->select('question.id', 'question.title', 'content.content_body', 'content.id_author', 'content.creation_date')
            ->selectRaw('COALESCE(SUM(CASE vote.value WHEN \'+1\' THEN 1 WHEN \'-1\' THEN -1 END), 0) as votes')
            ->groupBy('question.id', 'question.title', 'content.content_body', 'content.id_author', 'content.creation_date') 
            ->with(['author', 'tags']); 

        if ($search){
            $query->selectRaw(
                "ts_rank(question.document_tsv, plainto_tsquery('english', ?)) as rank", [$search]
            );
            $query->whereRaw(
                "question.document_tsv @@ plainto_tsquery('english', ?)", [$search]
            );
            $query->groupBy('question.document_tsv');
            $query->orderByDesc('rank');
        } else {
            if ($sort === 'votes') {
                $query->orderByDesc('votes');
            } else {
                $query->orderByDesc('content.creation_date');
            }
        }

        if ($tag) {
            $query->whereHas('tags', function ($q) use ($tag) {
                $q->where('name', $tag);
            });
        }

        $questions = $query->simplePaginate($limit)->withQueryString();

        return view('questions.index', compact('questions', 'limit', 'offset', 'sort', 'tag', 'search'));
    }

    public function show($id)
    {
        $question = Question::with(['content.author', 'tags', 'answers'])->findOrFail($id);

        $question->answers = $question->answers->sortByDesc(function($answer) {
            return $answer->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1);
        });

        return view('questions.show', compact('question'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'        => 'required|string|max:255',
            'content_body' => 'required|string',
        ]);

        $content = Content::create([
            'content_body'     => $request->content_body,
            'id_author'        => Auth::id(),
            'creation_date'    => now()->toDateString(),
            'last_edited_date' => now()->toDateString(),
            'id_last_editor'   => Auth::id(),
            'is_deleted'       => false,
        ]);

        Question::create([
            'id'    => $content->id,   
            'title' => $request->title,
        ]);

        return redirect()
            ->route('questions.show', $content->id)
            ->with('success', 'Your question has been posted!');
    }

    public function update(Request $request, Question $question)
{
    $this->authorize('update', $question);

    $request->validate([
        'title'        => 'sometimes|required|string|max:255',
        'content_body' => 'sometimes|required|string',
    ]);

    $question->update($request->only('title'));
    $question->content->update($request->only('content_body', 'last_edited_date', 'id_last_editor') + [
        'last_edited_date' => now()->toDateString(),
        'id_last_editor'   => Auth::id(),
    ]);

    if ($request->wantsJson()) {
        return response()->json([
            'success' => true,
            'message' => 'Question successfully updated!',
            'title' => $question->title,
            'body' => $question->content->content_body,
        ]);
    }

    // Fallback to old method (in case the above one fails)
    return redirect()
        ->route('questions.show', $question->id)
        ->with('success', 'Question successfully updated!');
}

    public function destroy($id)
    {
        $question = Question::with('content')->findOrFail($id);

        $this->authorize('delete', $question);

        if (auth()->id() !== $question->content->id_author) {
            abort(403, 'Unauthorized');
        }

        $question->content->update([
            'is_deleted' => true,
            'content_body' => '[deleted]',
            'id_last_editor' => auth()->id(),
            'last_edited_date' => now()->toDateString(),
        ]);

        $question->update([
            'title' => '[deleted]',
        ]);

        return redirect()->route('questions.list')
                        ->with('success', 'Question deleted.');
    }

}
