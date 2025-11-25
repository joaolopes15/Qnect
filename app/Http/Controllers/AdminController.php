<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $users = User::orderBy('id', 'asc')->paginate(20);

        if ($request->wantsJson()) {
            return $this->sendResponse($users, 'Users retrieved successfully.');
        }

        return view('admin.admin', compact('users'));
    }

    public function createUserPage()
    {
        return view('admin.create');
    }

    public function storeUser(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:255|unique:reader',
            'email' => 'required|string|email|max:255|unique:reader',
            'password' => 'required|string|min:8',
            'is_banned' => 'boolean',
        ]);

        $user = User::create([
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'registration_date' => now(),
            'is_banned' => $request->is_banned ?? false,
        ]);

        if ($request->wantsJson()) {
            return $this->sendResponse($user, 'User created successfully.');
        }

        return redirect()->route('admin.index')->with('success', 'User created successfully.');
    }

    public function editUserPage(User $user)
    {
        return view('admin.edit', compact('user'));
    }

    public function updateUser(Request $request, User $user)
    {
        $request->validate([
            'username' => 'required|string|max:255|unique:reader,username,'.$user->id,
            'email' => 'required|string|email|max:255|unique:reader,email,'.$user->id,
            'password' => 'nullable|string|min:8',
            'is_banned' => 'boolean',
        ]);

        $user->update([
            'username' => $request->username,
            'email' => $request->email,
            'password' => $request->password ? Hash::make($request->password) : $user->password,
            'is_banned' => $request->is_banned ?? false,
        ]);

        if ($request->wantsJson()) {
            return $this->sendResponse($user, 'User updated successfully.');
        }

        return redirect()->route('admin.index')->with('success', 'User updated successfully.');
    }
}