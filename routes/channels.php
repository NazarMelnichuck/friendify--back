<?php

use App\Broadcasting\OnlineChannel;
use Illuminate\Support\Facades\Broadcast;
use App\Broadcasting\ChatChannel;

Broadcast::routes(['middleware' => ['web']]);
Broadcast::channel('online', OnlineChannel::class);

// Chat
Broadcast::channel('chat.{chatId}', ChatChannel::class);

// Notification channels
Broadcast::channel('users.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

