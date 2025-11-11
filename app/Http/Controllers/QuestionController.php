<?php

namespace App\Http\Controllers;

use App\Models\Question;

class QuestionController extends Controller
{
    public function index()
    {
        // eager load related content to avoid N+1 queries
        $questions = Question::with('content')->get();

        return view('questions.index', compact('questions'));
    }
}
