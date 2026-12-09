<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Casts a PostgreSQL `varchar[]` column to a PHP list of strings.
 *
 * @implements CastsAttributes<list<string>|null, array<int, string>|null>
 */
class StringArray implements CastsAttributes
{
    /**
     * Parse a one-dimensional array literal, e.g. `{admin,"support agent"}`.
     *
     * @param  array<string, mixed>  $attributes
     * @return list<string>|null
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null) {
            return null;
        }

        if ($value === '{}') {
            return [];
        }

        return array_map('stripslashes', str_getcsv(substr($value, 1, -1), ',', '"', '\\'));
    }

    /**
     * Build an array literal with every element quoted and escaped.
     *
     * @param  array<int, string>|null  $value
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        $elements = array_map(
            fn (string $element): string => '"'.addcslashes($element, '"\\').'"',
            $value,
        );

        return '{'.implode(',', $elements).'}';
    }
}
