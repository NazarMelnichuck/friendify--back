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
    public User $current_user;
    public User $friend;

    /**
     * Create a new notification instance.
     */
    public function __construct(User $current_user, User $friend, FriendNotificationType $type)
    {
        $this->type = $type;
        $this->current_user = $current_user;
        $this->friend = $friend;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['broadcast'];
    }

    // Send notification data to the database
//    public function toDatabase($notifiable)
//    {
//        $friendStatus = (new FriendStatusResource($this->user_for_friend_status))->toArray(request());
//
//        return new BroadcastMessage([
//            'notification_type' => $this->type->value,
//            'user' => (new UserResource($this->user))->overrideFriendStatus($friendStatus),
//        ]);
//    }

    /**
     * Get the broadcastable representation of the notification.
     */
    public function toBroadcast($notifiable)
    {;
        $friendStatus = (new FriendStatusResource($this->friend))->toArray(request());

        return new BroadcastMessage([
            'notification_type' => $this->type->value,
            'user' => (new UserResource($this->current_user))->overrideFriendStatus($friendStatus),
        ]);
    }
}
