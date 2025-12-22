<?php

namespace App\Http\Controllers;

use App\Models\AdminManageTag;
use App\Models\Tag;
use App\Repositories\TagRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class TagController extends Controller
{
    protected TagRepository $tagRepository;

    public function __construct(TagRepository $tagRepository)
    {
        $this->tagRepository = $tagRepository;
    }

    public function adminIndex(Request $request)
    {
        $tagSearch = $request->query('tag_search');

        $tagsQuery = Tag::where('is_deleted', false)->withCount('content');

        if ($tagSearch) {
            $tagsQuery->where('name', 'ILIKE', '%'.$tagSearch.'%');
        }

        $tags = $tagsQuery->orderBy('name')->paginate(10)->appends(['tag_search' => $tagSearch]);

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('admin.tags.partials.tags-table', compact('tags'))->render(),
                'pagination' => $tags->links()->render(),
            ]);
        }

        return view('admin.tags.index', compact('tags'));
    }

    public function index(Request $request)
    {
        try {
            $search = $request->query('search', '');

            if (Auth::check()) {
                $followedTagIds = Auth::user()->followedTags()->pluck('tag.id')->toArray();
                $userId = Auth::id();

                 $tagsQuery = Tag::query()
                    ->where('is_deleted', false)
                    ->when($search, function ($query) use ($search) {
                        $query->where('name', 'ILIKE', '%'.$search.'%');
                    })
                    ->withCount(['content' => function ($query) {
                        $query->whereHas('question');
                    }])
                    ->withCount('followers')
                    ->withCount(['followers as is_followed_by_user' => function ($query) use ($userId) {
                        $query->where('id_reader', $userId);
                    }])
                    ->orderBy('is_followed_by_user', 'desc')
                    ->orderBy('followers_count', 'desc')
                    ->orderBy('name', 'asc');
                 
                 $tags = $tagsQuery->paginate(30);

                 foreach ($tags as $tag) {
                     $tag->is_following = in_array($tag->id, $followedTagIds);
                 }

            } else {
                 $tags = Tag::query()
                    ->where('is_deleted', false)
                    ->when($search, function ($query) use ($search) {
                        $query->where('name', 'ILIKE', '%'.$search.'%');
                    })
                    ->withCount(['content' => function ($query) {
                        $query->whereHas('question');
                    }])
                    ->withCount('followers')
                    ->orderBy('followers_count', 'desc')
                    ->orderBy('name', 'asc')
                    ->paginate(30);

                foreach ($tags as $tag) {
                    $tag->is_following = false;
                }
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'html' => view('tags.partials.grid', [
                        'tags' => $tags,
                        'search' => $search
                    ])->render(),
                ]);
            }

            return view('tags.index', [
                'tags' => $tags,
                'search' => $search,
            ]);

        } catch (Exception $e) {
            Log::error('Error fetching tags: '.$e->getMessage());

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unable to load tags at this time.',
                ], 500);
            }

            return view('tags.index', [
                'tags' => new \Illuminate\Pagination\LengthAwarePaginator([], 0, 30),
                'search' => '',
            ])->withErrors('Unable to load tags at this time.');
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:tag,name', 'regex:/^[a-zA-Z0-9\s]+$/'],
        ], [
            'name.regex' => 'Tag name can only contain letters, numbers, and spaces.',
        ]);

        $tag = Tag::create(['name' => $request->name]);

        if (auth()->check() && auth()->user()->isAdmin()) {
            AdminManageTag::create([
                'id_admin' => auth()->id(),
                'id_tag' => $tag->id,
                'action_date' => now(),
                'action_type' => 'create',
            ]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Tag created successfully.',
            ]);
        }

        return redirect()->back()->with('success', 'Tag created successfully.');
    }

    public function destroy($id)
    {
        $tag = Tag::findOrFail($id);

        if (auth()->check() && auth()->user()->isAdmin()) {
            AdminManageTag::create([
                'id_admin' => auth()->id(),
                'id_tag' => $tag->id,
                'action_date' => now(),
                'action_type' => 'delete',
            ]);
        }

        $tag->content()->detach();
        $tag->followers()->detach();
        $tag->update(['is_deleted' => true]);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Tag deleted successfully.',
            ]);
        }

        return redirect()->back()->with('success', 'Tag deleted successfully.');
    }

    public function toggleFollow(Request $request, Tag $tag)
    {
        try {
            if ($tag->is_deleted) {
                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Cannot follow a deleted tag.',
                    ], 422);
                }
                return redirect()->back()->withErrors('Cannot follow a deleted tag.');
            }

            $user = Auth::user();

            if ($user->isFollowingTag($tag->id)) {
                $user->followedTags()->detach($tag->id);
                $isFollowing = false;
                $message = 'Tag unfollowed successfully.';
            } else {
                $user->followedTags()->attach($tag->id);
                $isFollowing = true;
                $message = 'Tag followed successfully.';
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'is_following' => $isFollowing,
                ]);
            }

            return redirect()->back()->with('success', $message);

        } catch (Exception $e) {
            Log::error('Error toggling tag follow: '.$e->getMessage());

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unable to update tag follow status.',
                ], 500);
            }

            return redirect()->back()->withErrors('Unable to update tag follow status.');
        }
    }
}
