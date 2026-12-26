<?php

namespace App\Models;

use Database\Factories\CustomerOtpFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\RateLimiter;

#[Table('customer_otps')]
#[Fillable(['code_hash', 'expires_at'])]
#[Hidden(['code_hash'])]
class CustomerOtp extends Model
{
    /** @use HasFactory<CustomerOtpFactory> */
    use HasFactory;

    public const int EXPIRES_IN_MINUTES = 10;

    public const int MAX_ATTEMPTS = 5;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Generate a random six-digit code.
     */
    public static function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Hash a code for storage. Keyed with the application key, because a plain
     * hash of six digits could be reversed by trying every code.
     */
    public static function hashCode(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }

    /**
     * Check a submitted code. Every call counts as an attempt, and the code
     * stops working after {@see MAX_ATTEMPTS}.
     */
    public function verify(string $code): bool
    {
        $attempts = RateLimiter::hit("customer-otp:{$this->id}", self::EXPIRES_IN_MINUTES * 60);

        return $attempts <= self::MAX_ATTEMPTS
            && ! $this->isExpired()
            && hash_equals($this->code_hash, self::hashCode($code));
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
