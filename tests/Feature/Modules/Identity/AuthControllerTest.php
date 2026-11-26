<?php

namespace Tests\Feature\Modules\Identity;

use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * O SPA é servido pelo mesmo domínio, por isso o Sanctum trata os pedidos como stateful (sessão).
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Referer', config('app.url'));
    }

    public function test_valid_credentials_return_the_user_with_profiles_and_permissions(): void
    {
        $user = User::factory()->adminEscola()->create(['email' => 'admin@siga.test']);

        $this->postJson('/api/v1/login', ['email' => 'admin@siga.test', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.perfis.0.slug', 'escola_admin')
            ->assertJsonPath('data.entidade.nivel', 'escola')
            ->assertJsonFragment(['alunos.gerir']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_returns_422(): void
    {
        User::factory()->create(['email' => 'aluno@siga.test']);

        $this->postJson('/api/v1/login', ['email' => 'aluno@siga.test', 'password' => 'errada'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_account_returns_422_and_is_not_authenticated(): void
    {
        User::factory()->inactivo()->create(['email' => 'inactivo@siga.test']);

        $this->postJson('/api/v1/login', ['email' => 'inactivo@siga.test', 'password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_returns_401_when_not_authenticated(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_inactive_user_with_session_returns_403(): void
    {
        $this->actingAs(User::factory()->inactivo()->create())
            ->getJson('/api/v1/me')
            ->assertForbidden();
    }
}
