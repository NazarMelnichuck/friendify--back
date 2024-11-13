<?php

use Illuminate\Support\Facades\Broadcast;
use App\Broadcasting\ChatChannel;

Broadcast::channel('chat.{chatId}', ChatChannel::class);
