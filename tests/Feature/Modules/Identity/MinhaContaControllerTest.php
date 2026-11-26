<?php

namespace Tests\Feature\Modules\Identity;

use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MinhaContaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_any_user_updates_their_own_personal_data(): void
    {
        $user = User::factory()->comPerfil('professor')->create();
        User::factory()->create(['email' => 'ocupado@siga.test']);
        $this->actingAs($user);

        $this->putJson('/api/v1/conta', ['name' => 'Novo Nome', 'email' => 'novo@siga.test', 'telefone' => '84 123 4567'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Novo Nome')
            ->assertJsonPath('data.telefone', '84 123 4567');

        $this->putJson('/api/v1/conta', ['name' => 'X', 'email' => 'ocupado@siga.test'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_changing_the_password_requires_the_current_one(): void
    {
        $user = User::factory()->create(['password' => 'antiga123']);
        $this->actingAs($user);

        $this->putJson('/api/v1/conta/senha', ['senha_actual' => 'errada', 'password' => 'nova12345', 'password_confirmation' => 'nova12345'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('senha_actual');

        $this->putJson('/api/v1/conta/senha', ['senha_actual' => 'antiga123', 'password' => 'nova12345', 'password_confirmation' => 'outra'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->putJson('/api/v1/conta/senha', ['senha_actual' => 'antiga123', 'password' => 'nova12345', 'password_confirmation' => 'nova12345'])
            ->assertNoContent();

        $this->assertTrue(Hash::check('nova12345', $user->refresh()->password));
    }

    public function test_the_profile_picture_can_be_replaced_and_removed(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/api/v1/conta/foto', ['foto' => $this->imagem('eu.jpg')], ['Accept' => 'application/json'])->assertOk();
        $primeira = $user->refresh()->foto_path;
        Storage::disk('public')->assertExists($primeira);

        $this->post('/api/v1/conta/foto', ['foto' => $this->imagem('eu2.png')], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.foto_url', fn (?string $url) => $url !== null);
        Storage::disk('public')->assertMissing($primeira);

        $this->deleteJson('/api/v1/conta/foto')->assertOk()->assertJsonPath('data.foto_url', null);
        $this->assertNull($user->refresh()->foto_path);

        $this->post('/api/v1/conta/foto', ['foto' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('foto');
    }

    public function test_guests_cannot_edit_an_account(): void
    {
        $this->putJson('/api/v1/conta', ['name' => 'X', 'email' => 'x@siga.test'])->assertUnauthorized();
    }

    /**
     * Imagem PNG real (1×1) para uploads de teste, sem depender da extensão GD.
     */
    private function imagem(string $nome): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nome, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }
}
