<?php

namespace App\Http\Controllers; // <--- CORREÇÃO AQUI (tinha falta da barra \)

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Question;
use App\Models\Answer;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * US401: Mostra as perguntas do utilizador logado
     */
    public function myQuestions(): View
    {
        $userId = Auth::id();

        $questions = Question::whereHas('content', fn($q) => $q->where('id_author', $userId))
            ->with('content')
            ->withCount('answers')
            ->with(['content' => fn($q) => $q->withCount('votes')])
            ->get();

        return view('dashboard.questions', ['questions' => $questions]);
    }

    /**
     * US402: Mostra as respostas do utilizador logado
     */
    public function myAnswers(): View
    {
        $userId = Auth::id();

        $answers = Answer::whereHas('content', fn($q) => $q->where('id_author', $userId))
            ->with('content')
            ->with('question.content')
            ->withCount('comments')
            ->with(['content' => fn($q) => $q->withCount('votes')])
            ->get();
        
        return view('dashboard.answers', ['answers' => $answers]);
    }
}