<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse; 

class ProfileController extends Controller
{
    public function show(): View
    {
        $user = Auth::user();
        return view('pages.profile', ['user' => $user]);
    }

    public function edit(): View
    {
        $user = Auth::user();
        return view('pages.profile-edit', ['user' => $user]);
    }

    public function update(Request $request) 
    {
        $user = Auth::user();

        $validated = $request->validate([
            'username' => 'required|string|max:255|unique:reader,username,'.$user->id,
            'email' => 'required|email|max:255|unique:reader,email,'.$user->id,
        ]);

        $user->username = $validated['username'];
        $user->email = $validated['email'];
        $user->save();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Profile successfully updated!',
            ]);
        }

        return redirect()->route('profile.show')
            ->with('status', 'profile-updated');
    }

    public function updatePassword(Request $request) 
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'string', function ($attribute, $value, $fail) use ($user) {
                if (! Hash::check($value, $user->password)) {
                    $fail('The current password is incorrect.');
                }
            }],
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $user->password = Hash::make($validated['new_password']);
        $user->save();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Password changed successfully!',
            ]);
        }

        return redirect()->route('profile.show')
            ->with('status', 'password-updated');
    }
}