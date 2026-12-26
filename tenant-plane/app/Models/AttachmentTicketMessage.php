<?php

namespace App\Models;

use Database\Factories\AttachmentTicketMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Links an {@see Attachment} to a {@see TicketMessage}; composite primary key, no timestamps.
 */
#[WithoutTimestamps]
#[Fillable(['attachment_id', 'ticket_message_id'])]
class AttachmentTicketMessage extends Pivot
{
    /** @use HasFactory<AttachmentTicketMessageFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Attachment, $this>
     */
    public function attachment(): BelongsTo
    {
        return $this->belongsTo(Attachment::class);
    }

    /**
     * @return BelongsTo<TicketMessage, $this>
     */
    public function ticketMessage(): BelongsTo
    {
        return $this->belongsTo(TicketMessage::class);
    }
}
