<?php

namespace App\Http\Controllers;

use App\Models\AdminCreateAdmin;
use App\Models\AdminCreateModerator;
use App\Models\Administrator;
use App\Models\AdminManageReader;
use App\Models\Moderator;
use App\Models\User;
use App\Repositories\UserRepository;
use Exception;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    protected UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);

        try {
            $perPage = $request->query('limit', 20);
            $userSearch = $request->query('user_search');
            $userFilter = $request->query('user_filter');
            $tagSearch = $request->query('tag_search');

            $usersQuery = User::query()
                ->where('username', 'NOT LIKE', 'deleted-%');

            if ($userSearch) {
                $usersQuery->where(function ($query) use ($userSearch) {
                    $query->where('username', 'ILIKE', '%'.$userSearch.'%')
                        ->orWhere('email', 'ILIKE', '%'.$userSearch.'%');
                });
            }

            if ($userFilter === 'banned') {
                $usersQuery->where('is_banned', true);
            } elseif ($userFilter === 'moderators') {
                $usersQuery->whereHas('moderator');
            } elseif ($userFilter === 'administrators') {
                $usersQuery->whereHas('administrator');
            }

            $users = $usersQuery->orderBy('id', 'asc')->paginate($perPage)->appends([
                'user_search' => $userSearch,
                'user_filter' => $userFilter,
            ]);

            $tagsQuery = \App\Models\Tag::where('is_deleted', false)->withCount('content');

            if ($tagSearch) {
                $tagsQuery->where('name', 'ILIKE', '%'.$tagSearch.'%');
            }

            $tags = $tagsQuery->orderBy('name')->paginate(10)->appends(['tag_search' => $tagSearch]);

            if ($request->wantsJson()) {
                $type = $request->query('type');
                if ($type === 'users') {
                    return response()->json([
                        'html' => view('admin.partials.users-table', compact('users'))->render(),
                        'pagination' => $users->links()->render(),
                    ]);
                } elseif ($type === 'tags') {
                    return response()->json([
                        'html' => view('admin.partials.tags-table', compact('tags'))->render(),
                        'pagination' => $tags->links()->render(),
                    ]);
                }

                return $this->sendResponse($users, 'Users retrieved successfully.');
            }

            return view('admin.admin', compact('users', 'tags'));
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->sendError('Error retrieving users.', [], 500);
            }

            return back()->withErrors('Error retrieving users.');
        }
    }

    public function createUserPage()
    {
        $this->authorize('create', User::class);

        return view('admin.create');
    }

    public function storeUser(Request $request)
    {
        $this->authorize('create', User::class);

        $request->validate([
            'username' => 'required|string|max:255|unique:reader',
            'email' => 'required|string|email|max:255|unique:reader',
            'password' => 'required|string|min:8',
            'is_banned' => 'boolean',
        ]);

        try {
            $user = $this->userRepository->create($request->only('username', 'email', 'password', 'is_banned'));

            if (auth()->user()->isAdmin()) {
                AdminManageReader::create([
                    'id_admin' => auth()->id(),
                    'id_reader' => $user->id,
                    'action_date' => now(),
                    'action_type' => 'create',
                ]);
            }

            if ($request->wantsJson()) {
                return $this->sendResponse($user, 'User created successfully.');
            }

            return redirect()->route('admin.index')->with('success', 'User created successfully.');
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->sendError('Error creating user.', [], 500);
            }

            return back()->withInput()->withErrors('Error creating user.');
        }
    }

    public function editUserPage(User $user)
    {
        $this->authorize('update', $user);

        return view('admin.edit', compact('user'));
    }

    public function updateUser(Request $request, User $user)
    {
        $this->authorize('update', $user);

        $request->validate([
            'username' => 'required|string|max:255|unique:reader,username,'.$user->id,
            'email' => 'required|string|email|max:255|unique:reader,email,'.$user->id,
            'password' => 'nullable|string|min:8',
            'is_banned' => 'boolean',
        ]);

        try {
            $this->userRepository->update($user, $request->only('username', 'email', 'password', 'is_banned'));

            if ($request->wantsJson()) {
                return $this->sendResponse($user, 'User updated successfully.');
            }

            return redirect()->route('admin.index')->with('success', 'User updated successfully.');
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->sendError('Error updating user.', [], 500);
            }

            return back()->withErrors('Error updating user.');
        }
    }

    public function makeModerator(User $user)
    {
        $this->authorize('promoteToModerator', $user);

        if ($user->isModerator()) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'User is already a moderator.'], 400);
            }

            return back()->withErrors('User is already a moderator.');
        }

        try {
            Moderator::create([
                'id_reader' => $user->id,
                'moderator_since' => now(),
            ]);

            if (auth()->user()->isAdmin()) {
                AdminCreateModerator::create([
                    'id_admin' => auth()->id(),
                    'id_moderator' => $user->id,
                    'creation_date' => now(),
                ]);
            }

            if (request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'User promoted to moderator successfully.']);
            }

            return redirect()->route('admin.index')->with('success', 'User promoted to moderator successfully.');
        } catch (Exception $e) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Error promoting user to moderator: '.$e->getMessage()], 500);
            }

            return back()->withErrors('Error promoting user to moderator: '.$e->getMessage());
        }
    }

    public function makeAdministrator(User $user)
    {
        $this->authorize('promoteToAdministrator', $user);

        if ($user->isAdmin()) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'User is already an administrator.'], 400);
            }

            return back()->withErrors('User is already an administrator.');
        }

        try {
            Administrator::create([
                'id_reader' => $user->id,
                'admin_since' => now(),
            ]);

            if (auth()->user()->isAdmin()) {
                AdminCreateAdmin::create([
                    'id_admin' => auth()->id(),
                    'id_new_admin' => $user->id,
                    'creation_date' => now(),
                ]);
            }

            if (request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'User promoted to administrator successfully.']);
            }

            return redirect()->route('admin.index')->with('success', 'User promoted to administrator successfully.');
        } catch (Exception $e) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Error promoting user to administrator: '.$e->getMessage()], 500);
            }

            return back()->withErrors('Error promoting user to administrator: '.$e->getMessage());
        }
    }

    public function removeModerator(User $user)
    {
        $this->authorize('demoteFromModerator', $user);

        if (! $user->isModerator()) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'User is not a moderator.'], 400);
            }

            return back()->withErrors('User is not a moderator.');
        }

        try {
            Moderator::where('id_reader', $user->id)->delete();

            if (request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'User demoted from moderator successfully.']);
            }

            return redirect()->route('admin.index')->with('success', 'User demoted from moderator successfully.');
        } catch (Exception $e) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Error demoting user from moderator: '.$e->getMessage()], 500);
            }

            return back()->withErrors('Error demoting user from moderator: '.$e->getMessage());
        }
    }

    public function removeAdministrator(User $user)
    {
        $this->authorize('demoteFromAdministrator', $user);

        if (! $user->isAdmin()) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'User is not an administrator.'], 400);
            }

            return back()->withErrors('User is not an administrator.');
        }

        try {
            Administrator::where('id_reader', $user->id)->delete();

            if (request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'User demoted from administrator successfully.']);
            }

            return redirect()->route('admin.index')->with('success', 'User demoted from administrator successfully.');
        } catch (Exception $e) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Error demoting user from administrator: '.$e->getMessage()], 500);
            }

            return back()->withErrors('Error demoting user from administrator: '.$e->getMessage());
        }
    }

    public function deleteUser(User $user)
    {
        $this->authorize('delete', $user);

        if ($user->isDeleted()) {
            if (request()->wantsJson()) {
                return $this->sendError('User is already deleted.', [], 400);
            }

            return back()->withErrors('User is already deleted.');
        }

        try {
            $isDeletingSelf = auth()->check() && auth()->id() === $user->id;

            if (auth()->user()->isAdmin() && ! $isDeletingSelf) {
                AdminManageReader::create([
                    'id_admin' => auth()->id(),
                    'id_reader' => $user->id,
                    'action_date' => now(),
                    'action_type' => 'delete',
                ]);
            }

            $this->userRepository->deleteAccount($user);

            if ($isDeletingSelf) {
                auth()->logout();
                request()->session()->invalidate();
                request()->session()->regenerateToken();
            }

            if (request()->wantsJson()) {
                return $this->sendResponse([
                    'deleted_self' => $isDeletingSelf,
                ], 'User deleted successfully.');
            }

            if ($isDeletingSelf) {
                return redirect()->route('login')->with('success', 'Your account has been deleted successfully.');
            }

            return redirect()->route('admin.index')->with('success', 'User deleted successfully.');
        } catch (Exception $e) {
            if (request()->wantsJson()) {
                return $this->sendError('Error deleting user: '.$e->getMessage(), [], 500);
            }

            return back()->withErrors('Error deleting user: '.$e->getMessage());
        }
    }

    public function banUser(User $user)
    {
        $this->authorize('ban', $user);

        if ($user->is_banned) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'User is already banned.'], 400);
            }

            return back()->withErrors('User is already banned.');
        }

        try {
            $user->is_banned = true;
            $user->save();

            if (auth()->user()->isAdmin()) {
                AdminManageReader::create([
                    'id_admin' => auth()->id(),
                    'id_reader' => $user->id,
                    'action_date' => now(),
                    'action_type' => 'block',
                ]);
            }

            if (request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'User banned successfully.']);
            }

            return redirect()->route('admin.index')->with('success', 'User banned successfully.');
        } catch (Exception $e) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Error banning user: '.$e->getMessage()], 500);
            }

            return back()->withErrors('Error banning user: '.$e->getMessage());
        }
    }

    public function unbanUser(User $user)
    {
        $this->authorize('unban', $user);

        if (! $user->is_banned) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'User is not banned.'], 400);
            }

            return back()->withErrors('User is not banned.');
        }

        try {
            $user->is_banned = false;
            $user->save();

            if (auth()->user()->isAdmin()) {
                AdminManageReader::create([
                    'id_admin' => auth()->id(),
                    'id_reader' => $user->id,
                    'action_date' => now(),
                    'action_type' => 'unblock',
                ]);
            }

            if (request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'User unbanned successfully.']);
            }

            return redirect()->route('admin.index')->with('success', 'User unbanned successfully.');
        } catch (Exception $e) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Error unbanning user: '.$e->getMessage()], 500);
            }

            return back()->withErrors('Error unbanning user: '.$e->getMessage());
        }
    }
}
