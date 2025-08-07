<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;

class UserToken extends Model
{
    use HasApiTokens;

    protected $fillable = [
        'user_provider_id',
        'access_token',
        'refresh_token',
        'expires_at',
    ];
}
