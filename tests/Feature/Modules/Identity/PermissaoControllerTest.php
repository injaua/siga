<?php

namespace Tests\Feature\Modules\Identity;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissaoControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_a_permission_that_profiles_of_its_levels_can_receive(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->postJson('/api/v1/permissoes', [
            'nome' => 'Gerir transporte escolar',
            'modulo' => 'administrativo',
            'niveis' => ['escola'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.chave', 'administrativo.gerir_transporte_escolar')
            ->assertJsonPath('data.sistema', false);

        $this->assertTrue(Perfil::doSistema(Perfil::ADMINISTRADOR)->permissoes()->where('chave', 'administrativo.gerir_transporte_escolar')->exists());

        $this->postJson('/api/v1/perfis', [
            'nome' => 'Responsável pelo Transporte',
            'nivel' => 'escola',
            'permissoes' => ['administrativo.gerir_transporte_escolar'],
        ])->assertCreated();

        $this->postJson('/api/v1/perfis', [
            'nome' => 'Transporte da Rede',
            'nivel' => 'rede',
            'permissoes' => ['administrativo.gerir_transporte_escolar'],
        ])->assertUnprocessable()->assertJsonValidationErrors('permissoes');
    }

    public function test_system_permissions_can_be_renamed_but_not_restructured_or_deleted(): void
    {
        $permissao = Permissao::query()->where('chave', 'alunos.ver')->firstOrFail();
        $this->actingAs(User::factory()->admin()->create());

        $this->putJson("/api/v1/permissoes/{$permissao->id}", ['nome' => 'Ver alunos', 'niveis' => ['escola']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('niveis');

        $this->putJson("/api/v1/permissoes/{$permissao->id}", ['nome' => 'Ver alunos', 'descricao' => 'Lista e fichas'])
            ->assertOk()
            ->assertJsonPath('data.nome', 'Ver alunos')
            ->assertJsonPath('data.chave', 'alunos.ver');

        $this->deleteJson("/api/v1/permissoes/{$permissao->id}")->assertUnprocessable();
    }

    public function test_custom_permissions_can_be_deleted(): void
    {
        $permissao = Permissao::query()->create(['chave' => 'personalizadas.x', 'nome' => 'X', 'modulo' => 'personalizadas', 'niveis' => ['escola'], 'sistema' => false]);

        $this->actingAs(User::factory()->admin()->create())
            ->deleteJson("/api/v1/permissoes/{$permissao->id}")
            ->assertNoContent();

        $this->assertModelMissing($permissao);
    }

    public function test_only_the_platform_manages_the_permission_catalogue(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->postJson('/api/v1/permissoes', ['nome' => 'X', 'modulo' => 'administrativo', 'niveis' => ['escola']])->assertForbidden();
    }
}
