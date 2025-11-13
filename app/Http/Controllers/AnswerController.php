<?php

namespace App\Http\Controllers;

use App\Models\Answer;

class AnswerController extends Controller
{
    public function showByQuestion($id) {
    $answers = Answer::with('content')
        ->where('id_question', $id)
        ->get();

    return view('pages.answers', compact('answers'));
    }
}
