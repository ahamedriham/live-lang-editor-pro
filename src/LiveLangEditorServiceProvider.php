
<?php

namespace YourVendor\LangEditor;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use YourVendor\LangEditor\Repositories\FileLangRepository;
use YourVendor\LangEditor\Services\Exporter;

class LiveLangEditorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/lang-editor.php', 'lang-editor');

        $this->app->bind(Contracts\LangRepository::class, function ($app) {
            return new FileLangRepository(config('lang-editor'));
        });

        $this->app->singleton(Exporter::class, fn() =>
            new Exporter(config('lang-editor'))
        );
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/lang-editor.php' => config_path('lang-editor.php'),
        ], 'lang-editor-config');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/lang-editor'),
        ], 'lang-editor-views');

        $this->publishes([
            __DIR__.'/../database/migrations/create_translation_audit_table.php' => database_path('migrations/'.date('Y_m_d_His').'_create_translation_audit_table.php'),
        ], 'lang-editor-migrations');

        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'lang-editor');

        Gate::define('manage-translations', function ($user) {
            return method_exists($user, 'hasRole') ? $user->hasRole('admin') : true;
        });
    }
}
