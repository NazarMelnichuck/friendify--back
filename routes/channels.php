<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::private('chat.{chatId}', function ($user, $chatId) {
    return $user->id === $chatId;
});
