<?php

namespace App\Repositories;

use App\Models\Vote;
use App\Models\Content;
use App\Models\Question;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class QuestionRepository extends BaseRepository
{
    public function __construct(Question $model)
    {
        parent::__construct($model);
    }

    public function getFeed(int $perPage, string $sort, ?string $tag, ?string $search = null)
    {
        $query = $search
            ? $this->buildSearchQuery($search, $sort)
            : $this->buildDefaultQuery($sort);

        if ($tag) {
            $query->whereHas('tags', function ($q) use ($tag) {
                $q->where('name', $tag);
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    private function buildSearchQuery(string $search, string $sort)
    {
        $searchTerm = trim($search);

        $isPhraseSearch = (
            str_starts_with($searchTerm, '"') &&
            str_ends_with($searchTerm, '"') &&
            strlen($searchTerm) > 2
        );

        $baseQuery = $this->model->query()
            ->join('content', 'question.id', '=', 'content.id')
            ->leftJoin('vote', 'content.id', '=', 'vote.id_content')
            ->select(
                'question.id',
                'question.title',
                'content.content_body',
                'content.id_author',
                'content.creation_date'
            )
            ->selectRaw("COALESCE(SUM(CASE vote.value WHEN '+1' THEN 1 WHEN '-1' THEN -1 END), 0) as vote_count");

        if ($isPhraseSearch) {
            $phrase = trim($searchTerm, '"');

            $query = $baseQuery
                ->selectRaw("
                    ts_rank_cd(question.document_tsv, phraseto_tsquery('english', ?), 32) as rank
                ", [$phrase])
                ->where(function ($q) use ($phrase) {
                    $q->where('question.title', 'ILIKE', '%'.str_replace('%', '\\%', $phrase).'%')
                        ->orWhere('content.content_body', 'ILIKE', '%'.str_replace('%', '\\%', $phrase).'%');
                })
                ->whereRaw("question.document_tsv @@ phraseto_tsquery('english', ?)", [$phrase]);


        } else {
            $query = $baseQuery
                ->selectRaw("
                    ts_rank_cd(question.document_tsv, websearch_to_tsquery('english', ?), 32) as rank
                ", [$searchTerm])
                ->whereRaw("question.document_tsv @@ websearch_to_tsquery('english', ?)", [$searchTerm]);
        }

        $query->groupBy('question.id', 'question.title', 'content.content_body', 'content.id_author', 'content.creation_date', 'question.document_tsv')
              ->with(['content.author', 'tags', 'votes']);

        $orderClause = '';

        switch ($sort) {
            case 'votes':
                // Primary: Votes (Community judgment), Secondary: Rank
                $orderClause = 'vote_count DESC, rank DESC';
                break;
            case 'date':
                // Primary: Date (Timeliness), Secondary: Rank
                $orderClause = 'content.creation_date DESC, rank DESC';
                break;
            case 'relevance':
            default:
                // Primary: Rank (Search quality), Secondary: Votes
                $orderClause = 'rank DESC, vote_count DESC';
                break;
        }

        $query->orderByRaw($orderClause);

        return $query;
    }

    private function buildDefaultQuery(string $sort)
    {
        $query = $this->model->query()
            ->join('content', 'question.id', '=', 'content.id')
            ->leftJoin('vote', 'content.id', '=', 'vote.id_content')
            ->select('question.id', 'question.title', 'content.content_body', 'content.id_author', 'content.creation_date')
            ->selectRaw("COALESCE(SUM(CASE vote.value WHEN '+1' THEN 1 WHEN '-1' THEN -1 END), 0) as vote_count")
            ->groupBy('question.id', 'question.title', 'content.content_body', 'content.id_author', 'content.creation_date')
            ->with(['content.author', 'tags', 'votes']);

        // When no search is present, 'relevance' is handled as 'votes'
        $isTopSort = ($sort === 'relevance' || $sort === 'votes');

        return $isTopSort
            ? $query->orderByDesc('vote_count')
            : $query->orderByDesc('content.creation_date');
    }

    public function findByIdWithDetails(int $id): ?Question
    {
        $question = $this->model->with([
            'content.author',
            'tags',
            'answers.content.author',
            'answers.votes',
        ])->find($id);

        if ($question) {
            // Sort answers by votes
            $sortedAnswers = $question->answers
                ->sortByDesc(function ($answer) {
                    return $answer->votes->sum(fn ($v) => $v->value === '+1' ? 1 : -1);
                });

            $question->setRelation('answers', $sortedAnswers->values());
        }

        return $question;
    }

    public function create(array $data): Question
    {
        return DB::transaction(function () use ($data) {
            $content = Content::create([
                'content_body' => $data['content_body'],
                'id_author' => Auth::id(),
                'creation_date' => now()->toDateString(),
                'last_edited_date' => now()->toDateString(),
                'id_last_editor' => Auth::id(),
                'is_deleted' => false,
            ]);

            $question = $this->model->create([
                'id' => $content->id,
                'title' => $data['title'],
            ]);

            Vote::create([
                'value'      => '+1',             
                'date'       => now()->toDateString(),
                'id_voter'   => Auth::id(),
                'id_content' => $content->id,
            ]);

            return $question;
        });
    }

    public function update(Model $model, array $data): bool
    {
        return DB::transaction(function () use ($model, $data) {
            if (isset($data['title'])) {
                $model->update(['title' => $data['title']]);
            }

            $contentData = [
                'last_edited_date' => now()->toDateString(),
                'id_last_editor' => Auth::id(),
            ];

            if (isset($data['content_body'])) {
                $contentData['content_body'] = $data['content_body'];
            }

            return $model->content->update($contentData);
        });
    }

    public function delete(Model $model): bool
    {
        return DB::transaction(function () use ($model) {
            $model->content->update([
                'is_deleted' => true,
                'content_body' => '[deleted]',
                'id_last_editor' => Auth::id(),
                'last_edited_date' => now()->toDateString(),
            ]);

            return $model->update([
                'title' => '[deleted]',
            ]);
        });
    }
}
