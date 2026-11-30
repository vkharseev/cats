<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class RouteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->mapDomainChannels();

        if ($this->app->routesAreCached()) {
            return;
        }

        $this->mapDomainRoutes();
    }

    /**
     * Подключает Routes/api.php (prefix api/v1, группы api + throttle:api)
     * и Routes/web.php (группа web, без префикса) только тех доменов, чей
     * провайдер зарегистрирован в bootstrap/providers.php.
     */
    private function mapDomainRoutes(): void
    {
        foreach ($this->domainDirectories() as $directory) {
            $routes = $directory.'/Routes/api.php';

            if (is_file($routes)) {
                Route::group(
                    attributes: ['middleware' => ['api', 'throttle:api'], 'prefix' => 'api/v1'],
                    routes: $routes,
                );
            }

            $web = $directory.'/Routes/web.php';

            if (is_file($web)) {
                Route::group(attributes: ['middleware' => ['web']], routes: $web);
            }
        }
    }

    /**
     * Каталоги доменов, чей провайдер зарегистрирован в bootstrap/providers.php.
     *
     * @return array<int, string>
     */
    private function domainDirectories(): array
    {
        $filesystem = new Filesystem;
        $domainsPath = app_path('Domains');

        if ($filesystem->isDirectory($domainsPath) === false) {
            return [];
        }

        return array_values(array_filter(
            $filesystem->directories($domainsPath),
            fn (string $directory): bool => $this->app->getProviders(
                'App\\Domains\\'.basename($directory).'\\Providers\\ServiceProvider'
            ) !== [],
        ));
    }

    /**
     * Регистрирует broadcast-каналы доменов из Routes/channels.php.
     * Каналы не входят в route cache и подключаются на каждом boot.
     */
    private function mapDomainChannels(): void
    {
        foreach ($this->domainDirectories() as $directory) {
            $channels = $directory.'/Routes/channels.php';

            if (is_file($channels)) {
                require $channels;
            }
        }
    }
}
