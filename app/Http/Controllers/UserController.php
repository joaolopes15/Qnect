<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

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
}
