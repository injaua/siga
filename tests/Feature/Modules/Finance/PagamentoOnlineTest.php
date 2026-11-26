<?php

namespace Tests\Feature\Modules\Finance;

use App\Modules\Communication\Models\Comunicacao;
use App\Modules\Finance\Drivers\MpesaGateway;
use App\Modules\Finance\Models\Cobranca;
use App\Modules\Finance\Models\PagamentoOnline;
use App\Modules\Finance\Services\LembreteDividaService;
use App\Modules\Integrations\Models\Integracao;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Schools\Support\ContextoEscola;
use Database\Factories\EntidadeFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

/**
 * Pagamentos por M-Pesa e e-Mola pelo portal, notificação do provedor e lembretes de dívida.
 */
class PagamentoOnlineTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    private Cobranca $cobranca;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
        $this->cobranca = Cobranca::factory()->create(['aluno_id' => $this->aluno->id, 'valor' => 1500, 'vencimento' => today()->subDays(10)]);
    }

    public function test_students_pay_a_fee_with_mpesa_and_get_a_receipt(): void
    {
        $this->actingAs($this->aluno->user)->postJson("/api/v1/financas/minhas-cobrancas/{$this->cobranca->id}/pagar", ['metodo' => 'mpesa', 'telefone' => '841234567'])
            ->assertUnprocessable()->assertJsonValidationErrors('metodo');

        Integracao::factory()->create(['tipo' => 'mpesa', 'driver' => 'simulado']);
        $this->actingAs($this->aluno->user)->getJson('/api/v1/financas/pagamentos-online/metodos')->assertOk()->assertJsonPath('data', ['mpesa']);

        $pedido = $this->actingAs($this->aluno->user)->postJson("/api/v1/financas/minhas-cobrancas/{$this->cobranca->id}/pagar", ['metodo' => 'mpesa', 'telefone' => '841234567'])
            ->assertSuccessful()->json('data');

        $this->assertSame('confirmado', $pedido['estado']);
        $this->assertNotNull($pedido['pagamento']['recibo']);
        $this->assertSame('paga', $this->cobranca->refresh()->estado);
        $this->assertSame('+258841234567', PagamentoOnline::query()->first()->telefone);
    }

    public function test_refused_payments_leave_the_fee_open_and_others_cannot_pay_it(): void
    {
        Integracao::factory()->create(['tipo' => 'mpesa', 'driver' => 'simulado']);

        $this->actingAs($this->aluno->user)->postJson("/api/v1/financas/minhas-cobrancas/{$this->cobranca->id}/pagar", ['metodo' => 'mpesa', 'telefone' => '841234560'])
            ->assertSuccessful()->assertJsonPath('data.estado', 'falhado');
        $this->assertSame('pendente', $this->cobranca->refresh()->estado);

        $outro = $this->criarOutraTurma()['aluno'];
        $this->actingAs($outro->user)->postJson("/api/v1/financas/minhas-cobrancas/{$this->cobranca->id}/pagar", ['metodo' => 'mpesa', 'telefone' => '841234567'])->assertForbidden();
    }

    public function test_pending_payments_are_confirmed_by_the_provider_notification(): void
    {
        Integracao::factory()->create(['tipo' => 'emola', 'driver' => 'http', 'credenciais' => ['token' => 'abc', 'segredo_webhook' => 'segredo'], 'opcoes' => ['url' => 'https://agregador.test/cobrar']]);
        Http::fake(['agregador.test/*' => Http::response(['estado' => 'pendente', 'id' => 'EM-1'])]);

        $referencia = $this->actingAs($this->aluno->user)->postJson("/api/v1/financas/minhas-cobrancas/{$this->cobranca->id}/pagar", ['metodo' => 'emola', 'telefone' => '861234567', 'valor' => 500])
            ->assertSuccessful()->assertJsonPath('data.estado', 'pendente')->json('data.referencia');
        Http::assertSent(fn (Request $pedido) => $pedido['valor'] == 500 && $pedido->hasHeader('Authorization', 'Bearer abc'));

        $escola = EntidadeFactory::escolaPadrao()->id;
        $this->app['auth']->forgetGuards();
        $this->postJson("/api/v1/publico/pagamentos/emola/{$escola}", ['referencia' => $referencia, 'estado' => 'confirmado', 'id' => 'EM-1'], ['X-Siga-Token' => 'errado'])->assertUnauthorized();
        $this->postJson("/api/v1/publico/pagamentos/emola/{$escola}", ['referencia' => $referencia, 'estado' => 'confirmado', 'id' => 'EM-1'], ['X-Siga-Token' => 'segredo'])
            ->assertOk()->assertJsonPath('data.estado', 'confirmado');
        $this->postJson("/api/v1/publico/pagamentos/emola/{$escola}", ['referencia' => $referencia, 'estado' => 'confirmado', 'id' => 'EM-1'], ['X-Siga-Token' => 'segredo'])->assertOk();

        $this->assertSame('parcial', $this->cobranca->refresh()->estado);
        $this->assertEquals(500, $this->cobranca->valor_pago);
        $this->assertSame(1, $this->cobranca->pagamentos()->count());
    }

    public function test_the_mpesa_driver_sends_an_encrypted_token_and_the_c2b_request(): void
    {
        $chave = openssl_pkey_new(['private_key_bits' => 1024, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $publica = openssl_pkey_get_details($chave)['key'];
        $integracao = Integracao::factory()->make(['tipo' => 'mpesa', 'driver' => 'mpesa', 'credenciais' => ['chave_api' => 'API123', 'chave_publica' => $publica, 'codigo_servico' => '171717']]);
        Http::fake([MpesaGateway::URL_TESTES => Http::response(['output_ResponseCode' => 'INS-0', 'output_TransactionID' => 'TX9'])]);

        $resultado = (new MpesaGateway($integracao))->cobrar('+258841234567', 1500, 'S1ABCDEFGH', 'Propina');

        $this->assertSame(['confirmado', 'TX9'], [$resultado->estado, $resultado->idExterno]);
        Http::assertSent(function (Request $pedido) use ($chave) {
            openssl_private_decrypt(base64_decode(substr($pedido->header('Authorization')[0], 7)), $decifrado, $chave);

            return $decifrado === 'API123' && $pedido['input_CustomerMSISDN'] === '258841234567' && $pedido['input_Amount'] === '1500.00' && $pedido['input_ServiceProviderCode'] === '171717';
        });
    }

    public function test_debt_reminders_are_sent_once_a_week_when_enabled(): void
    {
        $lembretes = app(LembreteDividaService::class);
        $escola = EntidadeFactory::escolaPadrao();

        $this->assertSame(0, app(ContextoEscola::class)->executarEm($escola, fn () => $lembretes->enviar()));

        app(ContextoEscola::class)->executarEm($escola, function () use ($lembretes) {
            Configuracao::query()->create(['chave' => 'financas_lembretes', 'valor' => '1']);
            Configuracao::query()->create(['chave' => 'financas_lembretes_canal', 'valor' => 'plataforma']);

            $this->assertSame(1, $lembretes->enviar());
            $this->assertSame(0, $lembretes->enviar());
        });

        $this->assertNotNull($this->cobranca->refresh()->lembrete_em);
        $this->assertStringContainsString('1 500,00 MT', Comunicacao::query()->withoutGlobalScopes()->first()->mensagem);
    }
}
