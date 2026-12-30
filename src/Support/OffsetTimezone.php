<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali\Support;

use DateTimeZone;

final class OffsetTimezone
{
    /**
     * Parse "Z", "+03:30" or "+0330" into a fixed-offset DateTimeZone.
     */
    public static function parse(string $value): ?DateTimeZone
    {
        if ($value === 'Z') {
            return new DateTimeZone('UTC');
        }

        if (preg_match('/^([+-])(\d{2}):?(\d{2})$/', $value, $matches) !== 1) {
            return null;
        }

        $hours = (int) $matches[2];
        $minutes = (int) $matches[3];

        if ($hours > 23 || $minutes > 59) {
            return null;
        }

        return new DateTimeZone(sprintf('%s%02d:%02d', $matches[1], $hours, $minutes));
    }
}
