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
    public User $friend;
    public bool $shouldShowToast;

    /**
     * Create a new notification instance.
     */
    public function __construct(User $friend, FriendNotificationType $type, bool $shouldShowToast = true)
    {
        $this->type = $type;
        $this->friend = $friend;
        $this->shouldShowToast = $shouldShowToast;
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
        $safe_user = $notifiable->id === $this->friend->id ? $this->friend : $notifiable;

        $friend_status = (new FriendStatusResource($safe_user))->toArray(request());

        return new BroadcastMessage([
            'notification_type' => $this->type->value,
            'user' => (new UserResource($this->friend))->overrideFriendStatus($friend_status),
            'should_show_toast' => $this->shouldShowToast,
        ]);
    }
}
