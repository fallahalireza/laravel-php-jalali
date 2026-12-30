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
 * Compares equivalent core operations with morilog/jalali 3.5 and hekmatinasser/verta 9.3
 * on the same 10,000 pseudo-random dates. Run with: composer bench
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
    private array $jalaliSlashStrings = [];

    /** @var list<string> */
    private array $gregorianStrings = [];

    private int $sink = 0;

    public function setUp(): void
    {
        mt_srand(1234);

        for ($i = 0; $i < 10_000; $i++) {
            $gy = mt_rand(1900, 2100);
            $gm = mt_rand(1, 12);
            $gd = mt_rand(1, 28);

            $this->gregorian[] = [$gy, $gm, $gd];
            $this->gregorianStrings[] = sprintf('%04d-%02d-%02d 12:00:00', $gy, $gm, $gd);

            $date = JalaliDate::fromGregorian($gy, $gm, $gd);
            $this->jalali[] = [$date->year, $date->month, $date->day];
            $this->jalaliSlashStrings[] = sprintf('%04d/%02d/%02d', $date->year, $date->month, $date->day);
        }
    }

    // --- Gregorian -> Jalali -------------------------------------------------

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
        foreach ($this->gregorianStrings as $value) {
            $date = new Verta($value);
            $this->sink += (int) $date->format('j');
        }
    }

    // --- Jalali -> Gregorian -------------------------------------------------

    public function benchOursJalaliToGregorian(): void
    {
        foreach ($this->jalali as [$y, $m, $d]) {
            $this->sink += JalaliDate::of($y, $m, $d)->toGregorian()->day;
        }
    }

    public function benchMorilogJalaliToGregorian(): void
    {
        foreach ($this->jalali as [$y, $m, $d]) {
            $this->sink += (new Jalalian($y, $m, $d))->toCarbon()->day;
        }
    }

    public function benchVertaJalaliToGregorian(): void
    {
        foreach ($this->jalali as [$y, $m, $d]) {
            $this->sink += Verta::createJalaliDate($y, $m, $d)->toCarbon()->day;
        }
    }

    // --- Format --------------------------------------------------------------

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
        foreach ($this->jalali as [$y, $m, $d]) {
            $this->sink += strlen(Verta::createJalaliDate($y, $m, $d)->format('Y/m/d'));
        }
    }

    // --- Parse ---------------------------------------------------------------

    public function benchOursParse(): void
    {
        foreach ($this->jalaliSlashStrings as $value) {
            $this->sink += JalaliDate::parse($value)->day;
        }
    }

    public function benchMorilogParse(): void
    {
        foreach ($this->jalaliSlashStrings as $value) {
            $this->sink += Jalalian::fromFormat('Y/m/d', $value)->getDay();
        }
    }

    public function benchVertaParse(): void
    {
        foreach ($this->jalaliSlashStrings as $value) {
            $this->sink += (int) Verta::parse($value)->format('j');
        }
    }

    // --- Month arithmetic ----------------------------------------------------

    public function benchOursAddMonths(): void
    {
        foreach ($this->jalali as [$y, $m, $d]) {
            $this->sink += JalaliDate::of($y, $m, $d)->addMonths(5)->day;
        }
    }

    public function benchMorilogAddMonths(): void
    {
        foreach ($this->jalali as [$y, $m, $d]) {
            $this->sink += (new Jalalian($y, $m, $d))->addMonths(5)->getDay();
        }
    }

    public function benchVertaAddMonths(): void
    {
        foreach ($this->jalali as [$y, $m, $d]) {
            $this->sink += (int) Verta::createJalaliDate($y, $m, $d)->addMonths(5)->format('j');
        }
    }

    // --- Day arithmetic ------------------------------------------------------

    public function benchOursAddDays(): void
    {
        foreach ($this->jalali as [$y, $m, $d]) {
            $this->sink += JalaliDate::of($y, $m, $d)->addDays(100)->day;
        }
    }

    public function benchMorilogAddDays(): void
    {
        foreach ($this->jalali as [$y, $m, $d]) {
            $this->sink += (new Jalalian($y, $m, $d))->addDays(100)->getDay();
        }
    }

    public function benchVertaAddDays(): void
    {
        foreach ($this->jalali as [$y, $m, $d]) {
            $this->sink += (int) Verta::createJalaliDate($y, $m, $d)->addDays(100)->format('j');
        }
    }
}
