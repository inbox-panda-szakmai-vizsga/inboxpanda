<?php

namespace App\Models;

use Database\Factories\AttachmentChatMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Links an {@see Attachment} to a {@see ChatMessage}; composite primary key, no timestamps.
 */
#[WithoutTimestamps]
#[Fillable(['attachment_id', 'chat_message_id'])]
class AttachmentChatMessage extends Pivot
{
    /** @use HasFactory<AttachmentChatMessageFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Attachment, $this>
     */
    public function attachment(): BelongsTo
    {
        return $this->belongsTo(Attachment::class);
    }

    /**
     * @return BelongsTo<ChatMessage, $this>
     */
    public function chatMessage(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class);
    }
}
