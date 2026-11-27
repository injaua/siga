<?php

namespace Tests\Feature\Modules\IndividualRecords;

use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\Identity\Models\User;
use App\Modules\IndividualRecords\Models\DocumentoProcessoIndividual;
use App\Modules\Students\Models\Aluno;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Processos individuais: pasta por tipo de pessoa, subpasta por pessoa e documentos carregados.
 */
class ProcessoIndividualTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_type_lists_one_folder_per_person_with_the_number_of_documents(): void
    {
        $this->actingAs(User::factory()->comPerfil('chefe_secretaria')->create());
        $ana = Aluno::factory()->create(['user_id' => User::factory()->create(['name' => 'Ana Cossa'])->id]);
        Aluno::factory()->create(['user_id' => User::factory()->create(['name' => 'Bruno Mondlane'])->id]);
        Storage::fake();
        $this->post("/api/v1/processos-individuais/alunos/{$ana->id}/documentos", ['ficheiro' => UploadedFile::fake()->create('cedula.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertCreated();
        Professor::factory()->create(['user_id' => User::factory()->create(['name' => 'Carlos Tembe'])->id]);
        Funcionario::factory()->create(['nome' => 'Dina Macuácua']);

        $this->getJson('/api/v1/processos-individuais/alunos')->assertOk()
            ->assertJsonPath('data.0.nome', 'Ana Cossa')
            ->assertJsonPath('data.0.documentos_count', 1)
            ->assertJsonPath('data.0.pasta', "ana-cossa-{$ana->id}")
            ->assertJsonPath('data.1.nome', 'Bruno Mondlane')
            ->assertJsonPath('data.1.documentos_count', 0);
        $this->getJson('/api/v1/processos-individuais/alunos?q=Bruno')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/processos-individuais/professores')->assertOk()->assertJsonPath('data.0.nome', 'Carlos Tembe');
        $this->getJson('/api/v1/processos-individuais/funcionarios')->assertOk()->assertJsonPath('data.0.nome', 'Dina Macuácua');
        $this->getJson('/api/v1/processos-individuais/outros')->assertNotFound();
    }

    public function test_documents_are_uploaded_into_the_persons_folder_downloaded_and_deleted(): void
    {
        Storage::fake();
        $this->actingAs(User::factory()->comPerfil('chefe_secretaria')->create());
        $funcionario = Funcionario::factory()->create(['nome' => 'Dina Macuácua']);

        $carregar = fn (UploadedFile $ficheiro) => $this->post("/api/v1/processos-individuais/funcionarios/{$funcionario->id}/documentos", [
            'ficheiro' => $ficheiro, 'categoria' => 'Identificação',
        ], ['Accept' => 'application/json']);
        $carregar(UploadedFile::fake()->create('bi.pdf', 30, 'application/pdf'))->assertCreated()->assertJsonPath('data.0.titulo', 'bi');
        $carregar(UploadedFile::fake()->create('foto.jpg', 20, 'image/jpeg'))->assertCreated();
        $carregar(UploadedFile::fake()->create('script.php', 1, 'text/x-php'))->assertUnprocessable()->assertJsonValidationErrors('ficheiro');

        $pasta = $this->getJson("/api/v1/processos-individuais/funcionarios/{$funcionario->id}")->assertOk()
            ->assertJsonPath('data.nome', 'Dina Macuácua')
            ->assertJsonCount(2, 'data.documentos')
            ->json('data');

        $this->assertStringEndsWith("/funcionarios/dina-macuacua-{$funcionario->id}", $pasta['pasta']);
        $documento = DocumentoProcessoIndividual::query()->where('titulo', 'bi')->firstOrFail();
        $this->assertStringStartsWith($pasta['pasta'].'/', $documento->ficheiro_path);
        Storage::assertExists($documento->ficheiro_path);

        $this->get("/api/v1/processos-individuais/documentos/{$documento->id}/ficheiro")->assertOk()->assertDownload('bi.pdf');
        $this->deleteJson("/api/v1/processos-individuais/documentos/{$documento->id}")->assertNoContent();
        Storage::assertMissing($documento->ficheiro_path);
    }

    public function test_only_profiles_with_access_see_or_change_individual_records(): void
    {
        Storage::fake();
        $aluno = Aluno::factory()->create();

        $this->actingAs(User::factory()->comPerfil('professor')->create())
            ->getJson('/api/v1/processos-individuais/alunos')->assertForbidden();

        $this->actingAs(User::factory()->comPerfil('director_escola')->create());
        $this->getJson("/api/v1/processos-individuais/alunos/{$aluno->id}")->assertOk();
        $this->post("/api/v1/processos-individuais/alunos/{$aluno->id}/documentos", ['ficheiro' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertForbidden();
    }
}
