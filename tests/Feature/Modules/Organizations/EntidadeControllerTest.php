<?php

namespace Tests\Feature\Modules\Organizations;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Students\Models\Aluno;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EntidadeControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_registers_a_school_with_its_location_and_its_administrator_is_created(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $id = $this->postJson('/api/v1/entidades', [
            'nivel' => 'escola',
            'nome' => 'Escola Secundária X',
            'codigo' => 'ESG-X',
            'provincia' => 'Maputo',
            'distrito' => 'Namaacha',
            'zip' => 'ZIP Sede',
            'tipo_escola' => 'Pública',
            'administrador' => ['name' => 'Admin X', 'email' => 'admin.x@siga.test', 'password' => 'segredo123'],
            'director' => ['name' => 'Director X', 'email' => 'director.x@siga.test', 'password' => 'segredo123'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.zip', 'ZIP Sede')
            ->assertJsonPath('data.localizacao_administrativa', 'Maputo › Namaacha › ZIP Sede')
            ->json('data.id');

        $admin = User::query()->where('email', 'admin.x@siga.test')->firstOrFail();
        $this->assertSame($id, $admin->entidade_id);
        $this->assertTrue($admin->temPerfil('escola_admin'));
        $this->assertTrue(User::query()->where('email', 'director.x@siga.test')->firstOrFail()->temPerfil('director_escola'));

        $this->assertSame(1, AnoLectivo::query()->where('escola_id', $id)->where('activo', true)->count());
        $this->assertDatabaseHas('configuracoes', ['escola_id' => $id, 'chave' => 'escola_nome', 'valor' => 'Escola Secundária X']);
        $this->assertDatabaseHas('configuracoes', ['escola_id' => $id, 'chave' => 'escola_zip', 'valor' => 'ZIP Sede']);
        $this->assertDatabaseHas('registos_auditoria', ['accao' => 'entidade.criada', 'entidade_id' => $id]);
    }

    public function test_only_networks_and_schools_can_be_registered(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (['ministerial', 'provincial', 'distrital', 'zip', 'plataforma'] as $nivel) {
            $this->postJson('/api/v1/entidades', [
                'nivel' => $nivel,
                'nome' => 'Nova',
                'administrador' => ['name' => 'X', 'email' => "{$nivel}@siga.test", 'password' => 'segredo123'],
            ])->assertUnprocessable()->assertJsonValidationErrors('nivel');
        }
    }

    public function test_admin_creates_a_network_whose_administrator_registers_schools_in_it(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $redeId = $this->postJson('/api/v1/entidades', [
            'nivel' => 'rede',
            'nome' => 'Rede Comunitária',
            'administrador' => ['name' => 'Admin Rede', 'email' => 'rede@siga.test', 'password' => 'segredo123'],
        ])->assertCreated()->json('data.id');

        $adminRede = User::query()->where('email', 'rede@siga.test')->firstOrFail();
        $this->assertTrue($adminRede->temPerfil('rede_admin'));

        $this->actingAs($adminRede)->postJson('/api/v1/entidades', [
            'nivel' => 'escola',
            'nome' => 'Escola da Rede',
            'distrito' => 'Boane',
            'administrador' => ['name' => 'Admin Escola', 'email' => 'escola@siga.test', 'password' => 'segredo123'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.rede_id', $redeId);

        $this->postJson('/api/v1/entidades', [
            'nivel' => 'rede',
            'nome' => 'Outra Rede',
            'administrador' => ['name' => 'X', 'email' => 'x@siga.test', 'password' => 'segredo123'],
        ])->assertUnprocessable()->assertJsonValidationErrors('nivel');
    }

    public function test_school_staff_cannot_manage_schools_and_networks(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->postJson('/api/v1/entidades', ['nivel' => 'escola', 'nome' => 'X'])->assertForbidden();
    }

    public function test_a_network_only_sees_its_own_schools(): void
    {
        $rede = Entidade::factory()->rede()->create();
        $escolaDaRede = Entidade::factory()->naRede($rede)->create();
        $outraEscola = Entidade::factory()->create();
        $this->actingAs(User::factory()->comPerfil('rede_admin')->create(['entidade_id' => $rede->id]));

        $ids = collect($this->getJson('/api/v1/entidades')->assertOk()->json('data'))->pluck('id');

        $this->assertEqualsCanonicalizing([$rede->id, $escolaDaRede->id], $ids->all());
        $this->getJson("/api/v1/entidades/{$outraEscola->id}")->assertForbidden();
    }

    public function test_admin_sees_all_schools_and_networks(): void
    {
        Entidade::factory()->rede()->create();
        Entidade::factory()->count(2)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->getJson('/api/v1/entidades?todas=1')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_admin_moves_a_school_into_a_network_without_losing_its_data(): void
    {
        $escola = Entidade::factory()->create();
        Aluno::factory()->count(2)->create(['escola_id' => $escola->id]);
        $rede = Entidade::factory()->rede()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->putJson("/api/v1/entidades/{$escola->id}", ['nome' => $escola->nome, 'rede_id' => $rede->id, 'distrito' => 'Namaacha'])
            ->assertOk()
            ->assertJsonPath('data.rede_id', $rede->id)
            ->assertJsonPath('data.distrito', 'Namaacha');

        $this->assertSame(2, Aluno::query()->where('escola_id', $escola->id)->count());
        $this->assertDatabaseHas('configuracoes', ['escola_id' => $escola->id, 'chave' => 'escola_distrito', 'valor' => 'Namaacha']);
    }

    public function test_a_network_cannot_move_its_schools_to_another_network(): void
    {
        $rede = Entidade::factory()->rede()->create();
        $escola = Entidade::factory()->naRede($rede)->create();
        $outraRede = Entidade::factory()->rede()->create();
        $this->actingAs(User::factory()->comPerfil('rede_admin')->create(['entidade_id' => $rede->id]));

        $this->putJson("/api/v1/entidades/{$escola->id}", ['nome' => 'Novo nome', 'rede_id' => $outraRede->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('rede_id');

        $this->putJson("/api/v1/entidades/{$escola->id}", ['nome' => 'Novo nome', 'contacto' => '84 000 0000'])
            ->assertOk()
            ->assertJsonPath('data.nome', 'Novo nome');
    }

    public function test_suspending_a_school_blocks_its_users(): void
    {
        $escola = Entidade::factory()->create();
        $professor = User::factory()->comPerfil('professor')->create(['entidade_id' => $escola->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->postJson("/api/v1/entidades/{$escola->id}/estado")
            ->assertOk()
            ->assertJsonPath('data.activo', false);

        $this->actingAs($professor)->getJson('/api/v1/me')->assertForbidden();
    }

    public function test_an_entity_with_users_or_schools_cannot_be_deleted(): void
    {
        $escola = Entidade::factory()->create();
        User::factory()->create(['entidade_id' => $escola->id]);
        $rede = Entidade::factory()->rede()->create();
        Entidade::factory()->naRede($rede)->create();
        $vazia = Entidade::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->deleteJson("/api/v1/entidades/{$escola->id}")->assertUnprocessable();
        $this->deleteJson("/api/v1/entidades/{$rede->id}")->assertUnprocessable();
        $this->deleteJson("/api/v1/entidades/{$vazia->id}")->assertNoContent();
    }
}
