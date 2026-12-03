<?php

namespace Prognostic\LaravelDeepLink\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase as Orchestra;
use Prognostic\LaravelDeepLink\DeepLinkServiceProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [
            DeepLinkServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);

        $app['config']->set('deeplink.app_name', 'Demo App');
        $app['config']->set('deeplink.scheme', 'demoapp');
        $app['config']->set('deeplink.route_prefix', 'l');
        $app['config']->set('deeplink.android_package', 'com.example.demo');
        $app['config']->set('deeplink.android_sha256', 'AA:BB:CC');
        $app['config']->set('deeplink.ios_team_id', 'TEAM123');
        $app['config']->set('deeplink.ios_bundle_id', 'com.example.demo');
    }
}
