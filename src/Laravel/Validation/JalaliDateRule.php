<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali\Laravel\Validation;

use Closure;
use Fallahalireza\Jalali\Exceptions\JalaliException;
use Fallahalireza\Jalali\JalaliDate;
use Fallahalireza\Jalali\Laravel\JalaliManager;
use Illuminate\Contracts\Validation\ValidationRule;

final class JalaliDateRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail(__('jalali::validation.invalid_date'));

            return;
        }

        try {
            JalaliDate::parse($value, locale: $this->manager()->locale());
        } catch (JalaliException) {
            $fail(__('jalali::validation.invalid_date'));
        }
    }

    private function manager(): JalaliManager
    {
        $manager = app(JalaliManager::class);

        return $manager instanceof JalaliManager ? $manager : new JalaliManager;
    }
}
