<?php

declare(strict_types=1);

arch('core stays framework agnostic')
    ->expect(['Alirezafallah\\Jalali\\Formatting', 'Alirezafallah\\Jalali\\Calendar', 'Alirezafallah\\Jalali\\Exceptions', 'Alirezafallah\\Jalali\\Support'])
    ->not->toUse('Illuminate');

arch('laravel layer uses illuminate')
    ->expect('Alirezafallah\\Jalali\\Laravel')
    ->toUse('Illuminate');

arch('no debugging calls')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();
