<?php

namespace App\Http\Resources;

use App\Models\Friends;
use App\Models\User;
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
        $friendStatus = (new FriendStatusResource($this))->resolve($request);

        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'image' => $this->image ? asset('storage/' . $this->image) : null,
            'friend_status' => $friendStatus,
        ];
    }
}
