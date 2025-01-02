<?php
namespace App\Services;

use App\Models\Chat\Chat;
use App\Models\User;

class ChatService
{
    /**
     * Create chat if not exists
     *
     * @param int $user1
     * @param int $user2
     * @return Chat
     */
    public function createChatIfNotExists(int $user1, int $user2): Chat
    {
        $existingChat = Chat::query()->where(function($query) use ($user1, $user2) {
            $query->where('user_1_id', $user1)
                ->where('user_2_id', $user2);
        })->orWhere(function($query) use ($user1, $user2) {
            $query->where('user_1_id', $user2)
                ->where('user_2_id', $user1);
        })->first();

        if (!$existingChat) {
            $chat = Chat::query()->create([
                'user_1_id' => $user1,
                'user_2_id' => $user2,
            ]);
        }

        return $existingChat ?? $chat;
    }
}
