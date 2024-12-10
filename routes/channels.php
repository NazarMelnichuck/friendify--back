<?php

use App\Broadcasting\OnlineChannel;
use Illuminate\Support\Facades\Broadcast;
use App\Broadcasting\ChatChannel;

Broadcast::channel('chat.{chatId}', ChatChannel::class);
Broadcast::channel('online', OnlineChannel::class);
