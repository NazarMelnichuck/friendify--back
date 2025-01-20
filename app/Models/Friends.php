<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\HasApiTokens;

class Friends extends Model
{
    use HasApiTokens;

    protected $fillable = [
        'user_id',
        'friend_id',
    ];

    public function getFriendByUserId($userId)
    {
        return self::query()
            ->where('user_id', $userId)
            ->orWhere('friend_id', $userId)
            ->first();
    }
}
