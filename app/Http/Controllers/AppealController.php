<?php

namespace App\Http\Controllers;

use App\Models\Appeal;
use App\Models\User;
use App\Repositories\AppealRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AppealController extends Controller
{
    protected AppealRepository $appealRepository;

    public function __construct(AppealRepository $appealRepository)
    {
        $this->appealRepository = $appealRepository;
    }

    public function store(Request $request)
    {
        if (!Auth::check()) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
            }
            return redirect()->route('login');
        }

        $user = Auth::user();

        if (!$user->isBanned()) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'You are not banned.'], 400);
            }
            return back()->withErrors(['msg' => 'You are not banned.']);
        }

        if ($this->appealRepository->hasPendingAppeal($user)) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'You already have a pending appeal.'], 400);
            }
            return back()->withErrors(['msg' => 'You already have a pending appeal.']);
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $this->appealRepository->createAppeal($user, $validated['reason']);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Appeal submitted successfully.']);
        }

        return back()->with('success', 'Appeal submitted successfully.');
    }

    public function index()
    {
        $appeals = $this->appealRepository->getPendingAppeals();

        return view('admin.appeals.index', compact('appeals'));
    }

    public function handle(Request $request, Appeal $appeal)
    {
        $validated = $request->validate([
            'action' => 'required|in:accept,reject',
        ]);

        $admin = Auth::user();
        
        if (!$admin->isAdmin()) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
            }
            abort(403);
        }

        DB::transaction(function () use ($appeal, $admin, $validated) {
            $this->appealRepository->handleAppeal($appeal, $admin, $validated['action']);
        });

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Appeal handled successfully.']);
        }

        return back()->with('success', 'Appeal handled successfully.');
    }
}
