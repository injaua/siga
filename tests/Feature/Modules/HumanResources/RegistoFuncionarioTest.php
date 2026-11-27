<?php

namespace Tests\Feature\Modules\HumanResources;

use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * A secretaria regista funcionários e escolhe o perfil de acesso de cada um.
 */
class RegistoFuncionarioTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function ficha(array $extra = []): array
    {
        return ['nome' => 'Marta Sitoe', 'email' => 'marta@escola.test', 'cargo' => 'Escriturária', 'tipo_vinculo' => 'efectivo', 'data_admissao' => '2026-02-01', 'salario_base' => 15000, 'estado' => 'activo', ...$extra];
    }

    public function test_the_secretary_creates_an_employee_with_the_chosen_access_profile(): void
    {
        $this->actingAs(User::factory()->comPerfil('chefe_secretaria')->create());
        $perfil = Perfil::doSistema('funcionario_secretaria');

        $this->getJson('/api/v1/rh/funcionarios/perfis')->assertOk()->assertJsonFragment(['value' => $perfil->id]);

        $id = $this->postJson('/api/v1/rh/funcionarios', $this->ficha(['perfil_id' => $perfil->id, 'password' => 'segredo123']))
            ->assertCreated()
            ->assertJsonPath('data.user.perfis.0.id', $perfil->id)
            ->json('data.id');

        $user = Funcionario::query()->findOrFail($id)->user;
        $this->assertSame('marta@escola.test', $user->email);
        $this->assertTrue(Hash::check('segredo123', $user->password));
        $this->assertTrue($user->temPermissao('alunos.gerir'));
    }

    public function test_an_account_needs_email_and_password_and_employees_without_profile_have_no_account(): void
    {
        $this->actingAs(User::factory()->comPerfil('chefe_secretaria')->create());
        $perfil = Perfil::doSistema('funcionario_secretaria');

        $this->postJson('/api/v1/rh/funcionarios', $this->ficha(['email' => null, 'perfil_id' => $perfil->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->postJson('/api/v1/rh/funcionarios', $this->ficha())->assertCreated()->assertJsonPath('data.user_id', null);
    }

    public function test_the_secretary_cannot_grant_access_management_or_profiles_with_their_own_record(): void
    {
        $this->actingAs(User::factory()->comPerfil('chefe_secretaria')->create());
        $opcoes = collect($this->getJson('/api/v1/rh/funcionarios/perfis')->assertOk()->json('data'))->pluck('value');

        foreach (['escola_admin', 'admin_ti', 'professor', 'aluno', 'chefe_turma', 'encarregado'] as $slug) {
            $perfil = Perfil::doSistema($slug);
            $this->assertNotContains($perfil->id, $opcoes, $slug);
            $this->postJson('/api/v1/rh/funcionarios', $this->ficha(['perfil_id' => $perfil->id, 'password' => 'segredo123']))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('perfil_id');
        }
    }

    public function test_choosing_a_profile_when_editing_creates_the_account_or_changes_its_profile(): void
    {
        $this->actingAs(User::factory()->comPerfil('chefe_secretaria')->create());
        $funcionario = Funcionario::factory()->create(['email' => 'joao@escola.test']);
        $secretaria = Perfil::doSistema('funcionario_secretaria');
        $arquivo = Perfil::doSistema('responsavel_arquivo');

        $this->putJson("/api/v1/rh/funcionarios/{$funcionario->id}", [...$this->ficha(['email' => 'joao@escola.test']), 'perfil_id' => $secretaria->id, 'password' => 'segredo123'])
            ->assertOk()
            ->assertJsonPath('data.user.perfis.0.id', $secretaria->id);

        $this->putJson("/api/v1/rh/funcionarios/{$funcionario->id}", [...$this->ficha(['email' => 'joao@escola.test']), 'perfil_id' => $arquivo->id])
            ->assertOk()
            ->assertJsonPath('data.user.perfis.0.id', $arquivo->id);

        $this->assertSame(1, User::query()->where('email', 'joao@escola.test')->count());
    }
}
