<?php

namespace App\Domains\Cat\DTO;

use App\Domains\Cat\Enums\Sex;
use App\Domains\Cat\Models\Cat;

final readonly class UpdateCatDTO
{
    /**
     * @param  list<int>  $fatherIds
     */
    public function __construct(
        public string $name,
        public Sex $sex,
        public int $age,
        public bool $hasParents,
        public ?int $motherId,
        public array $fatherIds,
    ) {}

    /**
     * Дополняет переданные поля текущими значениями кошки, чтобы экшен
     * всегда получал полное состояние и мог применить PATCH-семантику.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data, Cat $cat): self
    {
        $hasParents = array_key_exists('has_parents', $data)
            ? (bool) $data['has_parents']
            : $cat->mother_id !== null || $cat->fathers->isNotEmpty();

        $rawMotherId = $data['mother_id'] ?? null;

        $motherId = array_key_exists('mother_id', $data)
            ? (is_numeric($rawMotherId) ? (int) $rawMotherId : null)
            : $cat->mother_id;

        if (array_key_exists('father_ids', $data)) {
            $rawFatherIds = $data['father_ids'];
            $fatherIds = is_array($rawFatherIds)
                ? array_values(array_map('intval', $rawFatherIds))
                : [];
        } else {
            $fatherIds = $cat->fathers->modelKeys();
        }

        return new self(
            name: array_key_exists('name', $data) ? (string) $data['name'] : $cat->name,
            sex: array_key_exists('sex', $data) ? self::sex($data['sex']) : $cat->sex,
            age: array_key_exists('age', $data) ? (int) $data['age'] : $cat->age,
            hasParents: $hasParents,
            motherId: $motherId,
            fatherIds: $fatherIds,
        );
    }

    /**
     * API и форма Filament передают пол по-разному: int из запроса и enum из Select.
     */
    private static function sex(mixed $value): Sex
    {
        return $value instanceof Sex ? $value : Sex::from((int) $value);
    }
}
