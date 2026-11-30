<?php

namespace App\Domains\Cat\DTO;

use App\Domains\Cat\Enums\Sex;

final readonly class CreateCatDTO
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
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $hasParents = (bool) ($data['has_parents'] ?? false);
        $motherId = $data['mother_id'] ?? null;
        $fatherIds = $data['father_ids'] ?? [];

        return new self(
            name: (string) $data['name'],
            sex: self::sex($data['sex']),
            age: (int) $data['age'],
            hasParents: $hasParents,
            motherId: $hasParents && is_numeric($motherId) ? (int) $motherId : null,
            fatherIds: $hasParents && is_array($fatherIds)
                ? array_values(array_map('intval', $fatherIds))
                : [],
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
