<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali\Formatting;

use InvalidArgumentException;

/**
 * Converts non-negative integers into Persian words (cardinal and ordinal).
 */
final class PersianNumberToWords
{
    private const int MAX = 999_999_999_999_999;

    /**
     * @var array<int, string>
     */
    private const array ONES = [
        1 => 'یک',
        2 => 'دو',
        3 => 'سه',
        4 => 'چهار',
        5 => 'پنج',
        6 => 'شش',
        7 => 'هفت',
        8 => 'هشت',
        9 => 'نه',
    ];

    /**
     * @var array<int, string>
     */
    private const array TEENS = [
        10 => 'ده',
        11 => 'یازده',
        12 => 'دوازده',
        13 => 'سیزده',
        14 => 'چهارده',
        15 => 'پانزده',
        16 => 'شانزده',
        17 => 'هفده',
        18 => 'هجده',
        19 => 'نوزده',
    ];

    /**
     * @var array<int, string>
     */
    private const array TENS = [
        20 => 'بیست',
        30 => 'سی',
        40 => 'چهل',
        50 => 'پنجاه',
        60 => 'شصت',
        70 => 'هفتاد',
        80 => 'هشتاد',
        90 => 'نود',
    ];

    /**
     * @var array<int, string>
     */
    private const array HUNDREDS = [
        100 => 'صد',
        200 => 'دویست',
        300 => 'سیصد',
        400 => 'چهارصد',
        500 => 'پانصد',
        600 => 'ششصد',
        700 => 'هفتصد',
        800 => 'هشتصد',
        900 => 'نهصد',
    ];

    /**
     * @var list<string>
     */
    private const array SCALES = ['', 'هزار', 'میلیون', 'میلیارد', 'تریلیون'];

    public static function convert(int $number, bool $ordinal = false): string
    {
        $negative = $number < 0;
        $absolute = $negative ? -$number : $number;

        if ($absolute > self::MAX) {
            throw new InvalidArgumentException('Number is too large to convert to Persian words.');
        }

        $words = self::cardinal($absolute);

        if ($ordinal) {
            $words = self::ordinalize($words);
        }

        return $negative ? 'منفی '.$words : $words;
    }

    private static function cardinal(int $number): string
    {
        if ($number === 0) {
            return 'صفر';
        }

        /** @var list<int> $groups */
        $groups = [];

        while ($number > 0) {
            $groups[] = $number % 1000;
            $number = intdiv($number, 1000);
        }

        /** @var list<string> $parts */
        $parts = [];

        for ($i = count($groups) - 1; $i >= 0; $i--) {
            $group = $groups[$i];

            if ($group === 0) {
                continue;
            }

            $scale = self::SCALES[$i] ?? throw new InvalidArgumentException('Number is too large to convert to Persian words.');

            if ($i === 1 && $group === 1) {
                $parts[] = 'هزار';

                continue;
            }

            $text = self::threeDigits($group);
            $parts[] = $scale === '' ? $text : $text.' '.$scale;
        }

        return implode(' و ', $parts);
    }

    private static function threeDigits(int $number): string
    {
        /** @var list<string> $parts */
        $parts = [];

        $hundreds = intdiv($number, 100);
        $remainder = $number % 100;

        if ($hundreds > 0) {
            $parts[] = self::HUNDREDS[$hundreds * 100];
        }

        if ($remainder > 0) {
            if ($remainder < 10) {
                $parts[] = self::ONES[$remainder];
            } elseif ($remainder < 20) {
                $parts[] = self::TEENS[$remainder];
            } else {
                $tens = intdiv($remainder, 10) * 10;
                $ones = $remainder % 10;
                $parts[] = self::TENS[$tens];

                if ($ones > 0) {
                    $parts[] = self::ONES[$ones];
                }
            }
        }

        return implode(' و ', $parts);
    }

    private static function ordinalize(string $words): string
    {
        $parts = explode(' و ', $words);
        $lastIndex = count($parts) - 1;
        $last = $parts[$lastIndex];

        $parts[$lastIndex] = match ($last) {
            'سه' => 'سوم',
            'سی' => 'سیام',
            default => $last.'م',
        };

        return implode(' و ', $parts);
    }
}
