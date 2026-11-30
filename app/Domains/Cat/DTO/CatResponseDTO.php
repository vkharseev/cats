<?php

namespace App\Domains\Cat\DTO;

use App\Domains\Cat\Models\Cat;
use App\Domains\Cat\Resources\CatResource;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;

/**
 * Единый конверт ответов API справочника: {status, data}.
 * Для одной кошки data — объект, для списка — массив объектов.
 */
final readonly class CatResponseDTO implements Responsable
{
    /**
     * @param  Cat|Collection<int, Cat>  $cats
     */
    public function __construct(
        public Cat|Collection $cats,
        public int $httpStatus = 200,
        public bool $status = true,
    ) {}

    /**
     * @param  Collection<int, Cat>  $cats
     */
    public static function collection(Collection $cats): self
    {
        return new self($cats);
    }

    public static function item(Cat $cat, int $httpStatus = 200): self
    {
        return new self($cat, $httpStatus);
    }

    public function toResponse($request): JsonResponse
    {
        $data = $this->cats instanceof Cat
            ? CatResource::make($this->cats)->resolve()
            : CatResource::collection($this->cats)->resolve();

        return response()->json([
            'status' => $this->status,
            'data' => $data,
        ], $this->httpStatus);
    }
}
