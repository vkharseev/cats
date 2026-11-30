<?php

namespace App\Domains\Cat\Resources;

use App\Domains\Cat\Models\Cat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Представление кошки в API: сама кошка, её мать и отцы без вложенных родителей.
 *
 * @mixin Cat
 */
final class CatResource extends JsonResource
{
    /**
     * @return array{
     *     id: int,
     *     name: string,
     *     sex: int,
     *     age: int,
     *     mother: array{id: int, name: string, sex: int, age: int}|null,
     *     fathers: list<array{id: int, name: string, sex: int, age: int}>
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sex' => $this->sex->value,
            'age' => $this->age,
            'mother' => $this->mother !== null ? self::parentData($this->mother) : null,
            'fathers' => $this->fathers
                ->map(fn (Cat $father): array => self::parentData($father))
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array{id: int, name: string, sex: int, age: int}
     */
    private static function parentData(Cat $cat): array
    {
        return [
            'id' => $cat->id,
            'name' => $cat->name,
            'sex' => $cat->sex->value,
            'age' => $cat->age,
        ];
    }
}
