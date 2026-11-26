<?php

namespace Tests\Feature\Modules\Reporting;

use App\Modules\Finance\Models\Cobranca;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use App\Modules\Movements\Gatehouse\Models\RegistoPortaria;
use App\Modules\Tasks\Models\TarefaInterna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

/**
 * Cada perfil vê no painel o seu papel e os blocos das áreas a que tem acesso.
 */
class PainelPorPerfilTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    /**
     * @return list<string>
     */
    private function blocosDe(User $user): array
    {
        return collect($this->actingAs($user)->getJson('/api/v1/dashboard')->assertOk()->json('data.blocos'))->pluck('id')->all();
    }

    public function test_every_system_profile_gets_a_dashboard_with_its_role(): void
    {
        foreach (Perfil::query()->whereNull('entidade_id')->where('nivel', 'escola')->pluck('slug') as $slug) {
            $resposta = $this->actingAs(User::factory()->comPerfil($slug)->create())->getJson('/api/v1/dashboard')->assertOk();

            $this->assertSame(Perfil::doSistema($slug)->nome, $resposta->json('data.papel.perfis.0.nome'), $slug);
            $this->assertNotEmpty($resposta->json('data.papel.modulos'), $slug);
        }
    }

    public function test_the_blocks_follow_the_profile(): void
    {
        $this->assertContains('financas', $this->blocosDe(User::factory()->comPerfil('tesoureiro')->create()));
        $this->assertContains('tesouraria', $this->blocosDe(User::factory()->comPerfil('contabilista')->create()));
        $this->assertContains('rh', $this->blocosDe(User::factory()->comPerfil('tecnico_rh')->create()));
        $this->assertContains('biblioteca', $this->blocosDe(User::factory()->comPerfil('bibliotecario')->create()));
        $this->assertContains('transporte', $this->blocosDe(User::factory()->comPerfil('responsavel_transporte')->create()));
        $this->assertContains('refeitorio', $this->blocosDe(User::factory()->comPerfil('responsavel_cantina')->create()));

        $porteiro = $this->blocosDe(User::factory()->comPerfil('porteiro')->create());
        $this->assertContains('portaria', $porteiro);
        $this->assertNotContains('financas', $porteiro);

        $recepcionista = $this->blocosDe(User::factory()->comPerfil('recepcionista')->create());
        $this->assertContains('portaria', $recepcionista);
        $this->assertContains('expediente', $recepcionista);
    }

    public function test_blocks_show_the_current_figures(): void
    {
        RegistoPortaria::factory()->count(2)->create();
        $porteiro = User::factory()->comPerfil('porteiro')->create();

        $portaria = collect($this->actingAs($porteiro)->getJson('/api/v1/dashboard')->json('data.blocos'))->firstWhere('id', 'portaria');
        $this->assertSame(2, $portaria['indicadores'][0]['valor']);

        $funcionario = User::factory()->comPerfil('funcionario_secretaria')->create();
        TarefaInterna::query()->forceCreate(['escola_id' => $funcionario->entidade_id, 'titulo' => 'Arquivar processos', 'responsavel_id' => $funcionario->id, 'prazo' => today()->subDay()]);
        $tarefas = collect($this->actingAs($funcionario)->getJson('/api/v1/dashboard')->json('data.blocos'))->firstWhere('id', 'tarefas');
        $this->assertSame([1, 1], [$tarefas['indicadores'][0]['valor'], $tarefas['indicadores'][1]['valor']]);
    }

    public function test_students_see_their_fees_and_teachers_their_students_at_risk(): void
    {
        $this->criarCenario();
        Cobranca::factory()->create(['aluno_id' => $this->aluno->id, 'valor' => 1500, 'vencimento' => today()->subDays(3)]);

        $portal = collect($this->actingAs($this->aluno->user)->getJson('/api/v1/dashboard')->json('data.blocos'))->firstWhere('id', 'portal');
        $this->assertEquals(1500, $portal['indicadores'][0]['valor']);
        $this->assertSame(1, $portal['indicadores'][1]['valor']);

        $this->assertContains('risco', $this->blocosDe($this->professor->user));
    }

    public function test_blocks_carry_charts_and_tables_suited_to_the_data(): void
    {
        $this->criarCenario();
        Cobranca::factory()->create(['aluno_id' => $this->aluno->id, 'valor' => 1500, 'referencia' => today()->format('Y-m')]);
        $blocos = collect($this->actingAs(User::factory()->comPerfil('tesoureiro')->create())->getJson('/api/v1/dashboard')->json('data.blocos'))->keyBy('id');

        $this->assertSame('colunas', $blocos['financas']['grafico']['tipo']);
        $this->assertCount(6, $blocos['financas']['grafico']['categorias']);
        $this->assertSame(1, $blocos['financas']['segmentos']['partes'][0]['valor']);
        $this->assertEquals(1500, $blocos['financas']['tabela']['linhas'][0]['divida']);
        $this->assertSame('linhas', $blocos['tesouraria']['grafico']['tipo']);
        $this->assertCount(2, $blocos['tesouraria']['grafico']['series']);
    }
}
