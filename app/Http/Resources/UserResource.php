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
        $friendStatus = Friends::query()
            ->where(function ($query) {
                $query->where('sender_id', $this->resource->id)
                    ->orWhere('receiver_id', $this->resource->id);
            })
            ->where(function ($query) use ($request) {
                $query->where('sender_id', $request->user()->id)
                    ->orWhere('receiver_id', $request->user()->id);
            })
            ->first();

        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'image' => $this->image,
            'friend_status' => FriendStatusResource::make($friendStatus),
        ];
    }
}
