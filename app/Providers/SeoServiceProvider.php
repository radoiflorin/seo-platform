<?php

namespace App\Providers;

use App\Seo\Contracts\SeoDataProvider;
use App\Seo\Providers\DataForSeoProvider;
use App\Seo\Providers\FakeSeoDataProvider;
use App\Seo\SeoGateway;
use App\Seo\UsageMeter;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class SeoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SeoDataProvider::class, function () {
            return match (config('seo.provider')) {
                'dataforseo' => new DataForSeoProvider(
                    login: (string) config('seo.dataforseo.login'),
                    password: (string) config('seo.dataforseo.password'),
                    baseUrl: config('seo.dataforseo.base_url'),
                    timeout: config('seo.dataforseo.timeout'),
                ),
                'fake' => new FakeSeoDataProvider,
                default => throw new InvalidArgumentException('SEO_PROVIDER necunoscut: '.config('seo.provider')),
            };
        });

        $this->app->singleton(SeoGateway::class, fn ($app) => new SeoGateway(
            $app->make(SeoDataProvider::class),
            $app->make(UsageMeter::class),
            $app->make('cache.store'),
        ));
    }
}
