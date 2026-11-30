<?php

namespace App\Domains\Cat\DTO;

use App\Domains\Cat\Enums\Sex;

final readonly class CatFilterDTO
{
    public function __construct(
        public ?Sex $sex = null,
        public ?int $ageFrom = null,
        public ?int $ageTo = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $sex = $data['sex'] ?? null;

        if ($sex !== null && ! $sex instanceof Sex) {
            $sex = Sex::from((int) $sex);
        }

        return new self(
            sex: $sex,
            ageFrom: isset($data['age_from']) ? (int) $data['age_from'] : null,
            ageTo: isset($data['age_to']) ? (int) $data['age_to'] : null,
        );
    }
}
