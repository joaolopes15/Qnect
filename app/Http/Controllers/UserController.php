<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User; // <-- Importa o teu modelo User
use Illuminate\View\View; // <-- Importa a classe View

class UserController extends Controller
{
    /**
     * Mostra o perfil de um utilizador específico.
     */
    public function show(string $id): View
{
    // 1. Encontra o utilizador (na tabela 'reader')
    // 2. Carrega ('with') a relação 'content' que definiste no User.php
    // 3. Para cada 'content', carrega a sua relação 'question'
    $user = User::with(['content', 'content.question'])->findOrFail($id);

    // 4. Envia os dados do $user para a view
    return view('users.show', [
        'user' => $user
    ]);
}
}
