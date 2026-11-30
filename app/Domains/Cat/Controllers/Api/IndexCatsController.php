<?php

namespace App\Domains\Cat\Controllers\Api;

use App\Domains\Cat\Contracts\CatIndexInterface;
use App\Domains\Cat\DTO\CatFilterDTO;
use App\Domains\Cat\DTO\CatResponseDTO;
use App\Domains\Cat\Requests\Api\IndexCatsRequest;
use App\Http\Controllers\Controller;

/**
 * API списка кошек с фильтрами по полу и возрасту.
 */
final class IndexCatsController extends Controller
{
    public function __construct(
        private readonly CatIndexInterface $cats,
    ) {}

    public function __invoke(IndexCatsRequest $request): CatResponseDTO
    {
        $filters = CatFilterDTO::fromArray($request->validated());

        return CatResponseDTO::collection(
            $this->cats->filteredQuery($filters)->get(),
        );
    }
}
