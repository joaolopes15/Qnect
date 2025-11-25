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
        $sort = $request->query('sort', 'votes'); 
        $tag = $request->query('tag'); 
        $search = $request->query('search');

        $query = $search 
            ? $this->buildSearchQuery($search)
            : $this->buildDefaultQuery($sort);

        if ($tag) {
            $query->whereHas('tags', function ($q) use ($tag) {
                $q->where('name', $tag);
            });
        }

        $questions = $query->simplePaginate($limit)->withQueryString();

        return view('questions.index', compact('questions', 'limit', 'offset', 'sort', 'tag', 'search'));
    }

    private function buildSearchQuery($search)
    {
        $searchTerm = trim($search);
        $searchPattern = "%{$searchTerm}%";
        
        return Question::query()
            ->join('content', 'question.id', '=', 'content.id')
            ->leftJoin('vote', 'content.id', '=', 'vote.id_content')
            ->select(
                'question.id', 
                'question.title', 
                'content.content_body', 
                'content.id_author', 
                'content.creation_date'
            )
            ->selectRaw('COALESCE(SUM(CASE vote.value WHEN \'+1\' THEN 1 WHEN \'-1\' THEN -1 END), 0) as votes')
            ->selectRaw("
                GREATEST(
                    ts_rank_cd(question.document_tsv, plainto_tsquery('english', ?), 32),
                    ts_rank_cd(question.document_tsv, to_tsquery('english', ? || ':*'), 32)
                ) as rank
            ", [$searchTerm, $searchTerm])
            ->whereRaw("
                question.document_tsv @@ plainto_tsquery('english', ?)
                OR question.document_tsv @@ to_tsquery('english', ? || ':*')
                OR question.title ILIKE ?
                OR content.content_body ILIKE ?
            ", [$searchTerm, $searchTerm, $searchPattern, $searchPattern])
            ->groupBy('question.id', 'question.title', 'content.content_body', 'content.id_author', 'content.creation_date', 'question.document_tsv')
            ->orderByDesc('rank')
            ->orderByDesc('votes')
            ->with(['author', 'tags']);
    }

    private function buildDefaultQuery($sort)
    {
        $query = Question::query()
            ->join('content', 'question.id', '=', 'content.id')
            ->leftJoin('vote', 'content.id', '=', 'vote.id_content')
            ->select('question.id', 'question.title', 'content.content_body', 'content.id_author', 'content.creation_date')
            ->selectRaw('COALESCE(SUM(CASE vote.value WHEN \'+1\' THEN 1 WHEN \'-1\' THEN -1 END), 0) as votes')
            ->groupBy('question.id', 'question.title', 'content.content_body', 'content.id_author', 'content.creation_date')
            ->with(['author', 'tags']);

        return $sort === 'votes' 
            ? $query->orderByDesc('votes')
            : $query->orderByDesc('content.creation_date');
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