<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Models\Question;
use App\Models\Answer;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(User::all());
    }

    public function show(User $user): RedirectResponse|View
    {
        if ($user->id == auth()->id()) {
            return redirect()->route('profile.show');
        }

        return view('pages.profile', compact('user'));
    }

    public function questions(?User $user): View
    {
        $questions = $user->questions()
            ->with('content')
            ->withCount('answers')
            ->with(['content' => fn($q) => $q->withCount('votes')])
            ->get();

        return view('dashboard.questions', ['questions' => $questions, 'profileUser' => $user]);
    }

    public function answers(?User $user): View
    {
        $answers = $user->answers()
            ->with('content')
            ->with('question.content')
            ->withCount('comments')
            ->with(['content' => fn($q) => $q->withCount('votes')])
            ->get();

        return view('dashboard.answers', ['answers' => $answers, 'profileUser' => $user]);
    }
}
