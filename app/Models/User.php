<?php

namespace App\Models;

use App\Models\Chat\Chat;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens, CanResetPassword;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'username',
        'email',
        'password',
        'image',
        'first_name',
        'last_name',
        'status',
        'location',
        'phone',
        'work',
        'birthday',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function friends()
    {
        // Отримуємо друзів, де користувач є ініціатором дружби (відправник запиту)
        $initiatedFriendships = $this->belongsToMany(User::class, 'friends', 'user_id', 'friend_id')
            ->select('users.*', 'friends.created_at as friend_created_at', 'friends.user_id as pivot_user_id', 'friends.friend_id as pivot_friend_id');

        // Отримуємо друзів, де користувач є одержувачем дружби (отримувач запиту)
        $receivedFriendships = $this->belongsToMany(User::class, 'friends', 'friend_id', 'user_id')
            ->select('users.*', 'friends.created_at as friend_created_at', 'friends.friend_id as pivot_friend_id', 'friends.user_id as pivot_user_id');

        // Об'єднуємо обидва запити для отримання всіх дружніх зв'язків користувача
        return $initiatedFriendships->union($receivedFriendships);
    }

    public function receiver()
    {
        return $this->belongsToMany(User::class, 'friend_requests', 'receiver_id', 'sender_id')
            ->withPivot('created_at')
            ->withTimestamps();
    }

    public function senders()
    {
        return $this->belongsToMany(User::class, 'friend_requests', 'sender_id', 'receiver_id')
            ->withPivot('created_at')
            ->withTimestamps();
    }
    public function receivesBroadcastNotificationsOn(): string
    {
        return 'users.'.$this->id;
    }

    public function getUnreadChats(): \Illuminate\Database\Eloquent\Collection
    {
        $user = auth()->user();

        return Chat::query()->whereHas('messages', function ($query) use ($user) {
            $query
                ->where('user_id', '!=', $user->id)
                ->where('is_read', false);
        })->get();
    }

    public function getChatId(User $friend)
    {
        $user = auth()->user();

        return Chat::query()
            ->where(function ($query) use ($friend, $user) {
                $query->where('user_1_id', $user->id)
                    ->where('user_2_id', $friend->id);
            })
            ->orWhere(function ($query) use ($friend, $user) {
                $query->where('user_1_id', $friend->id)
                    ->where('user_2_id', $user->id);
            })
            ->value('id');
    }
}
