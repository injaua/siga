<?php

namespace Tests\Feature\Modules\Schools;

use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Models\Configuracao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicoControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_school_information_without_authentication(): void
    {
        $escola = Entidade::factory()->create(['nome' => 'Escola Secundária da Namaacha']);
        Configuracao::factory()->create(['escola_id' => $escola->id, 'chave' => 'escola_contacto', 'valor' => '21 000 000']);

        $this->getJson('/api/v1/publico')
            ->assertOk()
            ->assertJsonPath('data.escola', 'Escola Secundária da Namaacha')
            ->assertJsonPath('data.contacto', '21 000 000');
    }

    public function test_with_several_schools_returns_the_requested_school_or_the_platform(): void
    {
        Entidade::factory()->create(['nome' => 'Escola A', 'codigo' => 'ESG-A']);
        Entidade::factory()->create(['nome' => 'Escola B', 'codigo' => 'ESG-B']);

        $this->getJson('/api/v1/publico')
            ->assertOk()
            ->assertJsonPath('data.escola', null)
            ->assertJsonPath('data.total_escolas', 2);

        $this->getJson('/api/v1/publico?escola=ESG-B')->assertJsonPath('data.escola', 'Escola B');
    }

    public function test_shows_the_pre_enrolment_link_of_schools_with_open_applications(): void
    {
        $escola = Entidade::factory()->create(['nome' => 'Escola A', 'codigo' => 'ESG-A']);

        $this->getJson('/api/v1/publico')
            ->assertJsonPath('data.inscricao.codigo', 'ESG-A')
            ->assertJsonPath('data.inscricao.abertas', false);

        Configuracao::factory()->create(['escola_id' => $escola->id, 'chave' => 'inscricoes_abertas', 'valor' => '1']);
        $this->getJson('/api/v1/publico')->assertJsonPath('data.inscricao.abertas', true);

        Entidade::factory()->create(['nome' => 'Escola B', 'codigo' => 'ESG-B']);
        $this->getJson('/api/v1/publico')
            ->assertJsonPath('data.inscricao', null)
            ->assertJsonPath('data.escolas_inscricao', [['nome' => 'Escola A', 'codigo' => 'ESG-A']]);
    }

    public function test_answers_validation_errors_in_english_when_requested(): void
    {
        $this->postJson('/api/v1/login', ['email' => 'x@example.com', 'password' => 'errada'], ['X-Locale' => 'en'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Invalid credentials.');
    }

    public function test_answers_validation_errors_in_portuguese_by_default(): void
    {
        User::factory()->create(['email' => 'x@example.com']);

        $this->postJson('/api/v1/login', ['email' => 'x@example.com', 'password' => 'errada'], ['Accept-Language' => 'en-US,en;q=0.9'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Credenciais inválidas.');

        $this->postJson('/api/v1/login', ['email' => '', 'password' => ''])
            ->assertJsonPath('errors.email.0', 'O campo email é obrigatório.');
    }
}
