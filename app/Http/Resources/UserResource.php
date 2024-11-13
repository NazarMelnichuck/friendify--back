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

        $images = [
            "https://fastly.picsum.photos/id/432/400/400.jpg?hmac=nbyzKTGmSU4Cuim-e9DZcxsEQv55m2Iv8q2DHrgm4dA",
            "https://fastly.picsum.photos/id/492/400/400.jpg?hmac=nqy-UdUDdfPkRTkIaZO1bdnUw5KWfssQ3vQK9s_6laI",
            "https://fastly.picsum.photos/id/919/400/400.jpg?hmac=8UQaE09Pc2kUp1vGLvW5ANjEE7-kqDeDl9x5ARm-eOw"
        ];

        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'image' => $images[array_rand($images)],
            'friend_status' => $friendStatus,
        ];
    }
}
