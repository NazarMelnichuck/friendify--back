<?php

namespace App\Broadcasting;

use App\Models\Chat\Chat;
use App\Models\User;
use Laravel\Reverb\Loggers\Log;

class ChatChannel
{
    /**
     * Create a new channel instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Authenticate the user's access to the channel.
     */
    public function join(User $user, int $chatId): bool
    {

        if (!auth()->check()) {
            return false;
        }

        $chat = Chat::query()->find($chatId);

        if (!$chat) {
            return false;
        }

        return $user->id === $chat->user_1_id || $user->id === $chat->user_2_id;
    }
}
