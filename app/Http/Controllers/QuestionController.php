<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Question;

class QuestionController extends Controller
{
    public function index(Request $request)
    {
        $limit = $request->query('limit', 20);
        $offset = $request->query('offset', 0);
        $sort = $request->query('sort', 'votes'); // optional
        $tag = $request->query('tag'); // optional

        $query = Question::query()
            ->join('content', 'question.id', '=', 'content.id')
            ->leftJoin('vote', 'content.id', '=', 'vote.id_content')
            ->select('question.id', 'question.title', 'content.content_body', 'content.id_author')
            ->selectRaw('COALESCE(SUM(CASE vote.value WHEN \'+1\' THEN 1 WHEN \'-1\' THEN -1 END), 0) as votes')
            ->groupBy('question.id', 'question.title', 'content.content_body', 'content.id_author') // fixed table name
            ->with(['author', 'tags']); // eager load relationships

        if ($sort === 'votes') {
            $query->orderByDesc('votes');
        } else {
            $query->orderByDesc('content.creation_date');
        }

        if ($tag) {
            $query->whereHas('tags', function ($q) use ($tag) {
                $q->where('name', $tag);
            });
        }

        $questions = $query->simplePaginate($limit)->withQueryString();

        return view('questions.index', compact('questions', 'limit', 'offset', 'sort', 'tag'));
    }

    public function show($id)
    {
        $question = Question::with(['content.author', 'tags', 'answers'])->findOrFail($id);

        $question->answers = $question->answers->sortByDesc(function($answer) {
            return $answer->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1);
        });

        return view('questions.show', compact('question'));
    }

}
