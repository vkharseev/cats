<?php

namespace Tests\Feature;

use App\Domains\Cat\Models\Cat;

class ApiCatDestroyTest extends CatTestCase
{
    public function test_api_destroy_requires_a_bearer_token(): void
    {
        $cat = Cat::factory()->create();

        $this->deleteJson("/api/v1/cats/{$cat->id}")->assertUnauthorized();

        $this->assertDatabaseHas('cats', ['id' => $cat->id]);
    }

    public function test_api_deletes_a_cat(): void
    {
        $cat = Cat::factory()->create();
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/v1/cats/{$cat->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('cats', ['id' => $cat->id]);
    }

    public function test_api_destroy_returns_not_found_for_an_unknown_cat(): void
    {
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson('/api/v1/cats/999999')
            ->assertNotFound();
    }

    public function test_deleting_a_mother_clears_the_mother_of_her_children(): void
    {
        $mother = $this->mother();
        $kitten = $this->kitten($mother);
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/v1/cats/{$mother->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('cats', ['id' => $mother->id]);
        $this->assertDatabaseHas('cats', ['id' => $kitten->id, 'mother_id' => null]);
    }

    public function test_deleting_a_father_removes_father_links_and_keeps_his_children(): void
    {
        $mother = $this->mother();
        $father = $this->father();
        $kitten = $this->kitten($mother, [$father]);
        $token = $this->client()->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/v1/cats/{$father->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('cats', ['id' => $father->id]);
        $this->assertDatabaseMissing('cat_fathers', ['father_id' => $father->id]);
        $this->assertDatabaseHas('cats', ['id' => $kitten->id, 'mother_id' => $mother->id]);
    }
}
