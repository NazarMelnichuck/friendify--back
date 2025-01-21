<?php

namespace App\Http\Resources;

use App\Models\Friends;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Custom friend status data.
     */
    protected ?array $customFriendStatus = null;

    /**
     * Set custom friend status data for the resource.
     */
    public function overrideFriendStatus(array $status): self
    {
        $this->customFriendStatus = $status;
        return $this;
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Get friend status
        $friendStatus = (new FriendStatusResource($this))->resolve($request);

        // Add custom friend status data if custom status is set
        if ($this->customFriendStatus) {
            $friendStatus = array_merge($friendStatus ?? [], $this->customFriendStatus);
        }

        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'image' => $this->image ? asset('storage/' . $this->image) : null,
            'friend_status' => $friendStatus,
        ];
    }
}
