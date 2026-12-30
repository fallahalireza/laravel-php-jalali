<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali\Laravel\Blade;

use Fallahalireza\Jalali\JalaliDateTime;
use Fallahalireza\Jalali\Laravel\JalaliManager;
use Illuminate\View\Component;

/**
 * Renders a Jalali-formatted <time> element with a machine-readable Gregorian datetime attribute.
 */
final class JalaliDateComponent extends Component
{
    public function __construct(
        public mixed $value = null,
        public ?string $format = null,
        public ?string $locale = null,
        public ?string $digits = null,
    ) {}

    public function render(): string
    {
        return <<<'BLADE'
@if ($value !== null && $value !== '')
<time {{ $attributes->merge(['datetime' => $datetime()]) }}>{{ $formatted() }}</time>
@endif
BLADE;
    }

    public function formatted(): string
    {
        if ($this->value === null || $this->value === '') {
            return '';
        }

        $manager = $this->manager();
        $resolved = $manager->toJalali($this->value);
        $format = $this->format ?? ($resolved instanceof JalaliDateTime ? 'yyyy/MM/dd HH:mm' : 'yyyy/MM/dd');

        return $resolved->format(
            $format,
            $this->locale ?? $manager->locale(),
            $this->digits ?? $manager->digits(),
        );
    }

    public function datetime(): string
    {
        if ($this->value === null || $this->value === '') {
            return '';
        }

        $resolved = $this->manager()->toJalali($this->value);

        return $resolved instanceof JalaliDateTime
            ? $resolved->toGregorianIso8601()
            : $resolved->toGregorian()->toDateString();
    }

    private function manager(): JalaliManager
    {
        $manager = app(JalaliManager::class);

        return $manager instanceof JalaliManager ? $manager : new JalaliManager;
    }
}
