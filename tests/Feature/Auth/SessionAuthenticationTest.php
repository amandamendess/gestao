<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SessionAuthenticationTest extends TestCase
{
    use DatabaseTransactions;

    private function uniqueEmail(): string
    {
        return 'user_' . uniqid() . '@erp.test';
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'email' => $this->uniqueEmail(),
            'password' => 'password',
        ], $overrides);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $email = $this->uniqueEmail();

        User::factory()->create([
            'usu_name' => 'Administrador',
            'usu_email' => $email,
            'usu_password' => 'password',
            'usu_cpf' => '12345678901',
            'usu_status' => 1,
            'usu_date_created' => now(),
        ]);

        $response = $this->postJson('/api/auth/login', $this->validPayload([
            'email' => $email,
        ]));

        $response
            ->assertStatus(200)
            ->assertJsonPath('message', 'Login realizado com sucesso.')
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email'],
            ]);

        $this->assertAuthenticated();
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        $email = $this->uniqueEmail();

        User::factory()->create([
            'usu_email' => $email,
            'usu_password' => 'password',
            'usu_cpf' => '12345678901',
        ]);

        $response = $this->postJson('/api/auth/login', $this->validPayload([
            'email' => $email,
            'password' => 'wrong-password',
        ]));

        $response
            ->assertStatus(422)
            ->assertJsonPath('message', 'E-mail ou senha inválidos.');

        $this->assertGuest();
    }

    public function test_user_cannot_login_with_non_existing_email(): void
    {
        $response = $this->postJson('/api/auth/login', $this->validPayload([
            'email' => $this->uniqueEmail(),
        ]));

        $response
            ->assertStatus(422)
            ->assertJsonPath('message', 'E-mail ou senha inválidos.');

        $this->assertGuest();
    }

    public function test_guest_cannot_access_authenticated_user_endpoint(): void
    {
        $response = $this->getJson('/api/auth/user');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_access_authenticated_user_endpoint(): void
    {
        $email = $this->uniqueEmail();

        $user = User::factory()->create([
            'usu_name' => 'Administrador',
            'usu_email' => $email,
            'usu_password' => 'password',
            'usu_cpf' => '12345678901',
            'usu_status' => 1,
            'usu_date_created' => now(),
        ]);

        $this->actingAs($user);

        $response = $this->getJson('/api/auth/user');

        $response
            ->assertStatus(200)
            ->assertJsonPath('user.id', $user->usu_cod)
            ->assertJsonPath('user.email', $email);
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create([
            'usu_email' => 'admin@erp.test',
            'usu_password' => 'password',
            'usu_cpf' => '12345678901',
            'usu_status' => 1,
            'usu_date_created' => now(),
        ]);

        $this->actingAs($user);

        $response = $this->postJson('/api/auth/logout');

        $response
            ->assertStatus(200)
            ->assertJsonPath('message', 'Logout realizado com sucesso.');

        $this->assertGuest();
    }

    public function test_user_cannot_access_protected_endpoint_after_logout(): void
    {
        $user = User::factory()->create([
            'usu_email' => 'admin@erp.test',
            'usu_password' => 'password',
            'usu_cpf' => '12345678901',
            'usu_status' => 1,
            'usu_date_created' => now(),
        ]);

        $this->actingAs($user)
            ->postJson('/api/auth/logout')
            ->assertStatus(200);

        $this->getJson('/api/auth/user')->assertStatus(401);
    }
}
