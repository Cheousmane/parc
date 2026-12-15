<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $login, string $role = 'admin', string $password = 'secret123'): User
    {
        return User::create([
            'login' => $login,
            'name' => ucfirst($login),
            'email' => $login . '@parc.local',
            'password' => $password,
            'role' => $role,
        ]);
    }

    public function test_login_page_does_not_create_an_admin_automatically(): void
    {
        $this->assertDatabaseCount('users', 0);

        $this->get('/login')->assertOk();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_user_can_log_in_and_reach_the_dashboard(): void
    {
        $this->makeUser('admin');

        $this->post('/login', [
            'login' => 'admin',
            'password' => 'secret123',
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertOk();
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->makeUser('admin');

        $this->post('/login', [
            'login' => 'admin',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('login');

        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_a_non_admin_cannot_create_an_item(): void
    {
        $this->makeUser('technicien', 'user');

        $this->post('/login', [
            'login' => 'technicien',
            'password' => 'secret123',
        ]);

        $this->postJson('/api/items', [
            'name' => 'Ordinateur portable',
            'category_id' => 1,
        ])->assertForbidden();
    }

    public function test_the_authenticated_user_is_shared_with_inertia(): void
    {
        $this->makeUser('ousmane', 'admin');

        $this->post('/login', [
            'login' => 'ousmane',
            'password' => 'secret123',
        ]);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Gestion Parc Informatique');
    }
}
