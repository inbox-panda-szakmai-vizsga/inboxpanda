<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * An end customer of a workspace, authenticated through the `customer` session
 * guard after OTP verification. Customers have no password.
 */
#[Fillable(['email', 'is_active'])]
class Customer extends Authenticatable
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * The customers table has no remember token column.
     */
    public function getRememberTokenName(): string
    {
        return '';
    }

    public static function getByEmail(string $email, int $workspace_id, bool $enforceActive = true): ?Customer
    {
        $stmt = Customer::where([
            'email' => $email,
            'workspace_id' => $workspace_id,
        ]);
        if ($enforceActive) {
            $stmt->where('is_active', true);
        }

        return $stmt->first();
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => mb_strtolower($value),
            get: fn (string $value): string => mb_strtolower($value)
        );
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return HasMany<CustomerOtp, $this>
     */
    public function otps(): HasMany
    {
        return $this->hasMany(CustomerOtp::class);
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * @return HasMany<Chat, $this>
     */
    public function chat(): HasMany
    {
        return $this->hasMany(Chat::class);
    }
}
