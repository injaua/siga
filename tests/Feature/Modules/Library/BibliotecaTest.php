<?php

namespace Tests\Feature\Modules\Library;

use App\Modules\Identity\Models\User;
use App\Modules\Library\Models\Emprestimo;
use App\Modules\Library\Models\Livro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BibliotecaTest extends TestCase
{
    use RefreshDatabase;

    public function test_loans_respect_available_copies_reservations_and_overdue_loans(): void
    {
        $livro = Livro::factory()->create(['exemplares' => 1]);
        $leitor = User::factory()->comPerfil('aluno')->create();
        $outro = User::factory()->comPerfil('aluno')->create();
        $this->actingAs(User::factory()->comPerfil('bibliotecario')->create());

        $id = $this->postJson('/api/v1/biblioteca/emprestimos', ['livro_id' => $livro->id, 'user_id' => $leitor->id])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/biblioteca/emprestimos', ['livro_id' => $livro->id, 'user_id' => $outro->id])->assertUnprocessable();

        $this->actingAs($outro)->postJson("/api/v1/biblioteca/livros/{$livro->id}/reservas")->assertCreated();

        $this->actingAs(User::factory()->comPerfil('bibliotecario')->create());
        $this->postJson("/api/v1/biblioteca/emprestimos/{$id}/devolucao")->assertOk();
        // O exemplar devolvido fica para quem o reservou.
        $this->postJson('/api/v1/biblioteca/emprestimos', ['livro_id' => $livro->id, 'user_id' => $leitor->id])->assertUnprocessable();
        $this->postJson('/api/v1/biblioteca/emprestimos', ['livro_id' => $livro->id, 'user_id' => $outro->id])->assertCreated();

        Emprestimo::query()->where('user_id', $outro->id)->update(['devolver_ate' => today()->subDay()]);
        $this->postJson('/api/v1/biblioteca/emprestimos', ['livro_id' => Livro::factory()->create()->id, 'user_id' => $outro->id])
            ->assertUnprocessable()->assertJsonValidationErrors('user_id');
    }

    public function test_readers_browse_the_catalogue_but_cannot_lend(): void
    {
        Livro::factory()->create(['titulo' => 'Os Lusíadas', 'exemplares' => 3]);
        $this->actingAs(User::factory()->comPerfil('aluno')->create());

        $this->getJson('/api/v1/biblioteca/livros?q=Lus')->assertOk()->assertJsonPath('data.0.disponiveis', 3);
        $this->getJson('/api/v1/biblioteca/meus')->assertOk();
        $this->getJson('/api/v1/biblioteca/emprestimos')->assertForbidden();
    }
}
