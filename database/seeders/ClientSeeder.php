<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    public function run(): void
    {
        $client = User::updateOrCreate(
            ['email' => 'client@example.com'],
            [
                'name' => 'client',
                'password' => 'qwerty',
                'is_admin' => false,
            ],
        );

        $client->tokens()->delete();

        $token = $client->createToken('api')->plainTextToken;

        $this->command?->info("Client API token: {$token}");
    }
}
