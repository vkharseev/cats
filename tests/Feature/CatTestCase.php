<?php

namespace Tests\Feature;

use App\Domains\Cat\Models\Cat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class CatTestCase extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    protected function client(): User
    {
        return User::factory()->create(['is_admin' => false]);
    }

    protected function actingAsAdmin(): static
    {
        return $this->actingAs($this->admin());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function mother(array $attributes = []): Cat
    {
        return Cat::factory()->female()->create(array_merge(['age' => 3], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function father(array $attributes = []): Cat
    {
        return Cat::factory()->male()->create(array_merge(['age' => 4], $attributes));
    }

    /**
     * @param  list<Cat>  $fathers
     * @param  array<string, mixed>  $attributes
     */
    protected function kitten(Cat $mother, array $fathers = [], array $attributes = []): Cat
    {
        $kitten = Cat::factory()->create(array_merge([
            'age' => 0,
            'mother_id' => $mother->id,
        ], $attributes));

        if ($fathers !== []) {
            $kitten->fathers()->attach(array_map(fn (Cat $father): int => $father->id, $fathers));
        }

        return $kitten;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Новая кошка',
            'sex' => 1,
            'age' => 2,
            'has_parents' => false,
        ], $overrides);
    }
}
