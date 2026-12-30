<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali\Benchmarks;

use Alirezafallah\Jalali\JalaliDate;
use Carbon\Carbon;
use Hekmatinasser\Verta\Verta;
use Morilog\Jalali\Jalalian;
use PhpBench\Attributes\BeforeMethods;
use PhpBench\Attributes\Iterations;
use PhpBench\Attributes\Revs;

/**
 * Compares core operations with morilog/jalali and hekmatinasser/verta on the same
 * 10,000 pseudo-random dates. Run with: composer bench
 */
#[BeforeMethods('setUp')]
#[Revs(5)]
#[Iterations(3)]
final class ConversionBench
{
    /** @var list<array{int, int, int}> */
    private array $gregorian = [];

    /** @var list<array{int, int, int}> */
    private array $jalali = [];

    /** @var list<string> */
    private array $jalaliStrings = [];

    private int $sink = 0;

    public function setUp(): void
    {
        mt_srand(1234);

        for ($i = 0; $i < 10_000; $i++) {
            $gy = mt_rand(1900, 2100);
            $gm = mt_rand(1, 12);
            $gd = mt_rand(1, 28);

            $this->gregorian[] = [$gy, $gm, $gd];

            $date = JalaliDate::fromGregorian($gy, $gm, $gd);
            $this->jalali[] = [$date->year, $date->month, $date->day];
            $this->jalaliStrings[] = $date->format('yyyy/MM/dd');
        }
    }

    public function benchOursGregorianToJalali(): void
    {
        foreach ($this->gregorian as [$y, $m, $d]) {
            $this->sink += JalaliDate::fromGregorian($y, $m, $d)->day;
        }
    }

    public function benchMorilogGregorianToJalali(): void
    {
        foreach ($this->gregorian as [$y, $m, $d]) {
            $date = Jalalian::fromCarbon(Carbon::create($y, $m, $d, 12, 0, 0, 'Asia/Tehran'));
            $this->sink += $date->getDay();
        }
    }

    public function benchVertaGregorianToJalali(): void
    {
        foreach ($this->gregorian as [$y, $m, $d]) {
            $date = new Verta(sprintf('%04d-%02d-%02d 12:00:00', $y, $m, $d));
            $this->sink += (int) $date->format('j');
        }
    }

    public function benchOursJalaliToGregorian(): void
    {
        foreach ($this->jalali as [$y, $m, $d]) {
            $this->sink += JalaliDate::of($y, $m, $d)->toGregorian()->day;
        }
    }

    public function benchOursFormat(): void
    {
        foreach ($this->jalali as [$y, $m, $d]) {
            $this->sink += strlen(JalaliDate::of($y, $m, $d)->format('yyyy/MM/dd'));
        }
    }

    public function benchMorilogFormat(): void
    {
        foreach ($this->jalali as [$y, $m, $d]) {
            $this->sink += strlen((new Jalalian($y, $m, $d))->format('%Y/%m/%d'));
        }
    }

    public function benchVertaFormat(): void
    {
        foreach ($this->gregorian as [$y, $m, $d]) {
            $this->sink += strlen((new Verta(sprintf('%04d-%02d-%02d 12:00:00', $y, $m, $d)))->format('Y/m/d'));
        }
    }

    public function benchOursParse(): void
    {
        foreach ($this->jalaliStrings as $value) {
            $this->sink += JalaliDate::parse($value)->day;
        }
    }

    public function benchOursAddMonths(): void
    {
        foreach ($this->jalali as [$y, $m, $d]) {
            $this->sink += JalaliDate::of($y, $m, $d)->addMonths(5)->day;
        }
    }

    public function benchOursAddDays(): void
    {
        foreach ($this->jalali as [$y, $m, $d]) {
            $this->sink += JalaliDate::of($y, $m, $d)->addDays(100)->day;
        }
    }

    public function benchOursWeekday(): void
    {
        foreach ($this->jalali as [$y, $m, $d]) {
            $this->sink += JalaliDate::of($y, $m, $d)->weekday()->value;
        }
    }
}
