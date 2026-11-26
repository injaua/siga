<?php

namespace Tests\Feature\Modules\Admissions;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Turma;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Communication\Models\Comunicacao;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

/**
 * Transferências entre escolas da mesma rede.
 */
class TransferenciaTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    public function test_a_student_moves_to_another_school_of_the_network(): void
    {
        $this->criarCenario();
        $origem = Entidade::query()->escolas()->first();
        $rede = Entidade::factory()->rede()->create();
        $origem->update(['rede_id' => $rede->id]);
        $destino = Entidade::factory()->create(['rede_id' => $rede->id, 'nome' => 'Escola Secundária B']);
        $foraDaRede = Entidade::factory()->create(['nome' => 'Escola C']);

        $chefe = User::factory()->comPerfil('chefe_secretaria')->create();
        $this->actingAs($chefe)->getJson('/api/v1/transferencias/escolas')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($chefe)->postJson('/api/v1/transferencias', ['aluno_id' => $this->aluno->id, 'escola_destino_id' => $foraDaRede->id])->assertUnprocessable();
        $id = $this->actingAs($chefe)->postJson('/api/v1/transferencias', ['aluno_id' => $this->aluno->id, 'escola_destino_id' => $destino->id, 'motivo' => 'Mudança de residência'])
            ->assertCreated()->assertJsonPath('data.estado', 'pedida')->json('data.id');
        $this->actingAs($chefe)->postJson('/api/v1/transferencias', ['aluno_id' => $this->aluno->id, 'escola_destino_id' => $destino->id])->assertUnprocessable();

        [$turma, $directorDestino] = app(ContextoEscola::class)->executarEm($destino, fn () => [
            Turma::factory()->create(['ano_lectivo_id' => AnoLectivo::factory()->activo()->create(['ano' => 2026])->id, 'classe' => 10]),
            User::factory()->comPerfil('director_escola')->create(['entidade_id' => $destino->id]),
        ]);

        $this->actingAs($directorDestino)->getJson('/api/v1/transferencias?sentido=recebidas')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($directorDestino)->get("/api/v1/transferencias/{$id}/guia")->assertOk()->assertSee('GUIA DE TRANSFERÊNCIA', false);
        $this->actingAs($chefe)->postJson("/api/v1/transferencias/{$id}/aceitar", ['turma_id' => $turma->id])->assertForbidden();

        $this->actingAs($directorDestino)->postJson("/api/v1/transferencias/{$id}/aceitar", ['turma_id' => $turma->id])->assertOk()->assertJsonPath('data.estado', 'aceite');

        $this->assertSame($destino->id, $this->aluno->user->refresh()->entidade_id);
        $this->assertSame('transferida', Matricula::query()->withoutGlobalScopes()->where('aluno_id', $this->aluno->id)->value('estado')->value);
        $this->assertTrue(Matricula::query()->withoutGlobalScopes()->where('turma_id', $turma->id)->exists());
        $this->assertTrue(Comunicacao::query()->withoutGlobalScopes()->where('assunto', 'Transferência aceite')->exists());
    }
}
