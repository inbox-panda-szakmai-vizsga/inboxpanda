<?php

namespace App\Enums;

use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;

/**
 * Status values accepted by ticket listing filters: every stored
 * {@see TicketStatus} plus derived groups that are never stored.
 */
enum TicketStatusFilter: string
{
    case Open = 'open';
    case Answered = 'answered';
    case CustomerReply = 'customer-reply';
    case InProgress = 'progress';
    case OnHold = 'on-hold';
    case Closed = 'closed';

    /**
     * Ticket waiting for a staff reply.
     */
    case WaitingForReply = 'waiting-for-reply';

    /**
     * The stored statuses this filter value matches.
     *
     * @return list<TicketStatus>
     */
    public function statuses(): array
    {
        return match ($this) {
            self::WaitingForReply => [TicketStatus::Open, TicketStatus::CustomerReply],
            default => [TicketStatus::from($this->value)],
        };
    }

    /**
     * Constrain a ticket query to this filter value.
     *
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function apply(Builder $query): Builder
    {
        return $query->whereIn('status', $this->statuses());
    }
}
