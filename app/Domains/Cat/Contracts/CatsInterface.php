<?php

namespace App\Domains\Cat\Contracts;

use App\Domains\Cat\Services\CatService;
use Illuminate\Container\Attributes\Bind;

/**
 * Полный контракт справочника кошек. Потребители зависят от узкого интерфейса
 * своего действия (индекс, создание, редактирование), а не от этого целиком.
 */
#[Bind(CatService::class)]
interface CatsInterface extends CatDestroyInterface, CatIndexInterface, CatStoreInterface, CatUpdateInterface {}
