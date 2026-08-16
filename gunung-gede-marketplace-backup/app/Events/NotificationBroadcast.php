<?php

namespace App\Events;

use App\Domain\Notification\Models\Notification;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

class NotificationBroadcast implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets;

    public string $title;
    public string $message;
    public string $type;
    public int $unreadCount;
    protected int $userId;

    public function __construct(Notification $notification, int $unreadCount)
    {
        $this->userId = $notification->user_id;
        $this->title = $notification->title;
        $this->message = $notification->message;
        $this->type = $notification->type;
        $this->unreadCount = $unreadCount;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('user.' . $this->userId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'notification.received';
    }
}
