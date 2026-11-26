<?php

namespace Tests\Feature\Modules\Identity;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\CatalogoAcessos;
use App\Modules\Organizations\Models\Entidade;
use Database\Seeders\AcessosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerfilControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_admin_creates_a_custom_profile_with_permissions_of_its_level(): void
    {
        $admin = User::factory()->adminEscola()->create();
        $this->actingAs($admin);

        $this->postJson('/api/v1/perfis', [
            'nome' => 'Técnico de Estatística',
            'nivel' => 'escola',
            'grupo' => 'Secretaria',
            'permissoes' => ['alunos.ver', 'relatorios.pedagogicos'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'tecnico_de_estatistica')
            ->assertJsonPath('data.grupo', 'Secretaria')
            ->assertJsonPath('data.entidade_id', $admin->entidade_id)
            ->assertJsonPath('data.sistema', false)
            ->assertJsonPath('data.permissoes', ['alunos.ver', 'relatorios.pedagogicos']);

        $this->postJson('/api/v1/perfis', ['nome' => 'Inválido', 'nivel' => 'escola', 'permissoes' => ['supervisao.registar']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('permissoes');

        $this->postJson('/api/v1/perfis', ['nome' => 'Rede', 'nivel' => 'rede', 'permissoes' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nivel');
    }

    public function test_admin_edits_system_profiles_and_can_restore_their_defaults(): void
    {
        $perfil = Perfil::doSistema('professor');

        $this->actingAs(User::factory()->adminEscola()->create())
            ->putJson("/api/v1/perfis/{$perfil->id}", ['nome' => 'Professor', 'permissoes' => []])
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->putJson("/api/v1/perfis/{$perfil->id}", ['nome' => 'Docente', 'descricao' => 'Lecciona', 'permissoes' => ['aulas.leccionar']])
            ->assertOk()
            ->assertJsonPath('data.nome', 'Docente')
            ->assertJsonPath('data.permissoes', ['aulas.leccionar']);

        $this->deleteJson("/api/v1/perfis/{$perfil->id}")->assertForbidden();

        $padrao = CatalogoAcessos::permissoesPadrao('professor');

        $this->postJson("/api/v1/perfis/{$perfil->id}/repor")
            ->assertOk()
            ->assertJsonPath('data.nome', 'Professor');

        $this->assertEqualsCanonicalizing($padrao, $perfil->permissoes()->pluck('chave')->all());
    }

    public function test_reseeding_keeps_the_changes_made_to_system_profiles(): void
    {
        $perfil = Perfil::doSistema('professor');
        $perfil->update(['nome' => 'Docente']);
        $perfil->permissoes()->sync(Permissao::query()->where('chave', 'aulas.leccionar')->pluck('id'));

        $this->seed(AcessosSeeder::class);

        $this->assertSame('Docente', $perfil->refresh()->nome);
        $this->assertSame(['aulas.leccionar'], $perfil->permissoes()->pluck('chave')->all());
    }

    public function test_the_administrator_profile_always_has_every_platform_permission(): void
    {
        $perfil = Perfil::doSistema(Perfil::ADMINISTRADOR);

        $this->actingAs(User::factory()->admin()->create())
            ->putJson("/api/v1/perfis/{$perfil->id}", ['nome' => 'Admin', 'permissoes' => []])
            ->assertForbidden();

        $this->assertTrue($perfil->permissoes()->where('chave', 'perfis.sistema')->exists());
        $this->assertFalse($perfil->permissoes()->where('chave', 'notas.lancar')->exists());
    }

    public function test_a_network_profile_for_schools_is_assignable_in_its_schools(): void
    {
        $rede = Entidade::factory()->rede()->create();
        $escola = Entidade::factory()->naRede($rede)->create();
        $outraEscola = Entidade::factory()->create();
        $this->actingAs(User::factory()->comPerfil('rede_admin')->create(['entidade_id' => $rede->id]));

        $perfilId = $this->postJson('/api/v1/perfis', ['nome' => 'Gestor de Dados', 'nivel' => 'escola', 'permissoes' => ['alunos.ver']])
            ->assertCreated()
            ->json('data.id');

        $atribuiveis = collect($this->getJson("/api/v1/perfis?entidade_id={$escola->id}")->assertOk()->json('data'))->pluck('id');
        $this->assertContains($perfilId, $atribuiveis);
        $this->assertNotContains(Perfil::doSistema('rede_admin')->id, $atribuiveis);

        $this->getJson("/api/v1/perfis?entidade_id={$outraEscola->id}")->assertNotFound();
    }

    public function test_a_profile_in_use_cannot_be_deleted(): void
    {
        $admin = User::factory()->adminEscola()->create();
        $perfil = Perfil::factory()->create(['entidade_id' => $admin->entidade_id]);
        User::factory()->create()->perfis()->attach($perfil);

        $this->actingAs($admin)->deleteJson("/api/v1/perfis/{$perfil->id}")->assertUnprocessable();
    }

    public function test_lists_the_permission_catalogue_grouped_by_module(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());

        $modulos = collect($this->getJson('/api/v1/permissoes?nivel=escola')->assertOk()->json('data'));

        $this->assertContains('secretaria', $modulos->pluck('modulo'));
        $this->assertNotContains('supervisao.registar', $modulos->flatMap(fn (array $modulo) => array_column($modulo['permissoes'], 'chave')));
    }
}
