<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileUserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $convertedBirthday = \Carbon\Carbon::parse($this->birthday)->toIso8601String();

        return [
            'id' => $this->id,
            'username' => $this->username,
            "first_name" => $this->first_name ?? "",
            "last_name" => $this->last_name ?? "",
            "status" => $this->status ?? "",
            "image" => $this->image ? asset('storage/' . $this->image) : null,
            "info" => [
                "location" => $this->location ?? "",
                "phone" => $this->phone ?? "",
                "email" => $this->email ?? "",
                "work" => $this->work ?? "",
                "birthday" => $convertedBirthday ?? "",
            ],
            "friend_status" => (new FriendStatusResource($this->resource))->resolve($request),
        ];
    }
}
