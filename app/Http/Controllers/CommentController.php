<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Comment;
use App\Repositories\CommentRepository;
use Illuminate\Http\Request;
use Exception;

class CommentController extends Controller
{
    protected CommentRepository $commentRepository;

    public function __construct(CommentRepository $commentRepository)
    {
        $this->commentRepository = $commentRepository;
    }

    public function storeAnswerComment(Request $request, Answer $answer)
    {
        if ($answer->content->is_deleted) {
            return back()->withErrors('Cannot comment on a deleted answer.');
        }

        $request->validate(['content_body' => 'required|string']);

        try {
            $this->authorize('create', Comment::class);

            $this->commentRepository->createForAnswer(
                $request->only('content_body'),
                $answer->id
            );

            return back()->with('success', 'Comment posted successfully!');

        } catch (Exception $e) {
            return back()->withErrors('Error posting comment.');
        }
    }

    public function storeCommentReply(Request $request, Comment $comment)
    {
        if ($comment->content->is_deleted) {
            return back()->withErrors('Cannot reply to a deleted comment.');
        }

        $request->validate(['content_body' => 'required|string']);

        try {
            $this->authorize('create', Comment::class);

            $this->commentRepository->createForComment(
                $request->only('content_body'),
                $comment->id
            );

            return back()->with('success', 'Reply posted successfully!');

        } catch (Exception $e) {
            return back()->withErrors('Error posting reply.');
        }
    }

    public function update(Request $request, Comment $comment)
    {
        $this->authorize('update', $comment);
        $request->validate(['content_body' => 'required|string']);

        try {
            $this->commentRepository->update($comment, $request->only('content_body'));
            return back()->with('success', 'Comment updated successfully!');

        } catch (Exception $e) {
            return back()->withErrors('Error updating comment.');
        }
    }

    public function destroy(Request $request, Comment $comment)
    {
        try {
            $this->authorize('delete', $comment);
            $this->commentRepository->delete($comment);
            return back()->with('success', 'Comment deleted successfully.');

        } catch (Exception $e) {
            return back()->withErrors('Error deleting comment.');
        }
    }
}