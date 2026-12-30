<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali\Support;

use DateTimeZone;

final class Timezone
{
    public static function resolve(DateTimeZone|string|null $timezone, string $default = 'Asia/Tehran'): DateTimeZone
    {
        if ($timezone instanceof DateTimeZone) {
            return $timezone;
        }

        return new DateTimeZone($timezone ?? $default);
    }
}
