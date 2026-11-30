<?php

namespace Tests\Feature;

use App\Models\User;

class SeederTest extends CatTestCase
{
    public function test_admin_and_client_are_seeded(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
        $client = User::query()->where('email', 'client@example.com')->firstOrFail();

        $this->assertTrue($admin->is_admin);
        $this->assertFalse($client->is_admin);
        $this->assertSame(1, $client->tokens()->count());
    }
}
