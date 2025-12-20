<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AdminManageTag;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TagController extends Controller
{
    public function index()
    {
        $tags = Tag::where('is_deleted', false)->withCount('content')->orderBy('name')->paginate(10);
        return view('admin.tags.index', compact('tags'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:tag,name'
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
                'message' => 'Tag created successfully.'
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
        DB::table('reader_tag_follow')->where('id_tag', $tag->id)->delete();
        $tag->update(['is_deleted' => true]);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Tag deleted successfully.'
            ]);
        }

        return redirect()->back()->with('success', 'Tag deleted successfully.');
    }
}