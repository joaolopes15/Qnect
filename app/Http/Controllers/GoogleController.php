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

    public function callbackGoogle()
    {

        $google_user = Socialite::driver('google')->stateless()->user();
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
            Auth::login($user);
        }

        return redirect()->intended('/');
    }
}
