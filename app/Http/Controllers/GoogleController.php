<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Repositories\UserRepository;
use Auth;
use Laravel\Socialite\Socialite;

class GoogleController extends Controller
{
    protected UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function redirectForLink()
    {
        session(['google_link_intent' => true]);
        session(['google_link_user_id' => Auth::id()]);

        return Socialite::driver('google')->redirect();
    }

    public function callbackGoogle()
    {
        try {
            $google_user = Socialite::driver('google')->stateless()->user();
        } catch (\Exception $e) {
            session()->forget(['google_link_intent', 'google_link_user_id']);

            return redirect('/login')->with('error', 'Google authentication failed.');
        }

        $isLinkIntent = session('google_link_intent', false);
        $linkUserId = session('google_link_user_id');
        session()->forget(['google_link_intent', 'google_link_user_id']);

        if ($isLinkIntent && $linkUserId) {
            $user = User::find($linkUserId);

            if (! $user) {
                return redirect('/login')->with('error', 'User session expired. Please login again.');
            }

            $existingUser = User::where('id_oauth', $google_user->getId())->first();

            if ($existingUser && $existingUser->id !== $user->id) {
                return redirect()->route('profile.edit')->with('error', 'This Google account is already connected to another user.');
            }

            $user->id_oauth = $google_user->getId();
            $user->save();

            if (! Auth::check()) {
                Auth::login($user);
            }

            return redirect()->route('profile.edit')->with('success', 'Google account connected successfully.');
        }

        if (Auth::check()) {
            $user = Auth::user();

            $existingUser = User::where('id_oauth', $google_user->getId())->first();

            if ($existingUser && $existingUser->id !== $user->id) {
                return redirect()->route('profile.edit')->with('error', 'This Google account is already connected to another user.');
            }

            $user->id_oauth = $google_user->getId();
            $user->save();

            return redirect()->route('profile.edit')->with('success', 'Google account connected successfully.');
        }

        $user = User::where('id_oauth', $google_user->getId())->first();

        if (! $user) {
            try {
                if (User::where('email', $google_user->getEmail())->exists()) {
                    return redirect('/login')->with('error', 'An account with this email already exists. Please login using your credentials and connect Google for an easier sign in.');
                }
                $username = explode('@', $google_user->getEmail())[0];
                $originalUsername = $username;
                $counter = 1;
                while (User::where('username', $username)->exists()) {
                    $username = $originalUsername.'-'.$counter;
                    $counter++;
                }

                $new_user = $this->userRepository->create([
                    'username' => $username,
                    'email' => $google_user->getEmail(),
                    'id_oauth' => $google_user->getId(),
                ]);
            } catch (\Exception $e) {
                return redirect('/login')->with('error', 'Failed to create user: '.$e->getMessage());
            }

            Auth::login($new_user);
        } else {
            if ($user->isDeleted()) {
                return redirect('/login')->with('error', 'This account has been deleted.');
            }

            Auth::login($user);
        }

        return redirect()->intended('/');
    }

    public function disconnectGoogle()
    {
        $user = Auth::user();

        if (! $user->password) {
            return redirect()->back()->with('error', 'You cannot disconnect your Google account because you have no password set. Please set a password first.');
        }

        $user->id_oauth = null;
        $user->save();

        return redirect()->back()->with('success', 'Google account disconnected successfully.');
    }
}
