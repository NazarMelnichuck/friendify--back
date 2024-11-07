<?php

namespace App\Http\Resources;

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

        return [
            'id' => $this->id,
            'friend' => new UserResource($friend),
            'last_message' => new MessageResource($this->lastMessage),
        ];
    }
}
