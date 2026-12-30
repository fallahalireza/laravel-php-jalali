<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali\Exceptions;

use OutOfRangeException;

final class UnsupportedYearException extends OutOfRangeException implements JalaliException
{
    public static function forYear(int $year, int $min, int $max): self
    {
        return new self(sprintf(
            'Jalali year %d is outside the supported range (%d to %d).',
            $year,
            $min,
            $max,
        ));
    }
}
