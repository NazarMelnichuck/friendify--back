<?php

namespace App\Events;

use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserOnlineEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Створення нового екземпляру події.
     */
    public function __construct()
    {
    }

    /**
     * Отримання каналів для трансляції.
     */
    public function broadcastOn(): PresenceChannel
    {
        return new PresenceChannel('online');
    }
}
