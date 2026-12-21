<?php

namespace Tests;

use HirdeshVashishtha\WebhookShield\WebhookShieldServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [WebhookShieldServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('webhook-shield.key_prefix', 'test-' . bin2hex(random_bytes(12)));
        $app['config']->set('webhook-shield.cache_store', 'redis');
        $app['config']->set('webhook-shield.secrets', [
            'razorpay' => 'test-secret',
            'cashfree' => 'test-secret',
            'stripe' => 'test-secret',
            'custom' => 'test-secret',
        ]);
        $app['config']->set('cache.stores.redis.connection', 'default');
        $app['config']->set('cache.stores.redis.lock_connection', 'default');
        $app['config']->set('database.redis.client', 'phpredis');
        $app['config']->set('database.redis.default', [
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'port' => (int) env('REDIS_PORT', 6379),
            'database' => 0,
        ]);
    }

    protected function defineRoutes($router): void
    {
        foreach (['razorpay', 'cashfree', 'stripe', 'custom'] as $gateway) {
            $router->post('/hooks/' . $gateway, function () {
                app()->instance('handled', app('handled') + 1);

                return response()->json(['ok' => true], (int) config('test.handler_status', 200));
            })->middleware('webhook.shield:' . $gateway);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        app()->instance('handled', 0);
    }
}
