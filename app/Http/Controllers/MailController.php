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

        return redirect()->route('home')->with('success', 'Email sent successfully!');
    }
}
