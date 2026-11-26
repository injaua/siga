<?php

namespace Tests\Feature\Modules\Operacoes;

use App\Modules\Cafeteria\Models\Ementa;
use App\Modules\Gallery\Models\Album;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Tasks\Models\TarefaInterna;
use App\Modules\Transport\Models\Rota;
use App\Modules\Transport\Models\Viatura;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

/**
 * Transporte, galeria, tarefas da equipa, actividades, refeitório e calendário escolar.
 */
class ServicosEscolaresTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    public function test_the_requested_profiles_exist_with_their_permissions(): void
    {
        $this->assertTrue(Perfil::doSistema('recepcionista')->permissoes()->where('chave', 'portaria.gerir')->exists());
        $this->assertTrue(Perfil::doSistema('contabilista')->permissoes()->where('chave', 'contabilidade.gerir')->exists());
        $this->assertTrue(Perfil::doSistema('bibliotecario')->permissoes()->where('chave', 'biblioteca.gerir')->exists());
        $this->assertTrue(Perfil::doSistema('aluno')->permissoes()->where('chave', 'refeitorio.ver')->exists());
    }

    public function test_transport_routes_respect_the_vehicle_capacity_and_students_see_their_route(): void
    {
        $this->criarCenario();
        $outro = $this->criarOutraTurma()['aluno'];
        $rota = Rota::factory()->create(['viatura_id' => Viatura::factory()->create(['lotacao' => 1])->id]);
        $this->actingAs(User::factory()->comPerfil('responsavel_transporte')->create());

        $this->postJson('/api/v1/transporte/inscricoes', ['rota_id' => $rota->id, 'aluno_id' => $this->aluno->id, 'paragem' => 'Mercado'])->assertCreated();
        $this->postJson('/api/v1/transporte/inscricoes', ['rota_id' => $rota->id, 'aluno_id' => $outro->id])->assertUnprocessable()->assertJsonValidationErrors('rota_id');
        $this->postJson('/api/v1/transporte/inscricoes', ['rota_id' => Rota::factory()->create()->id, 'aluno_id' => $this->aluno->id])->assertUnprocessable()->assertJsonValidationErrors('aluno_id');

        $this->actingAs($this->aluno->user)->getJson('/api/v1/transporte/meu')->assertOk()->assertJsonPath('data.paragem', 'Mercado');
    }

    public function test_gallery_albums_are_seen_only_when_published_for_the_users_audience(): void
    {
        Storage::fake();
        $this->actingAs(User::factory()->comPerfil('coordenador_actividades')->create());
        $id = $this->postJson('/api/v1/galeria/albuns', ['titulo' => 'Feira de Ciências', 'publico' => 'encarregados'])->assertCreated()->json('data.id');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $this->post("/api/v1/galeria/albuns/{$id}/fotos", ['fotos' => [UploadedFile::fake()->createWithContent('a.png', $png)]], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.carregadas', 1);

        $encarregado = User::factory()->comPerfil('encarregado')->create();
        $this->actingAs($encarregado)->getJson('/api/v1/galeria')->assertJsonCount(0, 'data');

        Album::query()->whereKey($id)->update(['publicado' => true]);
        $foto = $this->getJson("/api/v1/galeria/albuns/{$id}")->assertOk()->json('data.fotos.0.id');
        $this->get("/api/v1/galeria/fotos/{$foto}")->assertOk();
        $this->actingAs(User::factory()->comPerfil('aluno')->create())->getJson("/api/v1/galeria/albuns/{$id}")->assertNotFound();
    }

    public function test_team_tasks_are_assigned_by_managers_and_updated_by_the_assignee(): void
    {
        $gestor = User::factory()->comPerfil('chefe_secretaria')->create();
        $funcionario = User::factory()->comPerfil('funcionario_secretaria')->create();
        $this->actingAs($gestor);

        $id = $this->postJson('/api/v1/tarefas-equipa', ['titulo' => 'Organizar o arquivo', 'responsavel_id' => $funcionario->id, 'prioridade' => 'alta'])->assertCreated()->json('data.id');

        $this->actingAs($funcionario)->getJson('/api/v1/tarefas-equipa')->assertJsonCount(1, 'data');
        $this->putJson("/api/v1/tarefas-equipa/{$id}", ['estado' => 'concluida'])->assertOk()->assertJsonPath('data.estado', 'concluida');
        $this->deleteJson("/api/v1/tarefas-equipa/{$id}")->assertForbidden();
        $this->assertNotNull(TarefaInterna::query()->find($id)->concluida_em);

        // Sem permissão para gerir, as tarefas criadas são sempre do próprio.
        $this->postJson('/api/v1/tarefas-equipa', ['titulo' => 'Pessoal', 'responsavel_id' => $gestor->id, 'prioridade' => 'normal'])->assertCreated()->assertJsonPath('data.responsavel_id', $funcionario->id);
    }

    public function test_activities_enrol_whole_classes_and_the_cafeteria_serves_each_person_once(): void
    {
        $this->criarCenario();
        $this->actingAs(User::factory()->comPerfil('coordenador_actividades')->create());

        $id = $this->postJson('/api/v1/actividades', ['titulo' => 'Visita ao Museu', 'tipo' => 'visita_estudo', 'inicio' => now()->addWeek()->toDateTimeString(), 'estado' => 'planeada'])->assertCreated()->json('data.id');
        $this->putJson("/api/v1/actividades/{$id}/participantes", ['turmas' => [$this->turmaDisciplina->turma_id]])->assertOk()->assertJsonPath('data.participantes_count', 1);

        $ementa = Ementa::factory()->create();
        $this->actingAs(User::factory()->comPerfil('responsavel_cantina')->create());
        $this->postJson("/api/v1/refeitorio/ementas/{$ementa->id}/servidas", ['numero_matricula' => $this->aluno->numero_matricula])->assertCreated();
        $this->postJson("/api/v1/refeitorio/ementas/{$ementa->id}/servidas", ['numero_matricula' => $this->aluno->numero_matricula])->assertUnprocessable();
        $this->getJson('/api/v1/refeitorio/semana')->assertOk()->assertJsonPath('data.0.servidas_count', 1);

        $this->actingAs($this->aluno->user)->getJson('/api/v1/refeitorio/semana')->assertOk();
        $this->postJson("/api/v1/refeitorio/ementas/{$ementa->id}/servidas", ['numero_matricula' => '1'])->assertForbidden();
    }

    public function test_the_school_calendar_is_defined_by_the_direction_and_seen_by_everyone(): void
    {
        $this->criarCenario();
        $ano = $this->turmaDisciplina->turma->ano_lectivo_id;
        $this->actingAs(User::factory()->comPerfil('director_adjunto_pedagogico')->create());

        $this->postJson('/api/v1/calendario', ['ano_lectivo_id' => $ano, 'tipo' => 'trimestre', 'nome' => '1.º trimestre', 'inicio' => '2026-02-02', 'fim' => '2026-05-08'])->assertCreated();
        $this->postJson('/api/v1/calendario', ['ano_lectivo_id' => $ano, 'tipo' => 'feriado', 'nome' => 'Dia dos Heróis', 'inicio' => '2026-02-03', 'fim' => '2026-02-02'])
            ->assertUnprocessable()->assertJsonValidationErrors('fim');

        $this->actingAs($this->aluno->user)->getJson('/api/v1/calendario?todos=1')->assertOk()->assertJsonCount(1, 'data');
        $this->postJson('/api/v1/calendario', ['ano_lectivo_id' => $ano, 'tipo' => 'feriado', 'nome' => 'X', 'inicio' => '2026-02-03', 'fim' => '2026-02-03'])->assertForbidden();
        $this->assertNotNull(Entidade::query()->first());
    }
}
