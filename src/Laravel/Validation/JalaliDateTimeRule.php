<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali\Laravel\Validation;

use Closure;
use Fallahalireza\Jalali\Exceptions\JalaliException;
use Fallahalireza\Jalali\JalaliDateTime;
use Fallahalireza\Jalali\Laravel\JalaliManager;
use Illuminate\Contracts\Validation\ValidationRule;

final class JalaliDateTimeRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail(__('jalali::validation.invalid_datetime'));

            return;
        }

        $manager = $this->manager();

        try {
            JalaliDateTime::parse($value, locale: $manager->locale(), timezone: $manager->timezone());
        } catch (JalaliException) {
            $fail(__('jalali::validation.invalid_datetime'));
        }
    }

    private function manager(): JalaliManager
    {
        $manager = app(JalaliManager::class);

        return $manager instanceof JalaliManager ? $manager : new JalaliManager;
    }
}
