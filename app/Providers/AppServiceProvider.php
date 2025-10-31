<?php

namespace App\Providers;

use App\Services\RedisStateStore;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(RedisStateStore::class, function ($app): RedisStateStore {
            /** @var CacheFactory $cacheFactory */
            $cacheFactory = $app->make(CacheFactory::class);

            return new RedisStateStore(
                $cacheFactory->store(config('broker.state_cache_store', 'redis')),
                (int) config('broker.state_ttl_seconds', 600),
                (int) config('broker.nonce_ttl_seconds', 600)
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
