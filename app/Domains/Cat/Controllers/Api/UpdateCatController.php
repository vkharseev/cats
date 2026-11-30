<?php

namespace App\Domains\Cat\Controllers\Api;

use App\Domains\Cat\Contracts\CatUpdateInterface;
use App\Domains\Cat\DTO\CatResponseDTO;
use App\Domains\Cat\DTO\UpdateCatDTO;
use App\Domains\Cat\Models\Cat;
use App\Domains\Cat\Requests\Api\UpdateCatRequest;
use App\Http\Controllers\Controller;

/**
 * API обновления кошки по её id.
 */
final class UpdateCatController extends Controller
{
    public function __construct(
        private readonly CatUpdateInterface $cats,
    ) {}

    public function __invoke(UpdateCatRequest $request, Cat $cat): CatResponseDTO
    {
        return CatResponseDTO::item(
            $this->cats->update(
                $cat,
                UpdateCatDTO::fromArray($request->validated(), $cat),
            ),
        );
    }
}
