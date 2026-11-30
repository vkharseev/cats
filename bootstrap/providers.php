<?php

use App\Domains\Cat\Providers\Filament\AdminPanelProvider;
use App\Domains\Cat\Providers\ServiceProvider as CatServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\DatabaseServiceProvider;
use App\Providers\RouteServiceProvider;

return [
    AppServiceProvider::class,
    CatServiceProvider::class,
    AdminPanelProvider::class,
    DatabaseServiceProvider::class,
    RouteServiceProvider::class,
];
