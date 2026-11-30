<?php

namespace Tests\Feature;

use App\Domains\Cat\Models\Cat;

class ApiCatStoreTest extends CatTestCase
{
    public function test_api_requires_a_bearer_token(): void
    {
        $this->postJson('/api/v1/cats', $this->payload())->assertUnauthorized();
    }

    public function test_api_rejects_an_invalid_token(): void
    {
        $this->withHeader('Authorization', 'Bearer invalid-token')
            ->postJson('/api/v1/cats', $this->payload())
            ->assertUnauthorized();
    }

    public function test_api_creates_a_cat_without_known_parents_with_a_client_token(): void
    {
        $client = $this->client();
        $token = $client->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/cats', $this->payload([
                'name' => 'API Cat',
                'sex' => 2,
                'age' => 3,
            ]))
            ->assertCreated()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.name', 'API Cat')
            ->assertJsonPath('data.sex', 2)
            ->assertJsonPath('data.age', 3)
            ->assertJsonPath('data.mother', null)
            ->assertJsonPath('data.fathers', []);

        $this->assertDatabaseHas('cats', [
            'name' => 'API Cat',
            'sex' => 2,
            'age' => 3,
        ]);
    }

    public function test_api_creates_a_cat_with_known_parents_and_without_fathers(): void
    {
        $client = $this->client();
        $token = $client->createToken('api')->plainTextToken;
        $mother = $this->mother();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/cats', $this->payload([
                'name' => 'API Kitten',
                'age' => 0,
                'has_parents' => true,
                'mother_id' => $mother->id,
            ]))
            ->assertCreated()
            ->assertJsonPath('data.mother.id', $mother->id)
            ->assertJsonPath('data.fathers', []);
    }

    public function test_api_creates_a_cat_with_known_parents_and_fathers(): void
    {
        $client = $this->client();
        $token = $client->createToken('api')->plainTextToken;
        $mother = $this->mother();
        $father = $this->father();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/cats', $this->payload([
                'name' => 'API Kitten with father',
                'age' => 0,
                'has_parents' => true,
                'mother_id' => $mother->id,
                'father_ids' => [$father->id],
            ]))
            ->assertCreated()
            ->assertJsonPath('data.fathers.0.id', $father->id);

        $kitten = Cat::query()->where('name', 'API Kitten with father')->firstOrFail();

        $this->assertDatabaseHas('cat_fathers', [
            'cat_id' => $kitten->id,
            'father_id' => $father->id,
        ]);
    }

    public function test_api_rejects_known_parents_without_a_mother(): void
    {
        $client = $this->client();
        $token = $client->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/cats', $this->payload([
                'has_parents' => true,
                'age' => 0,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('mother_id');
    }

    public function test_api_rejects_a_parent_younger_than_the_threshold(): void
    {
        $client = $this->client();
        $token = $client->createToken('api')->plainTextToken;
        $youngMother = $this->mother(['age' => 0]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/cats', $this->payload([
                'has_parents' => true,
                'age' => 0,
                'mother_id' => $youngMother->id,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('mother_id');
    }

    public function test_api_rejects_a_parent_who_is_not_older_than_the_cat(): void
    {
        $mother = $this->mother(['age' => 3]);
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/cats', $this->payload([
                'name' => 'Ровесник',
                'age' => 3,
                'has_parents' => true,
                'mother_id' => $mother->id,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('mother_id');

        $this->assertDatabaseMissing('cats', ['name' => 'Ровесник']);
    }

    public function test_api_rejects_a_non_numeric_age(): void
    {
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/cats', $this->payload([
                'name' => 'Нечисловой возраст',
                'age' => 'abc',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('age');

        $this->assertDatabaseMissing('cats', ['name' => 'Нечисловой возраст']);
    }

    public function test_api_rejects_array_typed_scalar_fields(): void
    {
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/cats', $this->payload([
                'name' => 'Массивный возраст',
                'age' => [5],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('age');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/cats', $this->payload([
                'name' => 'Массивный пол',
                'sex' => [2],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sex');
    }
}
