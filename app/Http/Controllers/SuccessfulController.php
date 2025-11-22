<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class SuccessfulController extends Controller
{
    /**
     * Display the successful login page.
     */
    public function index(): View
    {
        return view('pages.successful');
    }
}