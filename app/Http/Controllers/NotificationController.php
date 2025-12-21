<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Repositories\NotificationRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Pagination\LengthAwarePaginator;

class NotificationController extends Controller
{
    protected NotificationRepository $notificationRepository;

    public function __construct(NotificationRepository $notificationRepository)
    {
        $this->notificationRepository = $notificationRepository;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $perPage = 20;
        $currentPage = $request->get('page', 1);
        
        // Get all valid notifications (already filtered by repository)
        $allNotifications = Notification::where('id_reader', $user->id)
            ->where(function ($query) {
                $query->whereHas('answerNotification.answer.content', function ($q) {
                    $q->where('is_deleted', false);
                })
                ->orWhereHas('voteNotification.vote.content', function ($q) {
                    $q->where('is_deleted', false);
                })
                ->orWhereHas('badgeNotification');
            })
            ->with([
                'answerNotification.answer.content.author',
                'answerNotification.answer.question.content',
                'voteNotification.vote.voter',
                'voteNotification.vote.content.question',
                'voteNotification.vote.content.answer',
                'badgeNotification' 
            ])
            ->orderBy('date', 'desc')
            ->get();
        
        $validNotifications = $allNotifications
            ->map(function ($notification) {
                $notification->type = $notification->getType();
                $notification->data = $this->notificationRepository->getNotificationDisplayData($notification);
                return $notification->data ? $notification : null;
            })
            ->filter()
            ->values();
        
        $total = $validNotifications->count();
        $items = $validNotifications->slice(($currentPage - 1) * $perPage, $perPage)->values();
        
        $notifications = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );
        
        $unreadCount = $this->notificationRepository->getUnreadCount($user);
        
        if ($request->wantsJson()) {
            return $this->sendResponse($notifications, 'Notifications retrieved successfully.');
        }
        
        return view('pages.notifications', compact('notifications', 'unreadCount'));
    }

    public function markAsRead(Request $request, Notification $notification)
    {
        $this->authorize('update', $notification);
        $this->notificationRepository->update($notification, ['is_read' => true]);
        if ($request->wantsJson()) {
            return $this->sendResponse($notification, 'Notification marked as read.');
        }
        return back();
    }

    public function markAllAsRead(Request $request)
    {
        $this->notificationRepository->markAllAsRead(Auth::user());
        if ($request->wantsJson()) {
            return $this->sendResponse(null, 'All notifications marked as read.');
        }
        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroy(Request $request, Notification $notification)
    {
        $this->authorize('delete', $notification); 
        $this->notificationRepository->delete($notification);
        if ($request->wantsJson()) {
            return $this->sendResponse(null, 'Notification deleted successfully.');
        }        
        return back()->with('success', 'Notification deleted.');
    }

    public function unreadCount(Request $request)
    {
        $count = $this->notificationRepository->getUnreadCount(Auth::user());
        return $this->sendResponse(['count' => $count], 'Unread count retrieved.');
    }
}