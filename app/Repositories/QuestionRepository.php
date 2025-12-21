<?php

namespace App\Repositories;

use App\Models\Tag;
use App\Models\Vote;
use App\Models\Content;
use App\Models\Question;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class QuestionRepository extends BaseRepository
{
    public function __construct(Question $model)
    {
        parent::__construct($model);
    }

    public function getFeed(int $perPage, string $sort, array $searchData)
    {
        // Base Query
        $query = $this->model->query()
            ->join('content', 'question.id', '=', 'content.id')
            ->leftJoin('vote', 'content.id', '=', 'vote.id_content')
            ->select([
                'question.id',
                'question.title',
                'content.content_body',
                'content.id_author',
                'content.creation_date',
                'question.document_tsv'
            ])
            // Calculate Vote Count
            ->selectRaw("COALESCE(SUM(CASE vote.value WHEN '+1' THEN 1 WHEN '-1' THEN -1 END), 0) as vote_count")
            ->groupBy([
                'question.id',
                'question.title',
                'content.content_body',
                'content.id_author',
                'content.creation_date',
                'question.document_tsv'
            ])
            ->with(['content.author', 'tags', 'votes', 'followers']);

        // Apply Full Text Search
        if (!empty($searchData['term'])) {
            $this->applyTextSearch($query, $searchData['term']);
        }

        // Apply Tags 
        if (!empty($searchData['tags'])) {
            $query->whereHas('tags', function ($q) use ($searchData) {
                $q->whereIn('name', $searchData['tags']);
            });
        }

        // Apply Other Filters
        if (!empty($searchData['filters'])) {
            $this->applyFilters($query, $searchData['filters']);
        }

        // Apply Sorting
        $this->applySort($query, $sort, !empty($searchData['term']));

        return $query->paginate($perPage)->withQueryString();
    }


    /**
     * Personalized feed: only followed questions and questions with followed tags.
     * Priority: date desc, votes desc, followed questions, followed tags
     */
    public function getPersonalizedFeed(int $perPage, array $searchData)
    {
        $userId = Auth::id();
        $followedTagIds = DB::table('reader_tag_follow')
            ->where('id_reader', $userId)
            ->pluck('id_tag')
            ->toArray();
        $followedQuestionIds = DB::table('reader_question_follow')
            ->where('id_reader', $userId)
            ->pluck('id_question')
            ->toArray();

        $query = $this->model->query()
            ->join('content', 'question.id', '=', 'content.id')
            ->leftJoin('vote', 'content.id', '=', 'vote.id_content')
            ->select([
                'question.id',
                'question.title',
                'content.content_body',
                'content.id_author',
                'content.creation_date',
                'question.document_tsv'
            ])
            ->selectRaw("COALESCE(SUM(CASE vote.value WHEN '+1' THEN 1 WHEN '-1' THEN -1 END), 0) as vote_count");

        // Priority columns
        if (!empty($followedQuestionIds)) {
            $query->selectRaw("CASE WHEN question.id IN (" . implode(',', $followedQuestionIds) . ") THEN 1 ELSE 0 END as is_followed_question");
        } else {
            $query->selectRaw("0 as is_followed_question");
        }
        if (!empty($followedTagIds)) {
            $query->selectRaw("CASE WHEN EXISTS (
                SELECT 1 FROM content_tag 
                WHERE content_tag.id_content = question.id 
                AND content_tag.id_tag IN (" . implode(',', $followedTagIds) . ")
            ) THEN 1 ELSE 0 END as has_followed_tag");
        } else {
            $query->selectRaw("0 as has_followed_tag");
        }

        // Only show followed questions or questions with followed tags
        $query->where(function($q) use ($followedQuestionIds, $followedTagIds) {
            if (!empty($followedQuestionIds)) {
                $q->orWhereIn('question.id', $followedQuestionIds);
            }
            if (!empty($followedTagIds)) {
                $q->orWhereExists(function($sub) use ($followedTagIds) {
                    $sub->select(DB::raw(1))
                        ->from('content_tag')
                        ->whereRaw('content_tag.id_content = question.id')
                        ->whereIn('content_tag.id_tag', $followedTagIds);
                });
            }
        });

        $query->groupBy([
            'question.id',
            'question.title',
            'content.content_body',
            'content.id_author',
            'content.creation_date',
            'question.document_tsv'
        ])
        ->with(['content.author', 'tags', 'votes', 'followers']);

        // Apply Full Text Search
        if (!empty($searchData['term'])) {
            $this->applyTextSearch($query, $searchData['term']);
        }
        // Apply Tags filter
        if (!empty($searchData['tags'])) {
            $query->whereHas('tags', function ($q) use ($searchData) {
                $q->whereIn('name', $searchData['tags']);
            });
        }
        // Apply Other Filters
        if (!empty($searchData['filters'])) {
            $this->applyFilters($query, $searchData['filters']);
        }

          // Order: date desc, is_followed_question desc, has_followed_tag desc, votes desc
          $query->orderByDesc('content.creation_date')
              ->orderByDesc('is_followed_question')
              ->orderByDesc('has_followed_tag')
              ->orderByDesc('vote_count');

        return $query->paginate($perPage)->withQueryString();
    }

    private function applyTextSearch(Builder $query, string $term)
    {
        $isPhraseSearch = (str_starts_with($term, '"') && str_ends_with($term, '"'));

        if ($isPhraseSearch) {
            $phrase = trim($term, '"');
            $query->where(function($q) use ($phrase) {
                $q->where('question.title', 'ILIKE', '%' . $phrase . '%')
                  ->orWhere('content.content_body', 'ILIKE', '%' . $phrase . '%');
            });
            $query->selectRaw('1 as rank');
            
        } else {
            $query->selectRaw("ts_rank_cd(question.document_tsv, websearch_to_tsquery('english', ?), 32) as rank", [$term])
                  ->whereRaw("question.document_tsv @@ websearch_to_tsquery('english', ?)", [$term]);
        }
    }

    private function applyFilters(Builder $query, array $filters)
    {
        // Filter: User ID
        if (isset($filters['user_id'])) {
            $query->where('content.id_author', $filters['user_id']);
        }

        // Filter: Username 
        if (isset($filters['username'])) {
            $query->whereHas('content.author', function ($q) use ($filters) {
                $q->where('username', 'ILIKE', $filters['username']);
            });
        }

        // Filter: Max Answers
        if (isset($filters['max_answers'])) {
            $query->has('answers', '<=', $filters['max_answers']);
        }

        // Filter: Min Score 
        if (isset($filters['min_score'])) {
            $query->havingRaw("COALESCE(SUM(CASE vote.value WHEN '+1' THEN 1 WHEN '-1' THEN -1 END), 0) >= ?", [$filters['min_score']]);
        }

        // Filter: Status (Solved/Not Solved)
        if (isset($filters['is_accepted'])) {
            $isAccepted = $filters['is_accepted'];
            if ($isAccepted) {
                $query->whereExists(function ($q) {
                    $q->select(DB::raw(1))
                      ->from('accepted_answer')
                      ->whereColumn('accepted_answer.question_id', 'question.id');
                });
            } else {
                $query->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                      ->from('accepted_answer')
                      ->whereColumn('accepted_answer.question_id', 'question.id');
                });
            }
        }
    }

    private function applySort(Builder $query, string $sort, bool $isSearch)
    {
        switch ($sort) {
            case 'votes':
                // Primary: Votes (Community judgment), Secondary: Rank
                $query->orderByDesc('vote_count');
                if ($isSearch) $query->orderByDesc('rank');
                break;
            case 'date':
                // Primary: Date (Timeliness), Secondary: Rank
                $query->orderByDesc('content.creation_date');
                break;
            case 'relevance':
            default:
                if ($isSearch) {
                // Primary: Rank (Search quality), Secondary: Votes
                    $query->orderByDesc('rank')->orderByDesc('vote_count');
                } else {
                    // Primary: Votes
                    $query->orderByDesc('vote_count');
                }
                break;
        }
    }

    public function findByIdWithDetails(int $id): ?Question
    {
        $question = $this->model->with([
            'content.author',
            'tags',
            'answers.content.author',
            'answers.votes',
            'answers.comments.content.author',
            'answers.comments.votes'
        ])->find($id);

        if ($question) {
            $acceptedAnswerId = $question->getAcceptedAnswerId();
            
            $sortedAnswers = $question->answers
                ->sortByDesc(function ($answer) use ($acceptedAnswerId) {
                    $voteScore = $answer->votes->sum(fn ($v) => $v->value === '+1' ? 1 : -1);
                    $isAccepted = $answer->id === $acceptedAnswerId;
                    return $isAccepted ? PHP_INT_MAX : $voteScore;
                });

            $question->setRelation('answers', $sortedAnswers->values());
        }

        return $question;
    }

    public function create(array $data): Question
    {
        return DB::transaction(function () use ($data) {
            $timestamp = now();

            $content = Content::create([
                'content_body' => $data['content_body'],
                'id_author' => Auth::id(),
                'creation_date' => $timestamp,
                'last_edited_date' => $timestamp,
                'id_last_editor' => Auth::id(),
                'is_deleted' => false,
            ]);

            $question = $this->model->create([
                'id' => $content->id,
                'title' => $data['title'],
            ]);

            Vote::create([
                'value'      => '+1',             
                'date'       => $timestamp,
                'id_voter'   => Auth::id(),
                'id_content' => $content->id,
            ]);

            if (!empty($data['tags'])) {
                $rawInputs = preg_split('/[\s,]+/', $data['tags'], -1, PREG_SPLIT_NO_EMPTY);
                $cleanNames = [];

                foreach ($rawInputs as $input) {
                    $clean = strtolower(trim($input, '[]"\''));
                    if (!empty($clean)) $cleanNames[] = $clean;
                }

                if (!empty($cleanNames)) {
                    $existingTags = Tag::whereIn('name', $cleanNames)->get();
                    if ($existingTags->isNotEmpty()) {
                        $pivotData = [];
                        foreach ($existingTags as $tag) {
                            $pivotData[] = [
                                'id_content' => $content->id,
                                'id_tag'     => $tag->id
                            ];
                        }
                        DB::table('content_tag')->insert($pivotData);
                    }
                }
            }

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
                'last_edited_date' => now(),
                'id_last_editor' => Auth::id(),
            ];

            if (isset($data['content_body'])) {
                $contentData['content_body'] = $data['content_body'];
            }

            $model->content->update($contentData);

            if (isset($data['tags'])) {
                $rawInputs = preg_split('/[\s,]+/', $data['tags'], -1, PREG_SPLIT_NO_EMPTY);
                $cleanNames = [];

                foreach ($rawInputs as $input) {
                    $clean = strtolower(trim($input, '[]"\''));
                    if (!empty($clean)) {
                        $cleanNames[] = $clean;
                    }
                }

                DB::table('content_tag')->where('id_content', $model->id)->delete();

                if (!empty($cleanNames)) {
                    $placeholders = implode(',', array_fill(0, count($cleanNames), '?'));
                    $existingTags = Tag::whereRaw("LOWER(name) IN ($placeholders)", $cleanNames)->get();

                    if ($existingTags->isNotEmpty()) {
                        $pivotData = [];
                        foreach ($existingTags as $tag) {
                            $pivotData[] = [
                                'id_content' => $model->id,
                                'id_tag'     => $tag->id
                            ];
                        }
                        DB::table('content_tag')->insert($pivotData);
                    }
                }
            }

            return true;
        });
    }

    public function delete(Model $model): bool
    {
        return DB::transaction(function () use ($model) {
            $model->content->update([
                'is_deleted' => true,
                'content_body' => '[deleted]',
                'id_last_editor' => Auth::id(),
                'last_edited_date' => now(),
            ]);

            return $model->update([
                'title' => '[deleted]',
            ]);
        });
    }
}
