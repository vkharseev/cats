<?php

namespace Tests\Feature;

use App\Domains\Cat\Enums\Sex;
use App\Domains\Cat\Models\Cat;

class ApiCatUpdateTest extends CatTestCase
{
    public function test_api_update_requires_a_bearer_token(): void
    {
        $cat = Cat::factory()->create();

        $this->putJson("/api/v1/cats/{$cat->id}/update", $this->payload())->assertUnauthorized();
    }

    public function test_api_updates_a_cat_and_returns_the_envelope(): void
    {
        $mother = $this->mother(['name' => 'Мама']);
        $father = $this->father(['name' => 'Папа']);
        $kitten = $this->kitten($mother, [$father], ['name' => 'Старое имя']);
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/cats/{$kitten->id}/update", $this->payload([
                'name' => 'Новое имя',
                'sex' => Sex::Female->value,
                'age' => 1,
                'has_parents' => true,
                'mother_id' => $mother->id,
                'father_ids' => [$father->id],
            ]))
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.id', $kitten->id)
            ->assertJsonPath('data.name', 'Новое имя')
            ->assertJsonPath('data.mother.id', $mother->id)
            ->assertJsonPath('data.fathers.0.id', $father->id);

        $this->assertDatabaseHas('cats', [
            'id' => $kitten->id,
            'name' => 'Новое имя',
            'age' => 1,
            'mother_id' => $mother->id,
        ]);
    }

    public function test_api_update_rejects_known_parents_without_a_mother(): void
    {
        $cat = Cat::factory()->create(['name' => 'Кошка']);
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/cats/{$cat->id}/update", $this->payload([
                'name' => 'Без матери',
                'has_parents' => true,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('mother_id');

        $this->assertDatabaseHas('cats', ['id' => $cat->id, 'name' => 'Кошка']);
    }

    public function test_api_update_returns_not_found_for_an_unknown_cat(): void
    {
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/v1/cats/999999/update', $this->payload())
            ->assertNotFound();
    }

    public function test_api_update_rejects_disabling_known_parents(): void
    {
        $mother = $this->mother();
        $kitten = $this->kitten($mother, [], ['name' => 'Котёнок']);
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/cats/{$kitten->id}/update", $this->payload([
                'name' => 'Котёнок',
                'sex' => $kitten->sex->value,
                'age' => $kitten->age,
                'has_parents' => false,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('has_parents');

        $this->assertDatabaseHas('cats', ['id' => $kitten->id, 'mother_id' => $mother->id]);
    }

    public function test_api_update_rejects_disabling_a_father_only_lineage(): void
    {
        $father = $this->father();
        $cat = Cat::factory()->male()->create(['name' => 'Только отец', 'age' => 2]);
        $cat->fathers()->attach($father->id);
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/cats/{$cat->id}/update", $this->payload([
                'name' => 'Только отец',
                'sex' => Sex::Male->value,
                'age' => 2,
                'has_parents' => false,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('has_parents');

        $this->assertDatabaseHas('cat_fathers', ['cat_id' => $cat->id, 'father_id' => $father->id]);
    }

    public function test_api_update_allows_unknown_parents_for_a_cat_without_them(): void
    {
        $cat = Cat::factory()->male()->create(['name' => 'Одинокий', 'age' => 2]);
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/cats/{$cat->id}/update", $this->payload([
                'name' => 'Одинокий',
                'sex' => Sex::Male->value,
                'age' => 2,
                'has_parents' => false,
            ]))
            ->assertOk()
            ->assertJsonPath('data.mother', null)
            ->assertJsonPath('data.fathers', []);
    }

    public function test_api_update_rejects_a_father_becoming_younger_than_the_parent_threshold(): void
    {
        $father = $this->father(['name' => 'Отец', 'age' => 4]);
        $this->kitten($this->mother(), [$father]);
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/cats/{$father->id}/update", $this->payload([
                'name' => 'Отец',
                'sex' => Sex::Male->value,
                'age' => 0,
                'has_parents' => false,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('age');

        $this->assertDatabaseHas('cats', ['id' => $father->id, 'age' => 4]);
    }

    public function test_api_update_rejects_a_child_who_is_not_younger_than_its_parent(): void
    {
        $mother = $this->mother(['age' => 3]);
        $kitten = $this->kitten($mother, [], ['name' => 'Котёнок', 'age' => 1]);
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/cats/{$kitten->id}/update", $this->payload([
                'name' => 'Котёнок',
                'sex' => $kitten->sex->value,
                'age' => 3,
                'has_parents' => true,
                'mother_id' => $mother->id,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('mother_id');

        $this->assertDatabaseHas('cats', ['id' => $kitten->id, 'age' => 1]);
    }

    public function test_api_update_allows_age_zero_for_a_cat_without_offspring(): void
    {
        $cat = Cat::factory()->male()->create(['name' => 'Молодой', 'age' => 2]);
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/cats/{$cat->id}/update", $this->payload([
                'name' => 'Молодой',
                'sex' => Sex::Male->value,
                'age' => 0,
                'has_parents' => false,
            ]))
            ->assertOk()
            ->assertJsonPath('data.age', 0);
    }
}
