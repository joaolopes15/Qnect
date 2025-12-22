<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Repositories\CommentRepository;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    protected CommentRepository $comments;

    public function __construct(CommentRepository $comments)
    {
        $this->middleware('auth');
        $this->comments = $comments;
    }

    public function store(Request $request)
    {
        $this->authorize('create', Comment::class);

        $request->validate([
            'answer_id' => 'required|integer|exists:answer,id',
            'content_body' => 'required|string|max:1000',
        ]);

        $comment = $this->comments->createForAnswer($request->content_body, $request->answer_id);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Comment added successfully!',
                'data' => [
                    'id' => $comment->id,
                    'content_body' => $comment->content->content_body,
                    'author' => $comment->content->author->username ?? 'Unknown',
                    'update_url' => route('comments.update', $comment->id),
                    'delete_url' => route('comments.destroy', $comment->id),
                ],
                'html' => view('questions.partials.comment', ['comment' => $comment])->render(),
            ]);
        }

        return back()->with('success', 'Comment added.');
    }

    public function storeReply(Request $request, int $commentId)
    {
        $this->authorize('create', Comment::class);

        $request->validate(['content_body' => 'required|string|max:1000']);

        $comment = $this->comments->createForComment($request->content_body, $commentId);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Comment added successfully!',
                'data' => [
                    'id' => $comment->id,
                    'content_body' => $comment->content->content_body,
                    'author' => $comment->content->author->username ?? 'Unknown',
                    'update_url' => route('comments.update', $comment->id),
                    'delete_url' => route('comments.destroy', $comment->id),
                ],
                'html' => view('questions.partials.comment', ['comment' => $comment])->render(),
            ]);
        }

        return back()->with('success', 'Comment added.');
    }

    public function update(Request $request, Comment $comment)
    {
        $this->authorize('update', $comment);

        $request->validate(['content_body' => 'required|string|max:1000']);

        $this->comments->update($comment, $request->only('content_body'));

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Comment updated successfully!',
                'data' => ['body' => $request->content_body, 'id' => $comment->id],
            ]);
        }

        return back()->with('success', 'Comment updated.');
    }

    public function destroy(Request $request, Comment $comment)
    {
        $this->authorize('delete', $comment);

        $this->comments->delete($comment);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Comment deleted successfully!',
                'data' => [
                    'id' => $comment->id,
                    'content_body' => '[deleted]',
                    'is_deleted' => true,
                ],
            ]);
        }

        return back()->with('success', 'Comment deleted.');
    }
}
