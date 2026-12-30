<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali\Laravel;

use Fallahalireza\Jalali\Laravel\Blade\JalaliDateComponent;
use Fallahalireza\Jalali\Laravel\Query\QueryMacros;
use Fallahalireza\Jalali\Laravel\Validation\JalaliDateRule;
use Fallahalireza\Jalali\Laravel\Validation\JalaliDateTimeRule;
use Fallahalireza\Jalali\Laravel\Validation\JalaliFormatRule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rule;
use Psr\Clock\ClockInterface;

final class JalaliServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom($this->packagePath('config/jalali.php'), 'jalali');

        $this->app->singleton(JalaliManager::class, function (Application $app): JalaliManager {
            $config = $app->make('config');
            $values = is_object($config) && method_exists($config, 'get') ? $config->get('jalali', []) : [];
            $settings = [];

            if (is_array($values)) {
                foreach ($values as $key => $value) {
                    if (is_string($key)) {
                        $settings[$key] = $value;
                    }
                }
            }

            $clock = $app->bound(ClockInterface::class) ? $app->make(ClockInterface::class) : null;

            return new JalaliManager(
                $settings,
                $clock instanceof ClockInterface ? $clock : null,
            );
        });

        $this->app->alias(JalaliManager::class, 'jalali');
    }

    public function boot(): void
    {
        $root = $this->packagePath();

        $this->publishes([$root.'/config/jalali.php' => $this->app->configPath('jalali.php')], 'jalali-config');
        $this->publishes([$root.'/resources/lang' => $this->app->langPath('vendor/jalali')], 'jalali-lang');

        $this->loadTranslationsFrom($root.'/resources/lang', 'jalali');

        Blade::component('jalali-date', JalaliDateComponent::class);

        $this->registerValidationMacros();
        $this->registerQueryMacros();
    }

    private function registerValidationMacros(): void
    {
        Rule::macro('jalaliDate', fn (): JalaliDateRule => new JalaliDateRule);
        Rule::macro('jalaliDateTime', fn (): JalaliDateTimeRule => new JalaliDateTimeRule);
        Rule::macro('jalaliFormat', fn (string $pattern, ?string $locale = null): JalaliFormatRule => new JalaliFormatRule($pattern, $locale));
    }

    private function registerQueryMacros(): void
    {
        foreach ((new QueryMacros)->definitions() as $name => $macro) {
            EloquentBuilder::macro($name, $macro);
            QueryBuilder::macro($name, $macro);
        }
    }

    private function packagePath(string $path = ''): string
    {
        $root = dirname(__DIR__, 2);

        return $path === '' ? $root : $root.'/'.ltrim($path, '/');
    }
}
