<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Repositories\UserRepository;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    protected UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = $request->query('limit', 20);
        $users = $this->userRepository->getPaginated($perPage);

        return $this->sendResponse($users, 'Users retrieved successfully.');
    }

    public function show(Request $request, User $user)
    {
        if ($user->isDeleted()) {
            if ($request->wantsJson()) {
                return $this->sendError('The requested user profile does not exist.', [], 404);
            }

            return redirect()->back()->with('error', 'The requested user profile does not exist.');
        }

        if ($user->id == auth()->id()) {
            if ($request->wantsJson()) {
                return $this->sendResponse($user, 'User retrieved successfully.');
            }

            return redirect()->route('profile.show');
        }

        if ($request->wantsJson()) {
            return $this->sendResponse($user, 'User retrieved successfully.');
        }

        $questions = $this->userRepository->getAllUserQuestions($user);
        $answers = $this->userRepository->getAllUserAnswers($user);
        $badges = $user->badges ?? collect();

        return view('profile.show', [
            'user' => $user,
            'questions' => $questions,
            'answers' => $answers,
            'badges' => $badges,
        ]);
    }

    public function questions(Request $request, ?User $user)
    {
        try {
            if (! $user) {
                abort(404);
            }

            $perPage = $request->query('limit', 10);
            $questions = $this->userRepository->getUserQuestions($user, $perPage);

            if ($request->wantsJson()) {
                return $this->sendResponse($questions, 'User questions retrieved successfully.');
            }

            return view('dashboard.questions', ['questions' => $questions, 'profileUser' => $user]);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->sendError('Error fetching questions.', [], 500);
            }

            return back()->withErrors('Error fetching questions.');
        }
    }

    public function answers(Request $request, ?User $user)
    {
        try {
            if (! $user) {
                abort(404);
            }

            $perPage = $request->query('limit', 10);
            $answers = $this->userRepository->getUserAnswers($user, $perPage);

            if ($request->wantsJson()) {
                return $this->sendResponse($answers, 'User answers retrieved successfully.');
            }

            return view('dashboard.answers', ['answers' => $answers, 'profileUser' => $user]);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->sendError('Error fetching answers.', [], 500);
            }

            return back()->withErrors('Error fetching answers.');
        }
    }
}
