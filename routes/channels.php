<?php

use App\Broadcasting\OnlineChannel;
use Illuminate\Support\Facades\Broadcast;
use App\Broadcasting\ChatChannel;

Broadcast::routes(['middleware' => ['web']]);

Broadcast::channel('chat.{chatId}', ChatChannel::class);
Broadcast::channel('chat.{userId}', ChatChannel::class);
Broadcast::channel('online', OnlineChannel::class);

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
