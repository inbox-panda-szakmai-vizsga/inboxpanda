<?php

namespace App\Enums;

use App\Models\Customer;
use App\Models\User;

/**
 * Who wrote a ticket or chat message: the system, a staff member (Operator) or the end customer (User).
 * Non-system values double as the morph map aliases, see {@see morphMap()}.
 */
enum SenderType: string
{
    case System = 'system';
    case Operator = 'operator';
    case User = 'customer';

    /**
     * The model a sender of this type is stored as; system messages have none.
     *
     * @return class-string<User|Customer>|null
     */
    public function model(): ?string
    {
        return match ($this) {
            self::System => null,
            self::Operator => User::class,
            self::User => Customer::class,
        };
    }

    /**
     * Morph map aliases for every type that has a model, e.g. for
     * `Relation::enforceMorphMap()`.
     *
     * @return array<string, class-string<User|Customer>>
     */
    public static function morphMap(): array
    {
        $morphMap = [];

        foreach (self::cases() as $senderType) {
            if ($senderType->model() !== null) {
                $morphMap[$senderType->value] = $senderType->model();
            }
        }

        return $morphMap;
    }
}
