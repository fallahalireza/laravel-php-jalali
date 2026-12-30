<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali\Formatting;

use Alirezafallah\Jalali\JalaliDate;
use Alirezafallah\Jalali\JalaliDateTime;
use Alirezafallah\Jalali\Locale;

/**
 * Locale-aware relative time phrases for Jalali dates and datetimes.
 */
final class RelativeTime
{
    public static function forDate(
        JalaliDate $subject,
        JalaliDate $reference,
        Locale $locale,
        bool $absolute = false,
    ): string {
        $signedDays = $subject->diffInDays($reference);

        if ($signedDays === 0) {
            return $locale->relativeWord('same_day');
        }

        $past = $signedDays > 0;
        $abs = abs($signedDays);

        if (! $absolute) {
            if ($past && $abs === 1) {
                return $locale->relativeWord('yesterday');
            }

            if (! $past && $abs === 1) {
                return $locale->relativeWord('tomorrow');
            }
        }

        $period = $past ? $subject->diff($reference) : $reference->diff($subject);

        if ($period->years > 0) {
            $unit = 'year';
            $count = $period->years;
        } elseif ($period->months > 0) {
            $unit = 'month';
            $count = $period->months;
        } elseif ($abs >= 7) {
            $unit = 'week';
            $count = intdiv($abs, 7);
        } else {
            $unit = 'day';
            $count = $abs;
        }

        $direction = $absolute ? 'absolute' : ($past ? 'past' : 'future');

        return $locale->relativePhrase($direction, $unit, $count);
    }

    public static function forDateTime(
        JalaliDateTime $subject,
        JalaliDateTime $reference,
        Locale $locale,
        bool $absolute = false,
    ): string {
        $seconds = $reference->timestamp() - $subject->timestamp();
        $abs = abs($seconds);

        if ($abs < 60) {
            if ($seconds === 0) {
                return $locale->relativeWord('same_moment');
            }

            if ($absolute) {
                return $locale->relativePhrase('moment_absolute', '', $abs);
            }

            return $locale->relativePhrase($seconds > 0 ? 'moment_past' : 'moment_future', '', $abs);
        }

        if ($abs < 3600) {
            $unit = 'minute';
            $count = intdiv($abs, 60);
        } elseif ($abs < 86400) {
            $unit = 'hour';
            $count = intdiv($abs, 3600);
        } else {
            return self::forDate($subject->date, $reference->date, $locale, $absolute);
        }

        $direction = $absolute ? 'absolute' : ($seconds > 0 ? 'past' : 'future');

        return $locale->relativePhrase($direction, $unit, $count);
    }
}
