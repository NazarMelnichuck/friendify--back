<?php

namespace App\Http\Resources;

use App\Models\Chat\Chat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $sender = $request->user();

        $friend = $sender->id === $this->user1->id ? $this->user2 : $this->user1;

        $unread_messages = $this->getUnreadMessagesIds()->count();

        return [
            'id' => $this->id,
            'friend' => new UserResource($friend),
            'last_message' => new MessageResource($this->lastMessage),
            'unread_messages_count' => $unread_messages,
        ];
    }
}
