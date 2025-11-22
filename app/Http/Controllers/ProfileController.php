<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class ProfileController extends Controller
{

    public function show(string $id): View
    {
        $user = User::findOrFail($id);


        $isOwner = Auth::check() && Auth::id() == $user->id;

        return view('pages.profile', [
            'user' => $user,
            'isOwner' => $isOwner
        ]);
    }


    public function edit(): View
    {
        $user = Auth::user();
        return view('pages.profile-edit', ['user' => $user]);
    }


    public function update(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'username' => 'required|string|max:255|unique:reader,username,' . $user->id,
            'email' => 'required|email|max:255|unique:reader,email,' . $user->id,
            // Adicionar validação de imagem futura(?)
        ]);

        $user->username = $validated['username'];
        $user->email = $validated['email'];
        $user->save();

        return redirect()->route('profile.show', $user->id)
            ->with('status', 'profile-updated');
    }
}