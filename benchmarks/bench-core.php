<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

use Fallahalireza\Jalali\JalaliDate;
use Fallahalireza\Jalali\MonthOverflow;

const N = 100_000;

$gregorian = [];
$jalali = [];
$gregorianStrings = [];
for ($i = 0; $i < N; $i++) {
    $gy = 1900 + (($i * 37) % 201);
    $gm = 1 + (($i * 7) % 12);
    $gd = 1 + (($i * 13) % 28);
    $gregorian[] = [$gy, $gm, $gd];
    $date = JalaliDate::fromGregorian($gy, $gm, $gd);
    $jalali[] = [$date->year, $date->month, $date->day];
    $gregorianStrings[] = sprintf('%04d-%02d-%02d 12:00:00', $gy, $gm, $gd);
}
$jalaliStrings = array_map(static fn (array $t): string => sprintf('%04d/%02d/%02d', $t[0], $t[1], $t[2]), $jalali);

$ops = [
    'gregorian_to_jalali' => static function () use ($gregorian, &$sink): void {
        foreach ($gregorian as [$y, $m, $d]) {
            $sink += JalaliDate::fromGregorian($y, $m, $d)->day;
        }
    },
    'jalali_to_gregorian' => static function () use ($jalali, &$sink): void {
        foreach ($jalali as [$y, $m, $d]) {
            $sink += JalaliDate::of($y, $m, $d)->toGregorian()->day;
        }
    },
    'format' => static function () use ($jalali, &$sink): void {
        foreach ($jalali as [$y, $m, $d]) {
            $sink += strlen(JalaliDate::of($y, $m, $d)->format('yyyy/MM/dd', 'fa-IR', 'latin'));
        }
    },
    'parse' => static function () use ($jalaliStrings, &$sink): void {
        foreach ($jalaliStrings as $s) {
            $sink += JalaliDate::parse($s)->day;
        }
    },
    'add_months' => static function () use ($jalali, &$sink): void {
        foreach ($jalali as [$y, $m, $d]) {
            $sink += JalaliDate::of($y, $m, $d)->addMonths(5, MonthOverflow::Clamp)->day;
        }
    },
    'add_days' => static function () use ($jalali, &$sink): void {
        foreach ($jalali as [$y, $m, $d]) {
            $sink += JalaliDate::of($y, $m, $d)->addDays(100)->day;
        }
    },
];

$sink = 0;
$results = [];
foreach ($ops as $name => $fn) {
    $fn(); // warm-up
    $times = [];
    for ($r = 0; $r < 5; $r++) {
        $t = hrtime(true);
        $fn();
        $times[] = (hrtime(true) - $t) / 1e6;
    }
    sort($times);
    $results[$name] = $times[2];
}
echo 'PHP '.PHP_VERSION.' N='.N." checksum=$sink\n";
foreach ($results as $name => $ms) {
    printf("%-22s %8.2f ms  %7.1f ns/op\n", $name, $ms, ($ms * 1e6) / N);
}
