<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Providers;

use Illuminate\Support\ServiceProvider;

final class YandexMapsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/moonshine_yandex_maps.php',
            'moonshine_yandex_maps'
        );
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'moonshine-yandex-maps');

        $this->publishes([
            __DIR__ . '/../../config/moonshine_yandex_maps.php' => config_path('moonshine_yandex_maps.php'),
        ], 'moonshine-yandex-maps-config');
    }
}
