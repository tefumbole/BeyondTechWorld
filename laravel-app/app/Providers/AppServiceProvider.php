<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;
use DB;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(
            \App\Contracts\WhatsApp\WhatsAppProviderInterface::class,
            \App\Services\WhatsApp\Providers\WaSenderProvider::class
        );
        $this->app->bind(
            \App\Contracts\Calendar\CalendarProviderInterface::class,
            \App\Services\Calendar\GoogleCalendarProvider::class
        );
        $this->app->bind(\App\Contracts\Ai\AiProviderInterface::class, function () {
            if (! \App\Services\Assistant\AssistantAiConfig::shouldUseOpenAi()) {
                return new \App\Services\Assistant\Providers\NullAiProvider();
            }

            return new \App\Services\Assistant\Providers\OpenAiProvider();
        });
        // Empty until a later phase selects a company. Existing ERP requests do not read this.
        $this->app->singleton(\App\Services\Cloud\CloudTenantContext::class);
        $this->app->singleton(\App\Services\Voice\StubVoiceProvider::class);
        $this->app->bind(\App\Contracts\Voice\VoiceProvider::class, function ($app) {
            return $app->make(\App\Services\Voice\StubVoiceProvider::class);
        });
        $this->app->singleton(\App\Security\SecurityAlertDispatcher::class, function ($app) {
            $config = $app['config']->get('security_alerts', []);
            if (! is_array($config)) {
                $config = [];
            }
            $dir = storage_path('app/security-alerts');

            return new \App\Security\SecurityAlertDispatcher(
                new \App\Security\SecurityAlertStore($dir),
                [new \App\Security\WasenderAlertTransport($config), 'send'],
                [new \App\Security\FileAlertFallback($dir.'/fallback.log', $config), 'send'],
                $config
            );
        });
    }

    public function boot()
    {
        \App\Support\BlockedParty::register();
        if (\App\Support\MaiDatabase::cron() && \App\Support\MaiDatabase::separated()) {
            \App\Support\MaiDatabase::useMai();
        }
        View::composer('nbc.*', function ($view) {
            $id = session('nbc_member_id');
            $member = null;
            if ($id && \Illuminate\Support\Facades\Schema::connection('nbc')->hasTable('nbc_members')) {
                $member = \App\Nbc\NbcMember::where('id', $id)->where('status', 'active')->first();
            }
            $view->with('nbcMember', $member);
        });
        /*if( (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443) {
            URL::forceScheme('https');
        }*/
        //setting language
        if(isset($_COOKIE['language'])) {
            \App::setLocale($_COOKIE['language']);
        } else {
            \App::setLocale('en');
        }
        Schema::defaultStringLength(191);

        // Guard against boot before the database is installed/migrated (fresh install, CLI, migrations).
        if (! $this->settingsAvailable()) {
            View::share('general_setting', null);
            View::share('currency', '');
            View::share('alert_product', 0);
            return;
        }

        //get general setting value
        $general_setting = Cache::remember('general_setting_latest', 60, function () {
            return DB::table('general_settings')->latest()->first();
        });
        // Live version from laravel-app/VERSION (updated on each commit/push)
        if ($general_setting) {
            $general_setting->app_version = \App\Support\AppVersion::erp();
        }
        $currency = $general_setting ? (\App\Currency::find($general_setting->currency) ?? '') : '';
        View::share('general_setting', $general_setting);
        View::share('currency', $currency);
        if ($general_setting) {
            config([
                'staff_access' => $general_setting->staff_access,
                'date_format' => $general_setting->date_format,
                'currency' => $currency ? $currency->code : null,
                'currency_position' => $general_setting->currency_position,
            ]);
        }

        $alert_product = Cache::remember('alert_product_count', 60, function () {
            return DB::table('products')->where('is_active', true)->whereColumn('alert_quantity', '>', 'qty')->count();
        });
        View::share('alert_product', $alert_product);

        View::composer('frontend.layout.main', function ($view) {
            $categories = Cache::remember('frontend_nav_categories', 3600, function () {
                return \App\Category::where('is_active', true)->orderBy('name')->get(['id', 'name']);
            });
            $view->with('categories', $categories);
        });
    }

    /**
     * Whether the core settings table exists and can be queried.
     * Prevents boot-time crashes on a fresh (unmigrated) database.
     */
    private function settingsAvailable()
    {
        try {
            return Schema::hasTable('general_settings');
        } catch (\Throwable $e) {
            return false;
        }
    }
}
