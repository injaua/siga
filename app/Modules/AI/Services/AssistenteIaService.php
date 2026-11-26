<?php

namespace App\Modules\AI\Services;

use App\Modules\AI\Models\ConversaIa;
use App\Modules\AI\Support\FalhaIa;
use App\Modules\Identity\Models\User;
use App\Modules\Integrations\Models\Integracao;
use App\Modules\Integrations\Services\IntegracaoService;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Assistente de IA da escola: redacção, planificação de aulas, análise do aproveitamento,
 * insights para a direcção, acompanhamento do aluno e perguntas. Usa o provedor configurado
 * e activado pela escola e guarda cada interacção como conversa do utilizador.
 */
class AssistenteIaService
{
    /**
     * Funcionalidades que a escola pode activar ou desactivar.
     *
     * @var list<string>
     */
    public const FUNCIONALIDADES = ConversaIa::TIPOS;

    /**
     * Número máximo de mensagens anteriores enviadas ao continuar uma conversa.
     */
    private const HISTORICO = 20;

    public function __construct(
        private readonly IntegracaoService $integracoes,
        private readonly FabricaProvedorIa $fabrica,
        private readonly ContextoEscola $contexto,
    ) {}

    /**
     * Integração de IA em vigor na escola em contexto (nula = desactivada).
     */
    public function integracao(): ?Integracao
    {
        $escola = $this->contexto->escola();

        return $escola ? $this->integracoes->efectiva($escola, Integracao::IA) : null;
    }

    public function funcionalidadeActiva(string $funcionalidade): bool
    {
        $integracao = $this->integracao();
        $activas = $integracao?->opcao('funcionalidades');

        return $integracao !== null && ($activas === null || in_array($funcionalidade, $activas, true));
    }

    /**
     * Inicia uma conversa (ou continua a indicada) e obtém a resposta da IA.
     *
     * @throws FalhaIa
     */
    public function executar(User $user, string $tipo, string $instrucoes, string $pedido, ?string $contexto = null, ?ConversaIa $conversa = null, ?Model $referencia = null): ConversaIa
    {
        if (! $this->funcionalidadeActiva($tipo)) {
            throw new FalhaIa(__('O assistente de IA não está activado nesta escola para esta funcionalidade.'));
        }

        $integracao = $this->integracao();
        $conversa ??= ConversaIa::query()->create([
            'user_id' => $user->id,
            'tipo' => $tipo,
            'titulo' => Str::limit(trim(preg_replace('/\s+/', ' ', $pedido)), 80),
            'referencia_type' => $referencia?->getMorphClass(),
            'referencia_id' => $referencia?->getKey(),
        ]);

        $historico = $conversa->mensagens()->latest('id')->limit(self::HISTORICO)->get()->reverse()
            ->map(fn ($mensagem) => ['papel' => $mensagem->papel, 'conteudo' => $mensagem->conteudo])->values()->all();

        $conteudo = filled($contexto) ? "Dados disponíveis:\n{$contexto}\n\nPedido:\n{$pedido}" : $pedido;

        $resposta = $this->fabrica->para($integracao)->gerar(
            $this->sistema($instrucoes),
            [...$historico, ['papel' => 'user', 'conteudo' => $conteudo]],
            (int) $integracao->opcao('max_tokens', 16000),
        );

        $conversa->mensagens()->create(['papel' => 'user', 'conteudo' => $conteudo]);
        $conversa->mensagens()->create([
            'papel' => 'assistant',
            'conteudo' => $resposta->texto,
            'modelo' => $resposta->modelo,
            'tokens_entrada' => $resposta->tokensEntrada,
            'tokens_saida' => $resposta->tokensSaida,
        ]);
        $conversa->touch();

        return $conversa->load('mensagens');
    }

    private function sistema(string $instrucoes): string
    {
        $escola = $this->contexto->escola()?->nome ?? 'escola';
        $idioma = app()->getLocale() === 'en' ? 'inglês' : 'português de Moçambique';

        return <<<TXT
        És o assistente pedagógico e administrativo do SIGA na {$escola}, uma escola do Ensino Secundário Geral em Moçambique.
        Responde em {$idioma}, de forma clara, prática e organizada (títulos curtos e listas quando ajudar).
        Regras da avaliação: escala de 0 a 20 valores, positiva a partir de 10; MT = (2 × MACS + AT) ÷ 3; MFD = média das MT (Regulamento Geral de Avaliação, 2021).
        Usa apenas os dados fornecidos; se faltar informação, diz o que falta em vez de inventar.
        Os alunos são identificados pelo número na lista da turma para proteger a privacidade: nunca peças nem atribuas nomes.

        {$instrucoes}
        TXT;
    }
}
