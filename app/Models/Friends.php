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

}
