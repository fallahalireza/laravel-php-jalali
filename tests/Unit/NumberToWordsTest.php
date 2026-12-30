<?php

declare(strict_types=1);

use Alirezafallah\Jalali\Formatting\PersianNumberToWords;

it('converts numbers to Persian words', function (int $number, string $expected) {
    expect(PersianNumberToWords::convert($number))->toBe($expected);
})->with([
    [0, 'صفر'],
    [1, 'یک'],
    [10, 'ده'],
    [11, 'یازده'],
    [19, 'نوزده'],
    [20, 'بیست'],
    [21, 'بیست و یک'],
    [99, 'نود و نه'],
    [100, 'صد'],
    [101, 'صد و یک'],
    [123, 'صد و بیست و سه'],
    [999, 'نهصد و نود و نه'],
    [1000, 'هزار'],
    [1001, 'هزار و یک'],
    [1403, 'هزار و چهارصد و سه'],
    [2024, 'دو هزار و بیست و چهار'],
    [1000000, 'یک میلیون'],
    [1000001, 'یک میلیون و یک'],
    [2500000, 'دو میلیون و پانصد هزار'],
    [1000000000, 'یک میلیارد'],
    [1234567890, 'یک میلیارد و دویست و سی و چهار میلیون و پانصد و شصت و هفت هزار و هشتصد و نود'],
    [-42, 'منفی چهل و دو'],
]);

it('converts numbers to Persian ordinals', function (int $number, string $expected) {
    expect(PersianNumberToWords::convert($number, true))->toBe($expected);
})->with([
    [1, 'یکم'],
    [2, 'دوم'],
    [3, 'سوم'],
    [10, 'دهم'],
    [11, 'یازدهم'],
    [13, 'سیزدهم'],
    [20, 'بیستم'],
    [21, 'بیست و یکم'],
    [30, 'سیام'],
    [31, 'سی و یکم'],
    [100, 'صدم'],
    [103, 'صد و سوم'],
    [1000, 'هزارم'],
    [1403, 'هزار و چهارصد و سوم'],
]);

it('rejects numbers that are too large', function () {
    PersianNumberToWords::convert(1_000_000_000_000_000);
})->throws(InvalidArgumentException::class);
