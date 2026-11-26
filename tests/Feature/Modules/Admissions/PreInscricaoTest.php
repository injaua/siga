<?php

namespace Tests\Feature\Modules\Admissions;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Turma;
use App\Modules\Admissions\Models\PreInscricao;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Schools\Support\ContextoEscola;
use Database\Factories\EntidadeFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pré-inscrição online: página pública, acompanhamento, vagas e lista de espera, e matrícula.
 */
class PreInscricaoTest extends TestCase
{
    use RefreshDatabase;

    private string $codigoEscola;

    protected function setUp(): void
    {
        parent::setUp();
        $escola = EntidadeFactory::escolaPadrao();
        $escola->update(['codigo' => 'ESG-01']);
        $this->codigoEscola = 'ESG-01';
    }

    /**
     * @param  array<string, string>  $valores
     */
    private function configurar(array $valores): void
    {
        app(ContextoEscola::class)->executarEm(EntidadeFactory::escolaPadrao(), function () use ($valores) {
            foreach ($valores as $chave => $valor) {
                Configuracao::query()->updateOrCreate(['chave' => $chave], ['valor' => $valor]);
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function candidato(string $nome = 'Ana Cossa'): array
    {
        return ['nome' => $nome, 'data_nascimento' => '2013-02-10', 'sexo' => 'F', 'classe' => 8, 'encarregado_nome' => 'Rita Cossa', 'encarregado_contacto' => '841234567'];
    }

    public function test_candidates_apply_online_only_when_the_school_opens_applications(): void
    {
        Storage::fake();
        $this->getJson("/api/v1/publico/inscricoes/{$this->codigoEscola}")->assertOk()->assertJsonPath('data.abertas', false);
        $this->postJson("/api/v1/publico/inscricoes/{$this->codigoEscola}", $this->candidato())->assertUnprocessable();

        $this->configurar(['inscricoes_abertas' => '1', 'inscricoes_classes' => '8,9']);
        $this->postJson("/api/v1/publico/inscricoes/{$this->codigoEscola}", [...$this->candidato(), 'classe' => 11])->assertUnprocessable()->assertJsonValidationErrors('classe');

        $resposta = $this->post("/api/v1/publico/inscricoes/{$this->codigoEscola}", [...$this->candidato(), 'documentos' => [UploadedFile::fake()->create('cedula.pdf', 50, 'application/pdf')]], ['Accept' => 'application/json'])
            ->assertCreated()->json('data');

        $this->getJson("/api/v1/publico/pre-inscricoes/{$resposta['codigo']}")->assertOk()->assertJsonPath('data.estado', 'submetida')->assertJsonPath('data.nome', 'Ana Cossa');
        $this->assertSame(1, PreInscricao::query()->withoutGlobalScopes()->first()->documentos()->count());
        $this->postJson("/api/v1/publico/inscricoes/{$this->codigoEscola}", $this->candidato())->assertUnprocessable();
    }

    public function test_admissions_respect_the_places_and_admitted_candidates_are_enrolled(): void
    {
        $this->configurar(['inscricoes_abertas' => '1', 'inscricoes_vagas' => '8:1']);
        $primeiro = $this->postJson("/api/v1/publico/inscricoes/{$this->codigoEscola}", $this->candidato())->json('data.codigo');
        $segundo = $this->postJson("/api/v1/publico/inscricoes/{$this->codigoEscola}", $this->candidato('Bento Mabunda'))->json('data.codigo');

        $chefe = User::factory()->comPerfil('chefe_secretaria')->create();
        [$a, $b] = PreInscricao::query()->withoutGlobalScopes()->orderBy('id')->get();

        $this->actingAs($chefe)->putJson("/api/v1/pre-inscricoes/{$a->id}", ['estado' => 'admitida'])->assertOk()->assertJsonPath('data.estado', 'admitida');
        $this->actingAs($chefe)->putJson("/api/v1/pre-inscricoes/{$b->id}", ['estado' => 'admitida'])->assertOk()->assertJsonPath('data.estado', 'lista_espera');
        $this->getJson("/api/v1/publico/pre-inscricoes/{$segundo}")->assertJsonPath('data.posicao_lista_espera', 1);

        $turma = Turma::factory()->create(['ano_lectivo_id' => AnoLectivo::factory()->activo()->create()->id, 'classe' => 8]);
        $this->actingAs($chefe)->postJson("/api/v1/pre-inscricoes/{$a->id}/matricular", ['turma_id' => $turma->id])->assertOk()->assertJsonPath('data.estado', 'matriculada');
        $this->actingAs($chefe)->postJson("/api/v1/pre-inscricoes/{$b->id}/matricular", ['turma_id' => $turma->id])->assertUnprocessable();

        $a = PreInscricao::query()->withoutGlobalScopes()->with(['aluno' => fn ($q) => $q->withoutGlobalScopes()->with(['user', 'matriculaActual'])])->find($a->id);
        $this->assertSame('Ana Cossa', $a->aluno->user->name);
        $this->assertSame($turma->id, $a->aluno->matriculaActual->turma_id);
        $this->getJson("/api/v1/publico/pre-inscricoes/{$primeiro}")->assertJsonPath('data.estado', 'matriculada');

        $this->actingAs(User::factory()->comPerfil('professor')->create())->getJson('/api/v1/pre-inscricoes')->assertForbidden();
    }
}
