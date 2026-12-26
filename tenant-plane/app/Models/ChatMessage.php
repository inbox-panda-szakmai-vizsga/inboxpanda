<?php

namespace App\Models;

use App\Enums\SenderType;
use Database\Factories\ChatMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * `sender_id` points to a {@see User} or a {@see Customer} depending on
 * `sender_type`; system messages have no sender.
 */
#[Fillable(['sender_id', 'sender_type', 'content', 'reply_to'])]
class ChatMessage extends Model
{
    /** @use HasFactory<ChatMessageFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sender_type' => SenderType::class,
        ];
    }

    /**
     * @return BelongsTo<Chat, $this>
     */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(Chat::class);
    }

    /**
     * The staff sender; only meaningful when `sender_type` maps to {@see User}.
     *
     * @return BelongsTo<User, $this>
     */
    public function senderUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * The customer sender; only meaningful when `sender_type` maps to {@see Customer}.
     *
     * @return BelongsTo<Customer, $this>
     */
    public function senderCustomer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'sender_id');
    }

    /**
     * The sender matching `sender_type`; eager load `senderUser` and
     * `senderCustomer` when resolving it for many messages.
     */
    public function sender(): User|Customer|null
    {
        return match ($this->sender_type->model()) {
            User::class => $this->senderUser,
            Customer::class => $this->senderCustomer,
            default => null,
        };
    }

    /**
     * @return BelongsTo<ChatMessage, $this>
     */
    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'reply_to');
    }

    /**
     * @return HasMany<ChatMessage, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'reply_to');
    }

    /**
     * @return BelongsToMany<Attachment, $this, AttachmentChatMessage>
     */
    public function attachments(): BelongsToMany
    {
        return $this->belongsToMany(Attachment::class)
            ->using(AttachmentChatMessage::class);
    }
}
