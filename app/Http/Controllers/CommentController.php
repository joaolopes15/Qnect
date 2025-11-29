<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Content;
use App\Models\Comment;
use App\Models\Answer;
use Illuminate\Support\Facades\Auth;

class CommentController extends Controller
{

    public function storeAnswerComment(Request $request, $answerId)
    {
        $request->validate(['content_body' => 'required|string|max:1000']);

        $content = $this->createContent($request->content_body);

        $comment = new Comment();
        $comment->id = $content->id; 
        $comment->parent_answer_id = $answerId;
        $comment->parent_comment_id = null; 
        $comment->save();

        return redirect()->back()->with('success', 'Comment added successfully!');
    }


    public function storeCommentReply(Request $request, $commentId)
    {
        $request->validate(['content_body' => 'required|string|max:1000']);

        $content = $this->createContent($request->content_body);

        $comment = new Comment();
        $comment->id = $content->id;
        $comment->parent_answer_id = null; 
        $comment->parent_comment_id = $commentId;
        $comment->save();

        return redirect()->back()->with('success', 'Reply added successfully!');
    }

    private function createContent($body)
    {
        return Content::create([
            'content_body' => $body,
            'id_author' => Auth::id(),
            'creation_date' => now(),
            'last_edited_date' => now(),
            'id_last_editor' => Auth::id(),
            'is_deleted' => false
        ]);
    }
}