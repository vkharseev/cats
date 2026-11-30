<?php

namespace App\Domains\Cat\Contracts;

use App\Domains\Cat\Models\Cat;
use App\Domains\Cat\Services\CatService;
use Illuminate\Container\Attributes\Bind;

#[Bind(CatService::class)]
interface CatDestroyInterface
{
    /**
     * Удаляет кошку из справочника.
     */
    public function destroy(Cat $cat): void;
}
