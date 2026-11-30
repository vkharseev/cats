<?php

namespace Tests\Feature;

use App\Domains\Cat\Enums\Sex;
use App\Domains\Cat\Models\Cat;

class ApiCatIndexTest extends CatTestCase
{
    public function test_api_index_requires_a_bearer_token(): void
    {
        $this->getJson('/api/v1/cats')->assertUnauthorized();
    }

    public function test_api_index_returns_401_without_the_json_accept_header(): void
    {
        $this->get('/api/v1/cats')->assertUnauthorized();
    }

    public function test_api_returns_cats_with_mother_and_fathers(): void
    {
        $mother = $this->mother(['name' => 'Мама']);
        $father = $this->father(['name' => 'Папа']);
        $kitten = $this->kitten($mother, [$father], ['name' => 'Котёнок']);
        $token = $this->client()->createToken('api')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/cats')
            ->assertOk()
            ->assertJsonPath('status', true);

        $cats = collect($response->json('data'))->keyBy('id');
        $kittenData = $cats[$kitten->id];

        $this->assertSame($kitten->name, $kittenData['name']);
        $this->assertSame($kitten->sex->value, $kittenData['sex']);
        $this->assertSame($kitten->age, $kittenData['age']);
        $this->assertSame(['id', 'name', 'sex', 'age'], array_keys($kittenData['mother']));
        $this->assertSame($mother->id, $kittenData['mother']['id']);
        $this->assertSame($father->id, $kittenData['fathers'][0]['id']);
        $this->assertSame(['id', 'name', 'sex', 'age'], array_keys($kittenData['fathers'][0]));
    }

    public function test_api_filters_by_sex(): void
    {
        $male = Cat::factory()->male()->create(['name' => 'Кот']);
        $female = Cat::factory()->female()->create(['name' => 'Кошка']);
        $token = $this->client()->createToken('api')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/cats?sex='.Sex::Male->value)
            ->assertOk();

        $ids = collect($response->json('data'))->pluck('id');

        $this->assertContains($male->id, $ids);
        $this->assertNotContains($female->id, $ids);
    }

    public function test_api_filters_by_age_range(): void
    {
        $young = Cat::factory()->create(['name' => 'Молодая', 'age' => 1]);
        $middle = Cat::factory()->create(['name' => 'Средняя', 'age' => 5]);
        $old = Cat::factory()->create(['name' => 'Старая', 'age' => 20]);
        $token = $this->client()->createToken('api')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/cats?age_from=3&age_to=10')
            ->assertOk();

        $ids = collect($response->json('data'))->pluck('id');

        $this->assertContains($middle->id, $ids);
        $this->assertNotContains($young->id, $ids);
        $this->assertNotContains($old->id, $ids);
    }

    public function test_api_rejects_an_inverted_age_range(): void
    {
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/cats?age_from=10&age_to=2')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('age_to');
    }

    public function test_api_rejects_an_invalid_sex_filter(): void
    {
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/cats?sex=3')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sex');
    }
}
