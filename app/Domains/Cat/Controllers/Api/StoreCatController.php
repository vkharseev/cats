<?php

namespace App\Domains\Cat\Controllers\Api;

use App\Domains\Cat\Contracts\CatStoreInterface;
use App\Domains\Cat\DTO\CatResponseDTO;
use App\Domains\Cat\DTO\CreateCatDTO;
use App\Domains\Cat\Requests\Api\StoreCatRequest;
use App\Http\Controllers\Controller;

/**
 * API добавления кошки. Контроллер однометодовый: маршрут указывает сразу на __invoke().
 */
final class StoreCatController extends Controller
{
    public function __construct(
        private readonly CatStoreInterface $cats,
    ) {}

    public function __invoke(StoreCatRequest $request): CatResponseDTO
    {
        return CatResponseDTO::item(
            $this->cats->store(CreateCatDTO::fromArray($request->validated())),
            201,
        );
    }
}
