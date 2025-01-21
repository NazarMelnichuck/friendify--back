<?php

namespace App\Notifications;

use App\Enums\FriendNotificationType;
use App\Http\Resources\FriendStatusResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FriendNotification extends Notification
{
    use Queueable;

    public FriendNotificationType $type;
    public User $me;
    public User $friend;

    /**
     * Create a new notification instance.
     */
    public function __construct(User $me, User $friend, FriendNotificationType $type)
    {
        $this->type = $type;
        $this->me = $me;
        $this->friend = $friend;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['broadcast', 'database'];
    }

    // Send notification data to the database
    public function toDatabase($notifiable)
    {
        $userStatus = (new FriendStatusResource($this->friend))->toArray(request());

        return new BroadcastMessage([
            'notification_type' => $this->type->value,
            'user' => (new UserResource($this->friend))->overrideFriendStatus($userStatus),
        ]);
    }

    /**
     * Get the broadcastable representation of the notification.
     */
    public function toBroadcast($notifiable)
    {
        $userStatus = (new FriendStatusResource($this->friend))->toArray(request());

        return new BroadcastMessage([
            'notification_type' => $this->type->value,
            'user' => (new UserResource($this->friend))->overrideFriendStatus($userStatus),
        ]);
    }
}
