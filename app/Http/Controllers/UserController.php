<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\Question;
use App\Models\Answer;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $users = User::all();
        return $this->sendResponse($users, 'Users retrieved successfully.');
    }

    public function show(Request $request, User $user)
    {
        if ($user->id == auth()->id()) {
            if ($request->wantsJson()) {
                return $this->sendResponse($user, 'User retrieved successfully.');
            }
            return redirect()->route('profile.show');
        }

        if ($request->wantsJson()) {
            return $this->sendResponse($user, 'User retrieved successfully.');
        }

        return view('pages.profile', compact('user'));
    }

    public function questions(Request $request, ?User $user)
    {
        $questions = $user->questions()
            ->with('content')
            ->withCount('answers')
            ->with(['content' => fn($q) => $q->withCount('votes')])
            ->get();

        if ($request->wantsJson()) {
            return $this->sendResponse($questions, 'User questions retrieved successfully.');
        }

        return view('dashboard.questions', ['questions' => $questions, 'profileUser' => $user]);
    }

    public function answers(Request $request, ?User $user)
    {
        $answers = $user->answers()
            ->with('content')
            ->with('question.content')
            ->withCount('comments')
            ->with(['content' => fn($q) => $q->withCount('votes')])
            ->get();

        if ($request->wantsJson()) {
            return $this->sendResponse($answers, 'User answers retrieved successfully.');
        }

        return view('dashboard.answers', ['answers' => $answers, 'profileUser' => $user]);
    }
}