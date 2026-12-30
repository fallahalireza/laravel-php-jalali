<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali\Exceptions;

use InvalidArgumentException;

final class InvalidDateException extends InvalidArgumentException implements JalaliException
{
    public static function forJalaliDate(int $year, int $month, int $day): self
    {
        return new self(sprintf('Invalid Jalali date: %d-%02d-%02d.', $year, $month, $day));
    }

    public static function forGregorianDate(int $year, int $month, int $day): self
    {
        return new self(sprintf('Invalid Gregorian date: %d-%02d-%02d.', $year, $month, $day));
    }

    public static function forMonth(int $month): self
    {
        return new self(sprintf('Month must be between 1 and 12, got %d.', $month));
    }

    public static function forTime(int $hour, int $minute, int $second, int $microsecond = 0): self
    {
        return new self(sprintf(
            'Invalid time: %02d:%02d:%02d.%06d.',
            $hour,
            $minute,
            $second,
            $microsecond,
        ));
    }
}
