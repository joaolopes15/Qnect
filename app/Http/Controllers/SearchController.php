<?php

namespace App\Http\Controllers;

use App\Repositories\QuestionRepository;
use App\Repositories\UserRepository;
use App\Services\SearchService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    protected QuestionRepository $questionRepository;
    protected UserRepository $userRepository;
    protected SearchService $searchService;

    public function __construct(
        QuestionRepository $questionRepository,
        UserRepository $userRepository,
        SearchService $searchService
    ) {
        $this->questionRepository = $questionRepository;
        $this->userRepository = $userRepository;
        $this->searchService = $searchService;
    }

    public function show()
    {
        return view('search.show');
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
    
        $userSearchTerm = !empty($searchData['term']) ? $searchData['term'] : trim($query);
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
