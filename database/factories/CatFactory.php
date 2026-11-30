<?php

namespace Database\Factories;

use App\Domains\Cat\Enums\Sex;
use App\Domains\Cat\Models\Cat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cat>
 */
class CatFactory extends Factory
{
    protected $model = Cat::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->firstName(),
            'sex' => fake()->randomElement(Sex::cases()),
            'age' => fake()->numberBetween(0, 25),
        ];
    }

    public function male(): static
    {
        return $this->state(fn (): array => ['sex' => Sex::Male]);
    }

    public function female(): static
    {
        return $this->state(fn (): array => ['sex' => Sex::Female]);
    }
}
