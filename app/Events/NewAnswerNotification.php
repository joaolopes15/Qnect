<?php

namespace App\Events;

use App\Models\Notification;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewAnswerNotification implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $notification;
    public $data;

    public function __construct(Notification $notification, array $data)
    {
        $this->notification = $notification;
        $this->data = $data;

        \Log::info('🚀 Broadcasting Answer Notification', [
            'channel' => 'user.' . $notification->id_reader,
            'reader_id' => $notification->id_reader,
            'message' => $data['message'] ?? 'no message'
        ]);
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('user.' . $this->notification->id_reader)
        ];
    }

    public function broadcastAs(): string
    {
        return 'notification.new';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->notification->id,
            'type' => 'answer',
            'message' => $this->data['message'],
            'data' => $this->data,
            'date' => $this->notification->date->toISOString(),
            'is_read' => false,
        ];
    }
}