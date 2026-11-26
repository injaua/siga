<?php

namespace Tests\Feature\Modules\Identity;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Entidade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_admin_creates_a_user_with_profiles_and_extra_permissions(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());
        $perfil = Perfil::doSistema('director_adjunto_pedagogico');

        $this->postJson('/api/v1/users', [
            'name' => 'Marta Cossa',
            'email' => 'marta@siga.test',
            'password' => 'segredo123',
            'perfis' => [$perfil->id],
            'permissoes' => ['biblioteca.gerir'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.perfis.0.slug', 'director_adjunto_pedagogico')
            ->assertJsonPath('data.permissoes_directas', ['biblioteca.gerir']);

        $marta = User::query()->where('email', 'marta@siga.test')->firstOrFail();
        $this->assertTrue($marta->temPermissao('horarios.gerir'));
        $this->assertTrue($marta->temPermissao('biblioteca.gerir'));
        $this->assertFalse($marta->temPermissao('utilizadores.gerir'));
        $this->assertDatabaseHas('registos_auditoria', ['accao' => 'utilizador.criado', 'alvo_id' => $marta->id]);
    }

    public function test_rejects_profiles_and_permissions_from_another_level(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->postJson('/api/v1/users', [
            'name' => 'X', 'email' => 'x@siga.test', 'password' => 'segredo123',
            'perfis' => [Perfil::doSistema('rede_admin')->id],
            'permissoes' => ['supervisao.registar'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['perfis', 'permissoes']);
    }

    public function test_students_teachers_and_guardians_are_created_in_their_own_modules(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->postJson('/api/v1/users', [
            'name' => 'X', 'email' => 'x@siga.test', 'password' => 'segredo123',
            'perfis' => [Perfil::doSistema('professor')->id],
        ])->assertUnprocessable()->assertJsonValidationErrors('perfis');
    }

    public function test_network_admin_manages_users_of_its_schools_only(): void
    {
        $rede = Entidade::factory()->rede()->create();
        $escola = Entidade::factory()->naRede($rede)->create();
        $outraEscola = Entidade::factory()->create();
        $tecnico = User::factory()->create(['entidade_id' => $escola->id]);
        $alheio = User::factory()->create(['entidade_id' => $outraEscola->id]);
        $admin = User::factory()->comPerfil('rede_admin')->create(['entidade_id' => $rede->id]);
        $this->actingAs($admin);

        $ids = collect($this->getJson('/api/v1/users')->assertOk()->json('data'))->pluck('id');
        $this->assertEqualsCanonicalizing([$admin->id, $tecnico->id], $ids->all());

        $this->putJson("/api/v1/users/{$tecnico->id}", [
            'name' => $tecnico->name,
            'email' => $tecnico->email,
            'perfis' => [Perfil::doSistema('director_escola')->id],
        ])->assertOk()->assertJsonPath('data.perfis.0.slug', 'director_escola');

        $this->putJson("/api/v1/users/{$alheio->id}", ['name' => 'X', 'email' => $alheio->email])->assertNotFound();

        $this->postJson('/api/v1/users', [
            'name' => 'Y', 'email' => 'y@siga.test', 'password' => 'segredo123', 'entidade_id' => $outraEscola->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('entidade_id');

        $this->postJson('/api/v1/users', [
            'name' => 'Z', 'email' => 'z@siga.test', 'password' => 'segredo123', 'entidade_id' => null,
        ])->assertUnprocessable()->assertJsonValidationErrors('entidade_id');
    }

    public function test_users_without_permission_to_assign_cannot_send_profiles(): void
    {
        $gestor = User::factory()->create();
        $gestor->permissoesDirectas()->attach(Permissao::query()->where('chave', 'utilizadores.gerir')->value('id'));
        $this->actingAs($gestor);

        $this->postJson('/api/v1/users', [
            'name' => 'X', 'email' => 'x@siga.test', 'password' => 'segredo123',
            'perfis' => [Perfil::doSistema('funcionario_secretaria')->id],
        ])->assertForbidden();
    }

    public function test_a_user_cannot_change_their_own_profiles_or_status(): void
    {
        $admin = User::factory()->adminEscola()->create();
        $this->actingAs($admin);

        $this->putJson("/api/v1/users/{$admin->id}", [
            'name' => 'Novo Nome', 'email' => $admin->email, 'ativo' => false, 'perfis' => [],
        ])->assertOk()->assertJsonPath('data.ativo', true)->assertJsonPath('data.perfis.0.slug', 'escola_admin');
    }

    public function test_forbids_users_without_user_management_permission(): void
    {
        $this->actingAs(User::factory()->comPerfil('professor')->create());

        $this->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_only_the_platform_creates_administrator_accounts(): void
    {
        $rede = Entidade::factory()->rede()->create();
        $this->actingAs(User::factory()->comPerfil('rede_admin')->create(['entidade_id' => $rede->id]));

        $this->postJson('/api/v1/users', [
            'name' => 'X', 'email' => 'x@siga.test', 'password' => 'segredo123', 'entidade_id' => $rede->id,
            'perfis' => [Perfil::doSistema(Perfil::ADMINISTRADOR)->id],
        ])->assertUnprocessable()->assertJsonValidationErrors('perfis');

        $this->actingAs(User::factory()->admin()->create())->postJson('/api/v1/users', [
            'name' => 'Y', 'email' => 'y@siga.test', 'password' => 'segredo123', 'entidade_id' => null,
            'perfis' => [Perfil::doSistema(Perfil::ADMINISTRADOR)->id],
        ])->assertCreated()->assertJsonPath('data.nivel', 'plataforma');

        $novo = User::query()->where('email', 'y@siga.test')->firstOrFail();
        $this->assertTrue($novo->isPlataforma());
        $this->assertTrue($novo->temPermissao('estrutura.gerir'));
    }

    public function test_admin_has_scope_over_every_school(): void
    {
        $escola = Entidade::factory()->create();
        $professor = User::factory()->create(['entidade_id' => $escola->id]);

        $ids = collect($this->actingAs(User::factory()->admin()->create())->getJson('/api/v1/users?per_page=100')->assertOk()->json('data'))->pluck('id');

        $this->assertContains($professor->id, $ids);
    }
}
