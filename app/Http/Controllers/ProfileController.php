<?php

namespace App\Http\Controllers;

use App\Repositories\UserRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    protected UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function show(Request $request)
    {
        $user = Auth::user();

        if ($request->wantsJson()) {
            return $this->sendResponse($user, 'Profile retrieved successfully.');
        }

        $questions = $this->userRepository->getAllUserQuestions($user);
        $answers = $this->userRepository->getAllUserAnswers($user);
        $badges = $user->badges ?? collect();

        return view('profile.show', [
            'user' => $user,
            'questions' => $questions,
            'answers' => $answers,
            'badges' => $badges,
        ]);
    }

    public function edit(): View
    {
        $user = Auth::user();

        return view('profile.edit', ['user' => $user]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'username' => 'required|string|max:255|unique:reader,username,'.$user->id,
            'email' => 'required|email|max:255|unique:reader,email,'.$user->id,
        ]);

        try {
            $this->userRepository->update($user, $validated);

            if ($request->wantsJson()) {
                return $this->sendResponse($user, 'Profile successfully updated!');
            }

            return redirect()->route('profile.show')
                ->with('status', 'profile-updated');
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->sendError('Error updating profile.', [], 500);
            }

            return back()->withErrors('Error updating profile.');
        }
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $rules = [
            'new_password' => 'required|string|min:8|confirmed',
        ];

        if ($user->password) {
            $rules['current_password'] = ['required', 'string', function ($attribute, $value, $fail) use ($user) {
                if (! Hash::check($value, $user->password)) {
                    $fail('The current password is incorrect.');
                }
            }];
        }

        $validated = $request->validate($rules);

        try {
            $this->userRepository->update($user, ['password' => $validated['new_password']]);

            if ($request->wantsJson()) {
                return $this->sendResponse([], 'Password changed successfully!');
            }

            return redirect()->route('profile.show')
                ->with('status', 'password-updated');
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->sendError('Error changing password.', [], 500);
            }

            return back()->withErrors('Error changing password.');
        }
    }

    public function updateProfilePicture(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'profile_picture' => 'required|image|mimes:png,jpg,jpeg,gif|max:2048',
        ]);

        try {
            $file = $request->file('profile_picture');
            $fileName = $file->hashName();

            $file->storeAs('profiles', $fileName, 'qnect');

            $this->userRepository->update($user, ['profile_picture' => $fileName]);

            if ($request->wantsJson()) {
                return $this->sendResponse(['profile_picture' => $user->getProfilePicture()], 'Profile picture updated successfully!');
            }

            return redirect()->route('profile.show')
                ->with('status', 'profile-picture-updated');
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->sendError('Error updating profile picture.', [], 500);
            }

            return back()->withErrors('Error updating profile picture.');
        }
    }

    public function destroy(Request $request)
    {
        $user = Auth::user();

        $this->authorize('delete', $user);

        try {
            $this->userRepository->deleteAccount($user);

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->wantsJson()) {
                return $this->sendResponse([], 'Account deleted successfully.');
            }

            return redirect()->route('home')
                ->with('status', 'account-deleted');
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->sendError('Error deleting account.', [], 500);
            }

            return back()->withErrors('Error deleting account.');
        }
    }
}
