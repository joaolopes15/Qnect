<?php

namespace App\Http\Controllers;

use App\Repositories\PasswordResetRepository;
use App\Repositories\UserRepository;
use App\Repositories\BadgeRepository;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    protected UserRepository $userRepository;
    protected PasswordResetRepository $passwordResetRepository;
    protected BadgeRepository $badgeRepository;

    public function __construct(
        UserRepository $userRepository,
        PasswordResetRepository $passwordResetRepository,
        BadgeRepository $badgeRepository
    ) {
        $this->userRepository = $userRepository;
        $this->passwordResetRepository = $passwordResetRepository;
        $this->badgeRepository = $badgeRepository;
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
            $user = Auth::user();

            if ($user->isDeleted()) {
                Auth::logout();

                return back()->with(
                    'error', 'This account has been deleted.'
                )->onlyInput('email');
            }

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
            $user = $this->userRepository->create($request->only('username', 'email', 'password'));

            $credentials = $request->only('email', 'password');
            Auth::attempt($credentials);

            $request->session()->regenerate();

            try {
                $this->badgeRepository->awardNewcomerBadge($user);
            } catch (\Exception $e) {
                \Log::warning('Could not award newcomer badge: ' . $e->getMessage());
            }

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

    public function showResetForm(Request $request, string $token)
    {
        $passwordReset = $this->passwordResetRepository->findByToken($token);

        if (! $passwordReset) {
            return redirect()->route('recover')
                ->with('error', 'Invalid or expired password reset token.');
        }

        if (Auth::check() && Auth::user()->email !== $passwordReset->email) {
            return redirect()->route('home')
                ->with('error', 'You are logged in as a different user. Please logout to reset this password.');
        }

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $passwordReset->email,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $passwordReset = $this->passwordResetRepository->findByToken($request->token);

        if (! $passwordReset) {
            return back()->withErrors(['token' => 'Invalid or expired password reset token.']);
        }

        if ($passwordReset->email !== $request->email) {
            return back()->withErrors(['email' => 'Email does not match the reset request.']);
        }

        if (Auth::check() && Auth::user()->email !== $request->email) {
            return back()->withErrors(['email' => 'You are logged in as a different user.']);
        }

        $user = $this->userRepository->findBy('email', $request->email);

        if (! $user) {
            return back()->withErrors(['email' => 'User not found.']);
        }

        $this->userRepository->update($user, [
            'password' => $request->password,
        ]);

        $this->passwordResetRepository->deleteToken($passwordReset);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Password has been reset successfully.',
            ]);
        }

        return redirect()->route('login')
            ->with('success', 'Your password has been reset successfully. You can now log in with your new password.');
    }
}
