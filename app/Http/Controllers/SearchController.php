<?php

namespace App\Http\Controllers;

use App\Repositories\QuestionRepository;
use App\Repositories\TagRepository;
use App\Repositories\UserRepository;
use App\Services\SearchService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    protected QuestionRepository $questionRepository;

    protected UserRepository $userRepository;

    protected TagRepository $tagRepository;

    protected SearchService $searchService;

    public function __construct(
        QuestionRepository $questionRepository,
        UserRepository $userRepository,
        TagRepository $tagRepository,
        SearchService $searchService
    ) {
        $this->questionRepository = $questionRepository;
        $this->userRepository = $userRepository;
        $this->tagRepository = $tagRepository;
        $this->searchService = $searchService;
    }

    public function show()
    {
        return view('search.show');
    }

    public function results(Request $request)
    {
        $query = $request->query('q', '');
        $sort = $request->query('sort', 'relevance');

        $searchData = $this->searchService->parse($query);

        $questions = $this->questionRepository->getFeed(20, $sort, $searchData);

        $userSearchTerm = ! empty($searchData['term']) ? $searchData['term'] : trim($query);
        $users = $this->userRepository->searchPaginated($userSearchTerm, 10);

        $tags = $this->tagRepository->getAllOrdered();

        if ($request->ajax() || $request->wantsJson()) {
            $questionsHtml = view('partials.questions_list', ['questions' => $questions])->render();
            if ($questions->isEmpty()) {
                $questionsHtml = '<div class="text-center py-12 bg-gray-50 rounded-lg">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <p class="mt-4 text-gray-600">No questions found for your search.</p>
                </div>';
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

        $searchData = $this->searchService->parse($query);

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
