<?php

namespace App\Models\Chat;

use App\Http\Resources\MessageResource;
use App\Models\Friends;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Chat extends Model
{
    use HasFactory;

    protected $fillable = ['user_1_id', 'user_2_id', 'last_message_id'];

    public function user1()
    {
        return $this->belongsTo(User::class, 'user_1_id');
    }

    public function user2()
    {
        return $this->belongsTo(User::class, 'user_2_id');
    }

    public function lastMessage()
    {
        return $this->belongsTo(Message::class, 'last_message_id');
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function getUnreadMessagesIds()
    {
        return Message::query()
            ->where('user_id', '!=', auth()->id())
            ->where('chat_id', $this->id)
            ->where('read_status', 'unread')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->pluck('id');
    }

    public function getChatPermission()
    {
        $currentUser = auth()->user();

        $otherUserId = $this->user_1_id === $currentUser->id
            ? $this->user_2_id
            : $this->user_1_id;

        return Friends::query()
            ->where(function ($query) use ($currentUser, $otherUserId) {
                $query->where('user_id', $currentUser->id)
                    ->where('friend_id', $otherUserId);
            })
            ->orWhere(function ($query) use ($currentUser, $otherUserId) {
                $query->where('friend_id', $currentUser->id)
                    ->where('user_id', $otherUserId);
            })
            ->exists();
    }
}
