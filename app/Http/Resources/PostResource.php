<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $images = is_string($this->images) ? json_decode($this->images) : $this->images;

        return [
            'id' => $this->id,
            'user' => new UserResource($this->user),
            'images' => $images
                ? (is_array($images)
                    ? array_map(function($image) {
                        return asset('storage/' . $image);
                    }, $images)
                    : [asset('storage/' . $images)])
                : null,
            'content' => $this->content,
            'likes' => $this->likes->count(),
            'liked' => $this->likes->contains('user_id', $request->user()->id),
            'created_at' => $this->created_at,
        ];
    }
}
