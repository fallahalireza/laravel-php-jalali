<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali;

use InvalidArgumentException;

enum MonthOverflow: string
{
    /** Clamp the day to the last day of the target month. */
    case Clamp = 'clamp';

    /** Let excess days roll over into the following month. */
    case Overflow = 'overflow';

    public static function resolve(self|string $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        return match (strtolower(trim($value))) {
            'clamp', 'no-overflow', 'no_overflow' => self::Clamp,
            'overflow' => self::Overflow,
            default => throw new InvalidArgumentException(sprintf('Unknown month overflow mode "%s".', $value)),
        };
    }
}
