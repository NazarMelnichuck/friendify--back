<?php

namespace App\Enums;

enum FriendNotificationType: string
{
    case NEW_REQUEST = 'new_request';
    case FRIEND_REQUEST_ACCEPTED = 'friend_request_accepted';
    case SENDER_CANCEL_REQUEST = 'sender_cancel_request';
}
