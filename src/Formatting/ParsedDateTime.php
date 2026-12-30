<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali\Formatting;

use DateTimeZone;

/**
 * Low-level parse result shared by the date and datetime value objects.
 */
final readonly class ParsedDateTime
{
    public function __construct(
        public int $year,
        public int $month,
        public int $day,
        public int $hour = 0,
        public int $minute = 0,
        public int $second = 0,
        public int $microsecond = 0,
        public ?DateTimeZone $timezone = null,
        public bool $hasTime = false,
    ) {}
}
