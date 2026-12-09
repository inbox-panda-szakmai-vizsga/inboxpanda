<?php

namespace App\Models;

use Database\Factories\AttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['storage_type', 'uploader_id', 'uploader_type', 'original_name', 'mimetype', 'size', 'path'])]
class Attachment extends Model
{
    /** @use HasFactory<AttachmentFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * The uploading {@see User} or {@see Customer}, resolved through the morph map.
     *
     * @return MorphTo<Model, $this>
     */
    public function uploader(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsToMany<ChatMessage, $this, AttachmentChatMessage>
     */
    public function chatMessages(): BelongsToMany
    {
        return $this->belongsToMany(ChatMessage::class)
            ->using(AttachmentChatMessage::class);
    }

    /**
     * @return BelongsToMany<TicketMessage, $this, AttachmentTicketMessage>
     */
    public function ticketMessages(): BelongsToMany
    {
        return $this->belongsToMany(TicketMessage::class)
            ->using(AttachmentTicketMessage::class);
    }
}
