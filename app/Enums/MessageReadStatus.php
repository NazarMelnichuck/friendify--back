<?php

namespace App\Enums;

enum MessageReadStatus: string
{
    case READ = 'read';
    case UNREAD = 'unread';
}
