<?php

namespace Tests\Feature\Modules\Branding;

use App\Modules\Branding\Models\IdentidadeVisual;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Entidade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IdentidadeVisualControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_configures_the_platform_identity_with_logo_and_favicon(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());

        $resposta = $this->post('/api/v1/identidade-visual', [
            'nome' => 'EduGest',
            'sigla' => 'EG',
            'cor_primaria' => '#0f766e',
            'logo' => $this->imagem('logo.png'),
            'favicon' => $this->imagem('favicon.png'),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.nivel', 'plataforma')
            ->assertJsonPath('data.efectiva.nome', 'EduGest')
            ->assertJsonPath('data.efectiva.cor_primaria', '#0f766e');

        $identidade = IdentidadeVisual::query()->whereNull('entidade_id')->firstOrFail();
        Storage::disk('public')->assertExists($identidade->logo_path);
        $this->assertNotNull($resposta->json('data.efectiva.favicon_url'));

        $this->post('/api/v1/identidade-visual', ['nome' => 'EduGest', 'remover' => ['logo']], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.logo_url', null);
        Storage::disk('public')->assertMissing($identidade->logo_path);
    }

    public function test_a_school_inherits_empty_fields_from_its_network_and_the_platform(): void
    {
        $rede = Entidade::factory()->rede()->create();
        $escola = Entidade::factory()->naRede($rede)->create();
        IdentidadeVisual::factory()->plataforma()->create(['nome' => 'EduGest', 'cor_primaria' => '#111111', 'cor_secundaria' => '#222222']);
        IdentidadeVisual::factory()->create(['entidade_id' => $rede->id, 'nome' => 'Rede Norte', 'cor_primaria' => '#333333']);
        IdentidadeVisual::factory()->create(['entidade_id' => $escola->id, 'nome' => null, 'cor_primaria' => '#444444']);

        $this->actingAs(User::factory()->adminEscola()->create(['entidade_id' => $escola->id]))
            ->getJson('/api/v1/opcoes')
            ->assertOk()
            ->assertJsonPath('data.identidade.nome', 'Rede Norte')
            ->assertJsonPath('data.identidade.cor_primaria', '#444444')
            ->assertJsonPath('data.identidade.cor_secundaria', '#222222');

        $this->getJson('/api/v1/identidade-visual')
            ->assertOk()
            ->assertJsonPath('data.nivel', 'escola')
            ->assertJsonPath('data.herdada.cor_primaria', '#333333');
    }

    public function test_each_level_only_configures_identities_in_its_scope(): void
    {
        $rede = Entidade::factory()->rede()->create();
        $escolaDaRede = Entidade::factory()->naRede($rede)->create();
        $outraEscola = Entidade::factory()->create();
        $this->actingAs(User::factory()->comPerfil('rede_admin')->create(['entidade_id' => $rede->id]));

        $this->postJson('/api/v1/identidade-visual', ['nome' => 'Rede Norte'])->assertOk()->assertJsonPath('data.nivel', 'rede');
        $this->postJson('/api/v1/identidade-visual', ['entidade_id' => $escolaDaRede->id, 'cor_primaria' => '#123456'])->assertOk();
        $this->postJson('/api/v1/identidade-visual', ['entidade_id' => $outraEscola->id, 'nome' => 'X'])->assertForbidden();
        $this->postJson('/api/v1/identidade-visual', ['cor_primaria' => 'azul'])->assertUnprocessable()->assertJsonValidationErrors('cor_primaria');

        $this->actingAs(User::factory()->comPerfil('professor')->create(['entidade_id' => $escolaDaRede->id]))
            ->postJson('/api/v1/identidade-visual', ['nome' => 'X'])
            ->assertForbidden();
    }

    public function test_the_public_page_shows_the_platform_identity(): void
    {
        IdentidadeVisual::factory()->plataforma()->create(['nome' => 'EduGest']);
        Entidade::factory()->count(2)->create();

        $this->getJson('/api/v1/publico')->assertOk()->assertJsonPath('data.identidade.nome', 'EduGest');
    }

    /**
     * Imagem PNG real (1×1) para uploads de teste, sem depender da extensão GD.
     */
    private function imagem(string $nome): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nome, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }
}
