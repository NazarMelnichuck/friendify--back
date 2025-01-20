<?php

namespace App\Http\Resources;

use App\Models\FriendRequests;
use App\Models\Friends;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;


class FriendStatusResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed> | null
     */
    public function toArray(Request $request): ?array
    {
        if ($request->user()->id === $this->id) {
            return null;
        }

        // Перевіряємо, чи є користувачі друзями
        $friend = Friends::query()->where(function ($query) use ($request) {
            $query->where('user_id', $this->id)
                ->where('friend_id', $request->user()->id);
        })
            ->orWhere(function ($query) use ($request) {
                $query->where('user_id', $request->user()->id)
                    ->where('friend_id', $this->id);
            })
            ->first();

        // Визначаємо статус дружби
        if ($friend) {
            return [
                'id' => $friend->id,
                'status' => 'accepted',
                'is_sender' => null,
            ];
        }

        // Якщо немає дружби, перевіряємо наявність дружнього запиту
        $friendRequest = FriendRequests::query()
            ->where(function ($query) {
                $query->where('sender_id', $this->id)
                    ->orWhere('receiver_id', $this->id);
            })
            ->where(function ($query) use ($request) {
                $query->where('sender_id', $request->user()->id)
                    ->orWhere('receiver_id', $request->user()->id);
            })
            ->first();

        // Якщо дружній запит існує
        if ($friendRequest) {
            return [
                'id' => $friendRequest->id,
                'status' => 'pending',
                'is_sender' => $friendRequest->sender_id === $request->user()->id,
            ];
        }

        return [
            'id' => null,
            'status' => 'not_friend',
            'is_sender' => null,
        ];
    }

    public function resolve($request = null)
    {
        $data = $this->toArray($request);
        return $data ?: null;
    }
}
