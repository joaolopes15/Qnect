<?php

namespace App\Http\Controllers;

use App\Mail\MailModel;
use App\Repositories\PasswordResetRepository;
use App\Repositories\UserRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class MailController extends Controller
{
    protected PasswordResetRepository $passwordResetRepository;

    protected UserRepository $userRepository;

    public function __construct(
        PasswordResetRepository $passwordResetRepository,
        UserRepository $userRepository
    ) {
        $this->passwordResetRepository = $passwordResetRepository;
        $this->userRepository = $userRepository;
    }

    public function sendPasswordRecovery(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $email = $request->email;

        $user = $this->userRepository->findBy('email', $email);

        if ($user) {
            $resetData = $this->passwordResetRepository->createToken($email);
            $token = $resetData['token'];

            $resetUrl = route('password.reset.form', ['token' => $token]);

            $mailData = [
                'subject' => 'Qnect | Password Recovery',
                'email' => $email,
                'resetUrl' => $resetUrl,
                'userName' => $user->username,
            ];

            Mail::to($email)->send(new MailModel($mailData));
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'If an account with that email exists, a password reset link has been sent.',
            ]);
        }

        return redirect()->route('recover')->with('success', 'If an account with that email exists, a password reset link has been sent.');
    }
}
