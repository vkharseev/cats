<?php

namespace App\Domains\Cat\Contracts;

use App\Domains\Cat\DTO\CatFilterDTO;
use App\Domains\Cat\Enums\Sex;
use App\Domains\Cat\Models\Cat;
use App\Domains\Cat\Services\CatService;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Database\Eloquent\Builder;

/**
 * Чтение справочника: выборка для списка и варианты родителей для формы.
 */
#[Bind(CatService::class)]
interface CatIndexInterface
{
    /**
     * @return Builder<Cat>
     */
    public function query(): Builder;

    /**
     * Выборка справочника с фильтрами для API.
     *
     * @return Builder<Cat>
     */
    public function filteredQuery(CatFilterDTO $filters): Builder;

    /**
     * Кошки, подходящие на роль родителя: нужный пол и возраст не ниже порога.
     *
     * @return array<int, string>
     */
    public function parentOptions(Sex $sex, ?int $excludeId = null): array;
}
