<?php

namespace App\Http\Resources;

use App\Models\Friends;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $this->whenLoaded('sender', $this->sender, $this->resource);

        // Отримуємо статус запиту на дружбу для поточного користувача
        $friendStatus = $request->user()->friendRequestStatus($user->id)->status ?? "not_friend";

        return [
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'image' => $user->image,
            'friend_status' => $friendStatus,
        ];
    }
}
