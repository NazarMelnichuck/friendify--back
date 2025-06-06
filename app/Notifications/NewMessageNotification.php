<?php

namespace App\Notifications;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;
use Laravel\Reverb\Loggers\Log;

class NewMessageNotification extends Notification
{
//    use Queueable;

    public $message;

    /**
     * Create a new notification instance.
     */
    public function __construct($message)
    {
        $this->message = $message;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via($notifiable)
    {
        return ['broadcast'];
    }

     /**
     * Get the broadcastable representation of the notification.
     */
    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'data' => [
                'friend' => new UserResource(User::query()->find($this->message->user_id)),
                'content' => $this->message->content,
                'chat_id' => (int) $this->message->chat_id,
                'message_id' => (int) $this->message->id,
            ]
        ]);
    }
}
