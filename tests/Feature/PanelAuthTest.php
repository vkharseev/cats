<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Auth\Pages\Login;
use Livewire\Livewire;

class PanelAuthTest extends CatTestCase
{
    public function test_guest_is_redirected_to_the_panel_login(): void
    {
        $this->get('/backend')->assertRedirect('/backend/login');
    }

    public function test_admin_can_log_in_and_see_the_panel(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        Livewire::test(Login::class)
            ->fillForm([
                'email' => 'admin@example.com',
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($admin);

        $this->get('/backend')
            ->assertOk()
            ->assertSee('Справочник');
    }

    public function test_client_cannot_access_the_panel(): void
    {
        $this->actingAs($this->client())
            ->get('/backend')
            ->assertForbidden();
    }

    public function test_admin_can_log_out(): void
    {
        $this->actingAs($this->admin())
            ->post('/backend/logout')
            ->assertRedirect('/backend/login');

        $this->assertGuest();
    }
}
