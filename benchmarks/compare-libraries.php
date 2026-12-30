<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

use Carbon\Carbon;
use Fallahalireza\Jalali\JalaliDate;
use Fallahalireza\Jalali\MonthOverflow;
use Hekmatinasser\Verta\Verta;
use Morilog\Jalali\Jalalian;

const N = 20000;

$gregorian = [];
$gregorianStrings = [];
$jalali = [];
$jalaliSlash = [];
for ($i = 0; $i < N; $i++) {
    $jy = 1200 + (($i * 37) % 330);
    $jm = 1 + (($i * 7) % 12);
    $jd = 1 + (($i * 13) % 28);
    $j = JalaliDate::of($jy, $jm, $jd);
    $g = $j->toGregorian();
    $gregorian[] = [$g->year, $g->month, $g->day];
    $gregorianStrings[] = sprintf('%04d-%02d-%02d 12:00:00', $g->year, $g->month, $g->day);
    $jalali[] = [$jy, $jm, $jd];
    $jalaliSlash[] = sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
}

$libs = [];

$libs['fallahalireza'] = [
    'g2j' => static function () use ($gregorian): array {
        $out = [];
        foreach ($gregorian as [$y, $m, $d]) {
            $out[] = JalaliDate::fromGregorian($y, $m, $d)->toJalaliString();
        }

        return $out;
    },
    'j2g' => static function () use ($jalali): array {
        $out = [];
        foreach ($jalali as [$y, $m, $d]) {
            $out[] = JalaliDate::of($y, $m, $d)->toGregorian()->toDateString();
        }

        return $out;
    },
    'format' => static function () use ($jalali): array {
        $out = [];
        foreach ($jalali as [$y, $m, $d]) {
            $out[] = JalaliDate::of($y, $m, $d)->format('yyyy/MM/dd');
        }

        return $out;
    },
    'parse' => static function () use ($jalaliSlash): array {
        $out = [];
        foreach ($jalaliSlash as $s) {
            $out[] = JalaliDate::parse($s)->toJalaliString();
        }

        return $out;
    },
    'addMonths' => static function () use ($jalali): array {
        $out = [];
        foreach ($jalali as [$y, $m, $d]) {
            $out[] = JalaliDate::of($y, $m, $d)->addMonths(5, MonthOverflow::Clamp)->toJalaliString();
        }

        return $out;
    },
    'addDays' => static function () use ($jalali): array {
        $out = [];
        foreach ($jalali as [$y, $m, $d]) {
            $out[] = JalaliDate::of($y, $m, $d)->addDays(100)->toJalaliString();
        }

        return $out;
    },
];

$libs['morilog'] = [
    'g2j' => static function () use ($gregorian): array {
        $out = [];
        foreach ($gregorian as [$y, $m, $d]) {
            $j = Jalalian::fromCarbon(Carbon::create($y, $m, $d, 12, 0, 0, 'UTC'));
            $out[] = sprintf('%04d-%02d-%02d', $j->getYear(), $j->getMonth(), $j->getDay());
        }

        return $out;
    },
    'j2g' => static function () use ($jalali): array {
        $out = [];
        foreach ($jalali as [$y, $m, $d]) {
            $out[] = (new Jalalian($y, $m, $d))->toCarbon()->format('Y-m-d');
        }

        return $out;
    },
    'format' => static function () use ($jalali): array {
        $out = [];
        foreach ($jalali as [$y, $m, $d]) {
            $out[] = (new Jalalian($y, $m, $d))->format('%Y/%m/%d');
        }

        return $out;
    },
    'parse' => static function () use ($jalaliSlash): array {
        $out = [];
        foreach ($jalaliSlash as $s) {
            $out[] = Jalalian::fromFormat('Y/m/d', $s)->format('%Y-%m-%d');
        }

        return $out;
    },
    'addMonths' => static function () use ($jalali): array {
        $out = [];
        foreach ($jalali as [$y, $m, $d]) {
            $out[] = (new Jalalian($y, $m, $d))->addMonths(5)->format('%Y-%m-%d');
        }

        return $out;
    },
    'addDays' => static function () use ($jalali): array {
        $out = [];
        foreach ($jalali as [$y, $m, $d]) {
            $out[] = (new Jalalian($y, $m, $d))->addDays(100)->format('%Y-%m-%d');
        }

        return $out;
    },
];

$libs['verta'] = [
    'g2j' => static function () use ($gregorianStrings): array {
        $out = [];
        foreach ($gregorianStrings as $s) {
            $out[] = (new Verta($s))->format('Y-m-d');
        }

        return $out;
    },
    'j2g' => static function () use ($jalali): array {
        $out = [];
        foreach ($jalali as [$y, $m, $d]) {
            $out[] = Verta::createJalaliDate($y, $m, $d)->toCarbon()->format('Y-m-d');
        }

        return $out;
    },
    'format' => static function () use ($jalali): array {
        $out = [];
        foreach ($jalali as [$y, $m, $d]) {
            $out[] = Verta::createJalaliDate($y, $m, $d)->format('Y/m/d');
        }

        return $out;
    },
    'parse' => static function () use ($jalaliSlash): array {
        $out = [];
        foreach ($jalaliSlash as $s) {
            $out[] = Verta::parse($s)->format('Y-m-d');
        }

        return $out;
    },
    'addMonths' => static function () use ($jalali): array {
        $out = [];
        foreach ($jalali as [$y, $m, $d]) {
            $out[] = Verta::createJalaliDate($y, $m, $d)->addMonths(5)->format('Y-m-d');
        }

        return $out;
    },
    'addDays' => static function () use ($jalali): array {
        $out = [];
        foreach ($jalali as [$y, $m, $d]) {
            $out[] = Verta::createJalaliDate($y, $m, $d)->addDays(100)->format('Y-m-d');
        }

        return $out;
    },
];

$ops = ['g2j', 'j2g', 'format', 'parse', 'addMonths', 'addDays'];
$results = [];
$hashes = [];
foreach ($ops as $op) {
    foreach ($libs as $lib => $fns) {
        $fn = $fns[$op];
        $out = $fn(); // warm-up
        $hashes[$op][$lib] = hash('xxh64', implode("\n", $out));
        $times = [];
        for ($r = 0; $r < 5; $r++) {
            $t = hrtime(true);
            $fn();
            $times[] = (hrtime(true) - $t) / 1e6;
        }
        sort($times);
        $results[$op][$lib] = $times[2];
    }
}

echo 'PHP '.PHP_VERSION.' N='.N.' dates='.count($gregorian)."\n";
echo "Correctness (xxh64 of all outputs must match across libraries):\n";
foreach ($ops as $op) {
    $h = $hashes[$op];
    $ok = count(array_unique($h)) === 1 ? 'MATCH' : 'MISMATCH';
    echo sprintf("  %-10s %s  ours=%s\n", $op, $ok, $h['fallahalireza']);
    if ($ok === 'MISMATCH') {
        foreach ($h as $lib => $hash) {
            echo "    $lib: $hash\n";
        }
    }
}
echo "\nMedian time per 20,000 operations (ms) and ns/op:\n";
echo sprintf("%-10s %14s %14s %14s   %s\n", 'operation', 'fallahalireza', 'morilog', 'verta', 'speedup vs morilog/verta');
foreach ($ops as $op) {
    $o = $results[$op]['fallahalireza'];
    $m = $results[$op]['morilog'];
    $v = $results[$op]['verta'];
    echo sprintf(
        "%-10s %7.2fms/%5.0fns %7.2fms/%5.0fns %7.2fms/%5.0fns   %.1fx / %.1fx\n",
        $op,
        $o, $o * 1e6 / N,
        $m, $m * 1e6 / N,
        $v, $v * 1e6 / N,
        $m / $o,
        $v / $o
    );
}
