<?php

use App\Domains\Cat\Controllers\Api\DestroyCatController;
use App\Domains\Cat\Controllers\Api\IndexCatsController;
use App\Domains\Cat\Controllers\Api\LoginController;
use App\Domains\Cat\Controllers\Api\StoreCatController;
use App\Domains\Cat\Controllers\Api\UpdateCatController;
use Illuminate\Routing\Router;

/** @var Router $router */
$router->post('login', LoginController::class);

$router
    ->middleware('auth:sanctum')
    ->group(function (Router $router): void {
        $router->get('cats', IndexCatsController::class);
        $router->post('cats', StoreCatController::class);
        $router->put('cats/{cat}/update', UpdateCatController::class);
        $router->delete('cats/{cat}', DestroyCatController::class);
    });
