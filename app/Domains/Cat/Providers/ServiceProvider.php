<?php

namespace App\Domains\Cat\Providers;

use Illuminate\Support\ServiceProvider as BaseServiceProvider;

/**
 * Домен Cat. Контракты справочника привязаны к CatService атрибутом #[Bind]
 * на самих интерфейсах; провайдер регистрирует домен для RouteServiceProvider.
 */
final class ServiceProvider extends BaseServiceProvider {}
