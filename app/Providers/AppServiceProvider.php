<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Localization\Contracts\MachineTranslator;
use App\Services\Localization\DeepLTranslator;
use App\Services\Localization\FakeMachineTranslator;
use App\Services\Localization\LocaleContext;
use App\Services\Localization\NameOrder;
use App\Services\Localization\TranslationOverrides;
use App\Services\Localization\Translator;
use App\Services\Pdf\BrowsershotPdfRenderer;
use App\Services\Pdf\Contracts\PdfRenderer;
use App\Services\Pdf\FakePdfRenderer;
use App\Services\Rbac\PermissionResolver;
use App\Services\Settings\SettingsService;
use App\Services\Tenancy\CurrentSchool;
use App\Services\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Translation\Translator as BaseTranslator;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CurrentSchool::class);
        $this->app->scoped(Tenancy::class);
        $this->app->scoped(PermissionResolver::class);
        $this->app->scoped(LocaleContext::class);
        $this->app->scoped(NameOrder::class);
        $this->app->scoped(TranslationOverrides::class);
        $this->app->bind(MachineTranslator::class, fn (): MachineTranslator => match (config('services.translation.driver')) {
            'fake' => new FakeMachineTranslator,
            default => new DeepLTranslator,
        });

        $this->app->singleton(PdfRenderer::class, fn (): PdfRenderer => match (config('services.pdf.driver')) {
            'fake' => new FakePdfRenderer,
            default => new BrowsershotPdfRenderer,
        });

        $this->app->extend('translator', function (BaseTranslator $translator, Application $app): Translator {
            $extended = new Translator($app->make('translation.loader'), $translator->getLocale());
            $extended->setFallback($translator->getFallback());

            return $extended;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureApiRateLimiting();
    }

    /**
     * API requests are limited per token owner; token sign-in per email and address.
     */
    protected function configureApiRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('api-token', fn (Request $request): Limit => Limit::perMinute(5)->by(
            Str::transliterate(Str::lower((string) $request->input('email'))).'|'.$request->ip(),
        ));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(function (): Password {
            $settings = app(SettingsService::class);
            $minimum = (int) $settings->get('security.password_min_length');

            if (app()->isProduction()) {
                return Password::min(max(12, $minimum))
                    ->mixedCase()
                    ->letters()
                    ->numbers()
                    ->symbols()
                    ->uncompromised();
            }

            $rule = Password::min(max(8, $minimum));

            if ($settings->get('security.password_require_mixed_case')) {
                $rule->mixedCase();
            }

            if ($settings->get('security.password_require_numbers')) {
                $rule->numbers();
            }

            if ($settings->get('security.password_require_symbols')) {
                $rule->symbols();
            }

            return $rule;
        });
    }

    /**
     * Resolve "module.action" abilities against the user's RBAC permissions, so
     * `can:users.view` middleware, `@can` and `Gate::allows()` all work. Model
     * abilities (update, delete...) fall through to their policies.
     */
    protected function configureAuthorization(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            if (! str_contains($ability, '.')) {
                return null;
            }

            return $user->hasPermission($ability) ? true : null;
        });
    }
}
