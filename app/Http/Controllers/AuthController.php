<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Exception;

class AuthController extends Controller
{
    protected UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function loginForm(): RedirectResponse|View
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->filled('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('home'));
        }

        return back()->with(
            'error', 'The provided credentials do not match our records.'
        )->onlyInput('email');
    }

    public function registerForm(): RedirectResponse|View
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:250|unique:reader',
            'email' => 'required|email|max:250|unique:reader',
            'password' => 'required|min:8|confirmed',
        ]);

        try {
            $this->userRepository->create($request->only('username', 'email', 'password'));

            $credentials = $request->only('email', 'password');
            Auth::attempt($credentials);

            $request->session()->regenerate();

            return redirect()->route('home')
                ->withSuccess('You have successfully registered & logged in!');
        } catch (Exception $e) {
            return back()->withInput()->withErrors('Registration failed. Please try again.');
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->withSuccess('You have logged out successfully!');
    }

    public function showRecoverPasswordForm(): View
    {
        return view('auth.recover');
    }
}
