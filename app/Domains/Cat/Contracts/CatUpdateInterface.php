<?php

namespace App\Domains\Cat\Contracts;

use App\Domains\Cat\DTO\UpdateCatDTO;
use App\Domains\Cat\Models\Cat;
use App\Domains\Cat\Services\CatService;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Validation\ValidationException;

#[Bind(CatService::class)]
interface CatUpdateInterface
{
    /**
     * @throws ValidationException
     */
    public function update(Cat $cat, UpdateCatDTO $dto): Cat;
}
