<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        // TODO: Add pagination or filtering if needed
        return response()->json(User::all());
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user): View
    {
        return view('pages.profile', compact('user'));
    }
}
