<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt;

use Elmenofy\HijriEgypt\Rules\HijriDate as HijriDateRule;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Throwable;

class HijriServiceProvider extends ServiceProvider
{
    /**
     * The converter, the holiday calculator, and short container aliases.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/hijri-egypt.php', 'hijri-egypt');

        $this->app->singleton(HijriConverter::class, function ($app): HijriConverter {
            return new HijriConverter((array) $app['config']->get('hijri-egypt', []));
        });

        $this->app->alias(HijriConverter::class, 'hijri-egypt');

        $this->app->singleton(EgyptianHolidays::class, function ($app): EgyptianHolidays {
            return new EgyptianHolidays(
                $app->make(HijriConverter::class),
                (array) $app['config']->get('hijri-egypt', []),
            );
        });

        $this->app->alias(EgyptianHolidays::class, 'hijri-egypt.holidays');
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'hijri-egypt');

        $this->registerBladeDirectives();
        $this->registerValidator();
        $this->registerPublishing();
    }

    /**
     * @hijri($date) and @hijri($date, 'j F Y', 'ar')
     * @hijriHoliday($date) names the holiday on that day, if any
     * @isHoliday($date) ... @endIsHoliday wraps content conditionally
     */
    private function registerBladeDirectives(): void
    {
        Blade::directive('hijri', static function (string $expression): string {
            return "<?php echo e(app(\\Elmenofy\\HijriEgypt\\HijriConverter::class)->format({$expression})); ?>";
        });

        Blade::directive('hijriHoliday', static function (string $expression): string {
            return "<?php echo e(app(\\Elmenofy\\HijriEgypt\\EgyptianHolidays::class)->nameFor({$expression})); ?>";
        });

        Blade::directive('isHoliday', static function (string $expression): string {
            return "<?php if (app(\\Elmenofy\\HijriEgypt\\EgyptianHolidays::class)->isHoliday({$expression})): ?>";
        });

        Blade::directive('endIsHoliday', static function (): string {
            return '<?php endif; ?>';
        });
    }

    /**
     * The string rule "hijri_date", alongside the HijriDate rule object.
     *
     * The message is resolved by a replacer rather than passed to extend(), so
     * it follows the application locale at validation time instead of the
     * locale that happened to be active when the provider booted.
     */
    private function registerValidator(): void
    {
        Validator::extend('hijri_date', static function (string $attribute, mixed $value): bool {
            if (! is_string($value)) {
                return false;
            }

            try {
                HijriDate::parse($value);

                return true;
            } catch (Throwable) {
                return false;
            }
        }, 'The :attribute field must be a valid Hijri date (YYYY-MM-DD).');

        Validator::replacer('hijri_date', static function (string $message): string {
            return trans('hijri-egypt::validation.hijri_date');
        });
    }

    private function registerPublishing(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/hijri-egypt.php' => $this->app->configPath('hijri-egypt.php'),
        ], 'hijri-egypt-config');

        $this->publishes([
            __DIR__.'/../resources/lang' => $this->app->langPath('vendor/hijri-egypt'),
        ], 'hijri-egypt-lang');
    }
}
