<?php

namespace App\Enums;

/**
 * Lifecycle state of a support ticket.
 */
enum TicketStatus: string
{
    case Open = 'open';
    case Answered = 'answered';
    case CustomerReply = 'customer-reply';
    case InProgress = 'progress';
    case OnHold = 'on-hold';
    case Closed = 'closed';

}
