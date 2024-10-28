<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'username',
        'email',
        'password',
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
        // Отримуємо друзів, де користувач є відправником
        $sentFriends = $this->belongsToMany(User::class, 'friends', 'sender_id', 'receiver_id')
            ->wherePivot('status', 'accepted')
            ->select('users.*', 'friends.sender_id as pivot_sender_id', 'friends.receiver_id as pivot_receiver_id', 'friends.status as pivot_status');

        // Отримуємо друзів, де користувач є отримувачем
        $receivedFriends = $this->belongsToMany(User::class, 'friends', 'receiver_id', 'sender_id')
            ->wherePivot('status', 'accepted')
            ->select('users.*', 'friends.sender_id as pivot_sender_id', 'friends.receiver_id as pivot_receiver_id', 'friends.status as pivot_status');

        return $sentFriends->unionAll($receivedFriends);
    }

    public function receiver()
    {
        return $this->belongsToMany(User::class, 'friends', 'receiver_id', 'sender_id');
    }

    public function senders()
    {
        return $this->belongsToMany(User::class, 'friends', 'sender_id', 'receiver_id');
    }
}
