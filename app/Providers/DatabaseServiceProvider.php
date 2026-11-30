<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;

final class DatabaseServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->mapDomainMigrations();
    }

    /**
     * Подключает Migrations/ только тех доменов, чей провайдер зарегистрирован
     * в bootstrap/providers.php; домен без регистрации просто пропускается.
     */
    private function mapDomainMigrations(): void
    {
        $filesystem = new Filesystem;
        $domainsPath = app_path('Domains');

        if ($filesystem->isDirectory($domainsPath) === false) {
            return;
        }

        $paths = [];

        foreach ($filesystem->directories($domainsPath) as $directory) {
            $domain = basename($directory);
            $provider = "App\\Domains\\{$domain}\\Providers\\ServiceProvider";

            if ($this->app->getProviders($provider) === []) {
                continue;
            }

            $migrations = $directory.'/Migrations';

            if ($filesystem->isDirectory($migrations)) {
                $paths[] = $migrations;
            }
        }

        $this->loadMigrationsFrom($paths);
    }
}
