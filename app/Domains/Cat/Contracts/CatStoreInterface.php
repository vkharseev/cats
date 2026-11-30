<?php

namespace App\Domains\Cat\Contracts;

use App\Domains\Cat\DTO\CreateCatDTO;
use App\Domains\Cat\Models\Cat;
use App\Domains\Cat\Services\CatService;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Validation\ValidationException;

#[Bind(CatService::class)]
interface CatStoreInterface
{
    /**
     * @throws ValidationException
     */
    public function store(CreateCatDTO $dto): Cat;
}
