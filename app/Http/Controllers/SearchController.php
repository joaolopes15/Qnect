<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\ParsesSearchQueries;
use App\Repositories\QuestionRepository;
use App\Repositories\TagRepository;
use App\Repositories\UserRepository;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    use ParsesSearchQueries;

    protected QuestionRepository $questionRepository;

    protected UserRepository $userRepository;

    protected TagRepository $tagRepository;

    public function __construct(
        QuestionRepository $questionRepository,
        UserRepository $userRepository,
        TagRepository $tagRepository
    ) {
        $this->questionRepository = $questionRepository;
        $this->userRepository = $userRepository;
        $this->tagRepository = $tagRepository;
    }

    public function show()
    {
        return view('search.show');
    }

    public function results(Request $request)
    {
        $query = $request->query('q', '');
        $sort = $request->query('sort', 'relevance');

        $searchData = $this->parseSearchQuery($query);

        $questions = $this->questionRepository->getFeed(20, $sort, $searchData);

        $userSearchTerm = ! empty($searchData['term']) ? $searchData['term'] : trim($query);
        $users = $this->userRepository->searchPaginated($userSearchTerm, 10);

        $tags = $this->tagRepository->getAllOrdered();

        if ($request->ajax() || $request->wantsJson()) {
            $questionsHtml = view('questions.partials.list', ['questions' => $questions])->render();
            if ($questions->isEmpty()) {
                $questionsHtml = view('partials.no-content', [
                    'icon' => 'search',
                    'title' => 'No questions found for your search',
                    'description' => 'Try adjusting your search terms or filters',
                ])->render();
            }
            $paginationHtml = $questions->hasPages()
                ? '<div class="mt-6">'.$questions->links()->toHtml().'</div>'
                : '';

            return response($questionsHtml.$paginationHtml);
        }

        return view('search.results', [
            'query' => $query,
            'questions' => $questions,
            'users' => $users,
            'sort' => $sort,
            'availableTags' => $tags,
        ]);
    }

    public function autocomplete(Request $request)
    {
        $query = $request->query('q', '');

        if (strlen(trim($query)) < 2) {
            return response()->json([
                'questions' => [],
                'users' => [],
            ]);
        }

        $searchData = $this->parseSearchQuery($query);

        $questions = $this->questionRepository->getFeed(3, 'relevance', $searchData);

        $userSearchTerm = ! empty($searchData['term']) ? $searchData['term'] : trim($query);
        $users = $this->userRepository->search($userSearchTerm, 3);

        return response()->json([
            'questions' => $questions->map(function ($q) {
                return [
                    'id' => $q->id,
                    'title' => $q->title,
                    'url' => route('questions.show', $q->id),
                    'vote_count' => $q->vote_count,
                    'author' => $q->content->author->username ?? 'Unknown',
                ];
            }),
            'users' => $users->map(function ($u) {
                return [
                    'id' => $u->id,
                    'username' => $u->username,
                    'url' => route('users.show', $u->username),
                    'profile_picture' => $u->getProfilePicture(),
                ];
            }),
        ]);
    }
}
