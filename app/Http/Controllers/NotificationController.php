<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        
        $notifications = Notification::where('id_reader', $user->id)
            ->with([
                'answerNotification.answer.content.author',
                'answerNotification.answer.question.content',
                'voteNotification.vote.voter',
                'voteNotification.vote.content.question',
                'voteNotification.vote.content.answer'
            ])
            ->orderBy('date', 'desc')
            ->paginate(20);

        $filtered = $notifications->getCollection()
            ->map(function ($notification) {
                $notification->type = $notification->getType();
                $notification->data = $this->getNotificationDisplayData($notification);
                return $notification->data ? $notification : null;
            })
            ->filter()
            ->values();
        
        $notifications->setCollection($filtered);

        $unreadCount = Notification::where('id_reader', $user->id)
            ->where('is_read', false)
            ->with(['answerNotification.answer', 'voteNotification.vote'])
            ->get()
            ->filter(fn($n) => $this->getNotificationDisplayData($n) !== null)
            ->count();

        if ($request->wantsJson()) {
            return $this->sendResponse($notifications, 'Notifications retrieved successfully.');
        }

        return view('pages.notifications', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount
        ]);
    }

    public function markAsRead(Request $request, Notification $notification)
    {
        if ($notification->id_reader !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $notification->update(['is_read' => true]);

        if ($request->wantsJson()) {
            return $this->sendResponse($notification, 'Notification marked as read.');
        }

        return back();
    }

    public function markAllAsRead(Request $request)
    {
        $user = Auth::user();
        
        Notification::where('id_reader', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        if ($request->wantsJson()) {
            return $this->sendResponse(null, 'All notifications marked as read.');
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroy(Request $request, Notification $notification)
    {
        if ($notification->id_reader !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        DB::table('new_answer_notification')->where('id', $notification->id)->delete();
        DB::table('new_vote_notification')->where('id', $notification->id)->delete();
           
        $notification->delete();

        if ($request->wantsJson()) {
            return $this->sendResponse(null, 'Notification deleted successfully.');
        }

        return back()->with('success', 'Notification deleted.');
    }

    public function unreadCount(Request $request)
    {
        $user = Auth::user();
        $count = $user->unreadNotificationsCount();

        return $this->sendResponse(['count' => $count], 'Unread count retrieved.');
    }

    private function getNotificationDisplayData(Notification $notification)
    {
        $type = $notification->getType();
    
        if ($type === 'answer') {
            $answer = $notification->answerNotification?->answer;
            if (!$answer) return null;
            
            return [
                'message' => $answer->content->author->username . ' answered your question',
                'question_title' => $answer->question->title ?? 'your question',
                'question_id' => $answer->id_question,
                'answer_id' => $answer->id,
                'author' => $answer->content->author->username,
                'author_picture' => $answer->content->author->getProfilePicture(),
                'author_url' => route('users.show', $answer->content->author),
                'link_url' => route('questions.show', $answer->id_question),
            ];
        }
    
        if ($type === 'vote') {
            $vote = $notification->voteNotification?->vote;
            if (!$vote) return null;
            
            $content = $vote->content;
            $voteType = $vote->value > 0 ? 'upvoted' : 'downvoted';
            
            if ($content->question()->exists()) {
                $question = $content->question;
                return [
                    'message' => $vote->voter->username . ' ' . $voteType . ' your question',
                    'question_title' => $question->title ?? 'your question',
                    'question_id' => $question->id,
                    'voter' => $vote->voter->username,
                    'voter_picture' => $vote->voter->getProfilePicture(),
                    'voter_url' => route('users.show', $vote->voter),
                    'vote_value' => $vote->value,
                    'link_url' => route('questions.show', $question->id),
                ];
            }
            
            if ($content->answer()->exists()) {
                $answer = $content->answer;
                return [
                    'message' => $vote->voter->username . ' ' . $voteType . ' your answer',
                    'question_title' => $answer->question->title ?? 'a question',
                    'question_id' => $answer->id_question,
                    'answer_id' => $answer->id,
                    'voter' => $vote->voter->username,
                    'voter_picture' => $vote->voter->getProfilePicture(),
                    'voter_url' => route('users.show', $vote->voter),
                    'vote_value' => $vote->value,
                    'link_url' => route('questions.show', $answer->id_question),
                ];
            }
        }
    
        return null;
    }
}
