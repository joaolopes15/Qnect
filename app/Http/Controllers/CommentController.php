<?php

namespace App\Http\Controllers;

use App\Repositories\CommentRepository;
use App\Models\Comment;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    protected CommentRepository $comments;

    public function __construct(CommentRepository $comments)
    {
        $this->middleware('auth');
        $this->comments = $comments;
    }

    public function storeAnswerComment(Request $request, int $answerId)
    {
        $request->validate(['content_body' => 'required|string|max:1000']);

        $this->comments->createForAnswer($request->content_body, $answerId);

        return back()->with('success', 'Comment added.');
    }

    public function storeCommentReply(Request $request, int $commentId)
    {
        $request->validate(['content_body' => 'required|string|max:1000']);

        $this->comments->createForComment($request->content_body, $commentId);

        return back()->with('success', 'Reply added.');
    }

    public function update(Request $request, Comment $comment)
    {
        $this->authorize('update', $comment);

        $request->validate(['content_body' => 'required|string|max:1000']);

        $this->comments->update($comment, $request->only('content_body'));

        return back()->with('success', 'Comment updated.');
    }

    public function destroy(Comment $comment)
    {
        $this->authorize('delete', $comment);

        $this->comments->delete($comment);

        return back()->with('success', 'Comment deleted.');
    }
}
