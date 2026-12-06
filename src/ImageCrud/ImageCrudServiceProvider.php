<?php

namespace ImageCrud;

use Illuminate\Support\ServiceProvider;

class ImageCrudServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom($this->resource_path('config/imagecrud.php'), 'imagecrud');
    }

    public function boot(): void
    {
        $this->loadViewsFrom($this->resource_path('views'), 'imagecrud');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                $this->resource_path('config/imagecrud.php') => config_path('imagecrud.php'),
            ], 'imagecrud-config');

            $this->publishes([
                dirname(__DIR__, 2).'/assets/image_crud' => public_path('assets/image_crud'),
            ], ['imagecrud-assets', 'laravel-assets']);

            $this->publishes([
                $this->resource_path('views') => resource_path('views/vendor/imagecrud'),
            ], 'imagecrud-views');
        }
    }

    protected function resource_path(string $path): string
    {
        return dirname(__DIR__, 2).'/Resources/'.$path;
    }
}
