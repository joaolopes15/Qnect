<?php

namespace App\Http\Controllers;

use App\Mail\MailModel;
use Illuminate\Http\Request;
use Mail;

class MailController extends Controller
{
    public function sendPasswordRecovery(Request $request)
    {
        $mailData = [
            'subject' => 'Qnect | Password Recovery',
            'email' => $request->email,
        ];

        Mail::to($request->email)->send(new MailModel($mailData));

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'If an account with that email exists, a password reset link has been sent.',
            ]);
        }

        return redirect()->route('home')->withSuccess('Email sent successfully!');
    }
}
