<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The single source of truth for allowed gender values.
 * Validation rules and the seeder both read from here, so they cannot drift.
 */
enum Gender: string
{
    case Male   = 'male';
    case Female = 'female';
    case Other  = 'other';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
