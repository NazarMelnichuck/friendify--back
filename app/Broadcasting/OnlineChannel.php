<?php

namespace App\Broadcasting;

use App\Models\User;

class OnlineChannel
{
    /**
     * Create a new channel instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Authenticate the user's access to the channel.
     */
    public function join(User $user)
    {
        if (auth()->check()) {
            return $user->id;
        } else {
            return false;
        }
    }
}
