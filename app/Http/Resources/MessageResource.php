<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $is_owner = $request->user()->id === $this->user_id;

        return [
            'id' => $this->id,
            'chat_id' => $this->chat_id,
//            'is_owner' => $is_owner,
            'user' => new UserResource($this->user),
            'content' => $this->content,
            'read_status' => $this->read_status,
            'is_read' => $this->is_read ? true : false,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
