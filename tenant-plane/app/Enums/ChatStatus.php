<?php

namespace App\Enums;

/**
 * Lifecycle state of a live chat session.
 */
enum ChatStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Closed = 'closed';
}
