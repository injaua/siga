<?php

namespace Tests\Feature\Modules\Teachers;

use App\Modules\Academic\Models\Disciplina;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * No registo do professor escolhem-se as disciplinas que lecciona, entre as da escola.
 */
class ProfessorDisciplinasTest extends TestCase
{
    use RefreshDatabase;

    public function test_teachers_are_registered_with_one_or_more_of_the_schools_subjects(): void
    {
        $this->actingAs(User::factory()->comPerfil('chefe_secretaria')->create());
        $matematica = Disciplina::factory()->create(['nome' => 'Matemática']);
        $fisica = Disciplina::factory()->create(['nome' => 'Física']);
        $dados = ['name' => 'Rui Nhantumbo', 'email' => 'rui@escola.test', 'password' => 'segredo123'];

        $this->postJson('/api/v1/professores', $dados)->assertUnprocessable()->assertJsonValidationErrors('disciplinas');

        $id = $this->postJson('/api/v1/professores', [...$dados, 'disciplinas' => [$matematica->id, $fisica->id]])
            ->assertCreated()
            ->assertJsonPath('data.especialidade', 'Física, Matemática')
            ->assertJsonCount(2, 'data.disciplinas')
            ->json('data.id');

        $this->putJson("/api/v1/professores/{$id}", [...$dados, 'disciplinas' => [$fisica->id]])
            ->assertOk()
            ->assertJsonPath('data.disciplinas.0.nome', 'Física')
            ->assertJsonPath('data.especialidade', 'Física');

        $this->getJson('/api/v1/professores?q=Física')->assertOk()->assertJsonPath('data.0.disciplinas.0.id', $fisica->id);
        $this->assertSame([$fisica->id], Professor::query()->findOrFail($id)->disciplinas()->pluck('disciplinas.id')->all());
    }

    public function test_subjects_of_another_school_are_refused(): void
    {
        $this->actingAs(User::factory()->comPerfil('chefe_secretaria')->create());
        $outraEscola = Entidade::factory()->create();
        $alheia = Disciplina::factory()->create(['escola_id' => $outraEscola->id]);

        $this->postJson('/api/v1/professores', ['name' => 'Rui', 'email' => 'rui@escola.test', 'password' => 'segredo123', 'disciplinas' => [$alheia->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('disciplinas.0');
    }
}
