<?php

namespace App\Notifications;

use App\Enums\FriendNotificationType;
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

    /**
     * Create a new notification instance.
     */
    public function __construct(User $friend, FriendNotificationType $type)
    {
        $this->type = $type;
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
        return [
            'notification_type' => $this->type->value,
            'user' => new UserResource($this->friend),
        ];
    }

    /**
     * Get the broadcastable representation of the notification.
     */
    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'notification_type' => $this->type->value,
            'user' => new UserResource($this->friend),
        ]);
    }
}
