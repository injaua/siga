<?php

namespace Tests\Feature\Modules\Inventory;

use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Bem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_occurrences_update_the_assets_state_and_location(): void
    {
        $bem = Bem::factory()->create(['localizacao' => 'Sala 1']);
        $this->actingAs(User::factory()->comPerfil('responsavel_patrimonio')->create());

        $this->postJson("/api/v1/inventario/bens/{$bem->id}/ocorrencias", ['tipo' => 'transferencia', 'data' => today()->toDateString(), 'descricao' => 'Mudança'])
            ->assertUnprocessable()->assertJsonValidationErrors('localizacao_nova');
        $this->postJson("/api/v1/inventario/bens/{$bem->id}/ocorrencias", ['tipo' => 'transferencia', 'data' => today()->toDateString(), 'descricao' => 'Mudança', 'localizacao_nova' => 'Biblioteca'])->assertCreated();
        $this->postJson("/api/v1/inventario/bens/{$bem->id}/ocorrencias", ['tipo' => 'avaria', 'data' => today()->toDateString(), 'descricao' => 'Partido'])->assertCreated();

        $this->assertSame(['Biblioteca', 'avariado'], [$bem->refresh()->localizacao, $bem->estado]);
        $this->getJson('/api/v1/inventario/resumo')->assertOk()->assertJsonPath('data.por_estado.avariado', 1);
        $this->actingAs(User::factory()->comPerfil('professor')->create())->getJson('/api/v1/inventario/bens')->assertForbidden();
    }
}
