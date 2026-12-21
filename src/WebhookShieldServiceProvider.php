<?php

namespace HirdeshVashishtha\WebhookShield;

use HirdeshVashishtha\WebhookShield\Http\Middleware\WebhookShield;
use Illuminate\Support\ServiceProvider;

class WebhookShieldServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/webhook-shield.php', 'webhook-shield');
    }

    public function boot(): void
    {
        $this->app['router']->aliasMiddleware('webhook.shield', WebhookShield::class);

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/webhook-shield.php' => config_path('webhook-shield.php'),
            ], 'webhook-shield-config');
        }
    }
}
