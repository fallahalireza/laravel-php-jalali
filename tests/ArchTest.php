<?php

declare(strict_types=1);

arch('core stays framework agnostic')
    ->expect(['Fallahalireza\\Jalali\\Formatting', 'Fallahalireza\\Jalali\\Calendar', 'Fallahalireza\\Jalali\\Exceptions', 'Fallahalireza\\Jalali\\Support'])
    ->not->toUse('Illuminate');

arch('laravel layer uses illuminate')
    ->expect('Fallahalireza\\Jalali\\Laravel')
    ->toUse('Illuminate');

arch('no debugging calls')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();
