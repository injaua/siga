<?php

namespace Tests\Feature\Modules\Documents;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_documents_are_visible_according_to_how_they_are_shared(): void
    {
        Storage::fake();
        $autor = User::factory()->comPerfil('director_escola')->create();
        $professor = User::factory()->comPerfil('professor')->create();
        $aluno = User::factory()->comPerfil('aluno')->create();
        $this->actingAs($autor);

        $carregar = fn (string $titulo, string $visibilidade, array $extra = []) => $this->post('/api/v1/documentos', [
            'titulo' => $titulo, 'visibilidade' => $visibilidade, 'ficheiro' => UploadedFile::fake()->create('doc.pdf', 20, 'application/pdf'), ...$extra,
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        $privado = $carregar('Privado', 'privado');
        $carregar('Para todos', 'escola');
        $carregar('Para professores', 'seleccionados', ['perfis' => [Perfil::doSistema('professor')->id]]);

        $titulos = fn (User $user) => collect($this->actingAs($user)->getJson('/api/v1/documentos')->assertOk()->json('data'))->pluck('titulo')->sort()->values()->all();

        $this->assertSame(['Para professores', 'Para todos', 'Privado'], $titulos($autor));
        $this->assertSame(['Para professores', 'Para todos'], $titulos($professor));
        $this->assertSame(['Para todos'], $titulos($aluno));

        $this->actingAs($aluno)->get("/api/v1/documentos/{$privado}/ficheiro")->assertNotFound();
        $this->actingAs($professor)->deleteJson("/api/v1/documentos/{$privado}")->assertForbidden();
    }

    public function test_large_files_are_sent_in_parts_and_saved_as_a_document(): void
    {
        Storage::fake();
        $this->actingAs(User::factory()->comPerfil('director_escola')->create());
        $conteudo = '%PDF-1.4 '.str_repeat('x', 2 * 1024 * 1024 + 500);

        $id = $this->postJson('/api/v1/carregamentos', ['nome' => 'programa.pdf', 'tamanho' => strlen($conteudo), 'tipo' => 'application/pdf'])
            ->assertCreated()
            ->json('data.id');

        foreach (str_split($conteudo, 1024 * 1024) as $indice => $parte) {
            $this->post("/api/v1/carregamentos/{$id}", ['indice' => $indice, 'parte' => UploadedFile::fake()->createWithContent('parte', $parte)], ['Accept' => 'application/json'])
                ->assertOk();
        }

        $this->post("/api/v1/carregamentos/{$id}", ['indice' => 0, 'parte' => UploadedFile::fake()->createWithContent('parte', 'a')], ['Accept' => 'application/json'])
            ->assertUnprocessable();

        $documento = $this->postJson('/api/v1/documentos', ['titulo' => 'Programa', 'visibilidade' => 'privado', 'ficheiro_carregamento' => $id])
            ->assertCreated()
            ->assertJsonPath('data.nome_original', 'programa.pdf')
            ->assertJsonPath('data.tamanho', strlen($conteudo))
            ->json('data.id');

        $this->assertSame(strlen($conteudo), strlen($this->get("/api/v1/documentos/{$documento}/ficheiro")->streamedContent()));

        // O carregamento é de quem o iniciou.
        $outro = $this->postJson('/api/v1/carregamentos', ['nome' => 'a.pdf', 'tamanho' => 3])->json('data.id');
        $this->actingAs(User::factory()->comPerfil('professor')->create())
            ->post("/api/v1/carregamentos/{$outro}", ['indice' => 0, 'parte' => UploadedFile::fake()->createWithContent('parte', 'abc')], ['Accept' => 'application/json'])
            ->assertUnprocessable();
    }

    public function test_users_organise_their_documents_in_folders(): void
    {
        Storage::fake();
        $this->actingAs(User::factory()->comPerfil('director_escola')->create());

        $pasta = $this->postJson('/api/v1/documentos/pastas', ['nome' => 'Planificações'])->assertCreated()->json('data.id');
        $sub = $this->postJson('/api/v1/documentos/pastas', ['nome' => '2026', 'pasta_pai_id' => $pasta])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/documentos/pastas', ['nome' => '2026', 'pasta_pai_id' => $pasta])->assertUnprocessable()->assertJsonValidationErrors('nome');
        $this->putJson("/api/v1/documentos/pastas/{$pasta}", ['nome' => 'Planificações', 'pasta_pai_id' => $sub])->assertUnprocessable();

        $documento = $this->post('/api/v1/documentos', [
            'titulo' => 'Plano', 'visibilidade' => 'privado', 'pasta_id' => $sub, 'ficheiro' => UploadedFile::fake()->create('plano.pdf', 10, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        $this->getJson('/api/v1/documentos?vista=meus')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('pastas.0.nome', 'Planificações');
        $this->getJson("/api/v1/documentos?vista=meus&pasta_id={$sub}")
            ->assertOk()
            ->assertJsonPath('data.0.id', $documento)
            ->assertJsonPath('caminho.1.nome', '2026');

        $this->deleteJson("/api/v1/documentos/pastas/{$sub}")->assertUnprocessable();
        $this->postJson("/api/v1/documentos/{$documento}/mover", ['pasta_id' => null])->assertOk();
        $this->deleteJson("/api/v1/documentos/pastas/{$sub}")->assertNoContent();
    }

    public function test_documents_are_sent_to_people_and_profiles_and_received_in_the_inbox(): void
    {
        Storage::fake();
        $autor = User::factory()->comPerfil('director_escola')->create();
        $professor = User::factory()->comPerfil('professor')->create();
        User::factory()->comPerfil('professor')->create();
        $secretaria = User::factory()->comPerfil('chefe_secretaria')->create();
        $this->actingAs($autor);
        $documento = $this->post('/api/v1/documentos', [
            'titulo' => 'Convocatória', 'visibilidade' => 'privado', 'ficheiro' => UploadedFile::fake()->create('convocatoria.pdf', 10, 'application/pdf'),
        ], ['Accept' => 'application/json'])->json('data.id');

        $this->postJson("/api/v1/documentos/{$documento}/enviar", [])->assertUnprocessable();
        $this->postJson("/api/v1/documentos/{$documento}/enviar", [
            'perfis' => [Perfil::doSistema('professor')->id], 'utilizadores' => [$secretaria->id], 'mensagem' => 'Para a reunião de sexta.',
        ])->assertOk()->assertJsonPath('data.enviados', 3);

        $this->actingAs($professor)->getJson('/api/v1/documentos/caixa/recebidos')
            ->assertOk()
            ->assertJsonPath('recebidos_por_ler', 1)
            ->assertJsonPath('data.0.mensagem', 'Para a reunião de sexta.')
            ->assertJsonPath('data.0.remetente.id', $autor->id);
        $this->get("/api/v1/documentos/{$documento}/ficheiro")->assertOk();
        $this->getJson('/api/v1/documentos/caixa/recebidos')->assertJsonPath('recebidos_por_ler', 0);

        $this->actingAs($autor)->getJson('/api/v1/documentos/caixa/enviados')->assertOk()->assertJsonCount(3, 'data');
        $this->actingAs(User::factory()->comPerfil('aluno')->create())->get("/api/v1/documentos/{$documento}/ficheiro")->assertNotFound();
    }
}
