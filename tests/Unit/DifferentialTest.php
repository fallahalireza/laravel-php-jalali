<?php

declare(strict_types=1);

use Alirezafallah\Jalali\GregorianDate;
use Alirezafallah\Jalali\JalaliDate;
use Carbon\Carbon;
use Hekmatinasser\Verta\Verta;
use Morilog\Jalali\Jalalian;

it('matches the ICU Persian calendar for every day between 1300 and 1500', function () {
    if (! extension_loaded('intl')) {
        $this->markTestSkipped('ext-intl is not available.');
    }

    $formatter = new IntlDateFormatter(
        'en_US@calendar=persian',
        IntlDateFormatter::NONE,
        IntlDateFormatter::NONE,
        'UTC',
        IntlDateFormatter::TRADITIONAL,
        'yyyy-MM-dd',
    );

    $utc = new DateTimeZone('UTC');
    $start = JalaliDate::of(1300, 1, 1)->toJdn();
    $end = JalaliDate::of(1500, 12, 29)->toJdn();

    for ($jdn = $start; $jdn <= $end; $jdn++) {
        $gregorian = GregorianDate::fromJdn($jdn);
        $gregorianString = sprintf('%04d-%02d-%02d', $gregorian->year, $gregorian->month, $gregorian->day);

        $icu = $formatter->format(new DateTimeImmutable($gregorianString.' 12:00:00', $utc));
        $ours = JalaliDate::fromJdn($jdn)->toJalaliString();

        if ($icu !== $ours) {
            $this->fail(sprintf('ICU mismatch at %s: ICU=%s, ours=%s', $gregorianString, $icu, $ours));
        }
    }

    expect(true)->toBeTrue();
});

it('agrees with morilog/jalali and hekmatinasser/verta between 1390 and 1450', function () {
    $start = JalaliDate::of(1390, 1, 1)->toJdn();
    $end = JalaliDate::of(1450, 12, 29)->toJdn();

    for ($jdn = $start; $jdn <= $end; $jdn++) {
        $gregorian = GregorianDate::fromJdn($jdn);
        $gregorianString = sprintf('%04d-%02d-%02d', $gregorian->year, $gregorian->month, $gregorian->day);
        $ours = JalaliDate::fromJdn($jdn)->toJalaliString();

        $morilog = Jalalian::fromCarbon(Carbon::create($gregorian->year, $gregorian->month, $gregorian->day, 12, 0, 0, 'Asia/Tehran'));
        $morilogString = sprintf('%04d-%02d-%02d', $morilog->getYear(), $morilog->getMonth(), $morilog->getDay());

        $vertaString = (new Verta($gregorianString.' 12:00:00'))->format('%Y-%m-%d');

        if ($morilogString !== $ours) {
            $this->fail(sprintf('morilog/jalali mismatch at %s: their=%s, ours=%s', $gregorianString, $morilogString, $ours));
        }

        if ($vertaString !== $ours) {
            $this->fail(sprintf('verta mismatch at %s: their=%s, ours=%s', $gregorianString, $vertaString, $ours));
        }
    }

    expect(true)->toBeTrue();
});
