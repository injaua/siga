<?php

namespace App\Modules\AI\Controllers;

use App\Modules\Academic\Models\Turma;
use App\Modules\AI\Models\ConversaIa;
use App\Modules\AI\Requests\PedidoIaRequest;
use App\Modules\AI\Services\AlertasAprendizagemService;
use App\Modules\AI\Services\AssistenteIaService;
use App\Modules\AI\Services\ContextoIaService;
use App\Modules\AI\Support\FalhaIa;
use App\Modules\Identity\Models\User;
use App\Modules\Students\Models\Aluno;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * Assistente de IA: redacção, planificação de aulas, análise de turmas, alertas de risco,
 * insights para a direcção, acompanhamento do aluno e conversa com perguntas.
 */
class IaController extends Controller
{
    public function __construct(
        private readonly AssistenteIaService $assistente,
        private readonly ContextoIaService $contexto,
        private readonly AlertasAprendizagemService $alertas,
    ) {}

    /**
     * Se a IA está activa na escola e que funcionalidades o utilizador pode usar.
     */
    public function estado(Request $request): JsonResponse
    {
        $user = $request->user();
        $permissoes = [
            'redaccao' => 'ia.redigir', 'planificacao' => 'ia.planificar', 'analise' => 'ia.analisar',
            'insights' => 'ia.analisar', 'aprendizagem' => 'ia.aprender', 'assistente' => 'ia.perguntar',
        ];

        return response()->json(['data' => [
            'activo' => $this->assistente->integracao() !== null,
            'funcionalidades' => collect($permissoes)
                ->filter(fn (string $permissao, string $funcionalidade) => $user->temPermissao($permissao) && $this->assistente->funcionalidadeActiva($funcionalidade))
                ->keys()
                ->values(),
        ]]);
    }

    public function redigir(PedidoIaRequest $request): RegistoResource
    {
        $tipo = PedidoIaRequest::TIPOS_TEXTO[$request->validated('tipo')];

        return $this->executar(fn () => $this->assistente->executar(
            $request->user(),
            'redaccao',
            "Redige {$tipo}. Entrega o texto pronto a usar, com campos a preencher entre [parênteses rectos] quando faltar um dado.",
            $request->validated('pedido'),
        ));
    }

    public function planificar(PedidoIaRequest $request): RegistoResource
    {
        $dados = $request->validated();
        $pedido = "Disciplina: {$dados['disciplina']}\nClasse: {$dados['classe']}.ª\nTema: {$dados['tema']}\nDuração: {$dados['duracao']} minutos"
            .(filled($dados['objectivos'] ?? null) ? "\nObjectivos: {$dados['objectivos']}" : '')
            .(filled($dados['observacoes'] ?? null) ? "\nObservações: {$dados['observacoes']}" : '');

        return $this->executar(fn () => $this->assistente->executar(
            $request->user(),
            'planificacao',
            'Prepara um plano de aula segundo o programa do ESG de Moçambique: objectivos específicos, meios didácticos, '
            .'tabela com as funções didácticas (introdução e motivação, mediação e assimilação, domínio e consolidação, controlo e avaliação) '
            .'com tempo, actividades do professor e dos alunos e métodos; termina com exercícios de avaliação e trabalho para casa.',
            $pedido,
        ));
    }

    public function analisarTurma(PedidoIaRequest $request, Turma $turma): RegistoResource
    {
        $this->garantirAcessoATurma($request->user(), $turma);
        $trimestre = (int) $request->validated('trimestre');

        return $this->executar(fn () => $this->assistente->executar(
            $request->user(),
            'analise',
            'Analisa o aproveitamento e a assiduidade da turma: pontos fortes, disciplinas e alunos que precisam de atenção (pelo número), '
            .'causas prováveis e um plano de acção concreto para o director de turma e os professores.',
            $request->validated('pedido') ?: 'Faz a análise da turma.',
            $this->contexto->turma($turma, $trimestre),
            referencia: $turma,
        ));
    }

    /**
     * Alunos em risco (calculado pelo SIGA, sem IA): na escola para quem supervisiona, ou nas
     * turmas do professor.
     */
    public function alertas(Request $request): JsonResponse
    {
        $user = $request->user();
        $trimestre = $request->integer('trimestre');
        $turmas = $user->temPermissao('pedagogico.supervisionar', 'pautas.ver') || $user->professor === null
            ? null
            : Turma::query()->whereHas('turmaDisciplinas', fn ($query) => $query->where('professor_id', $user->professor->id))
                ->whereHas('anoLectivo', fn ($query) => $query->where('activo', true))->get();

        return response()->json(['data' => $this->alertas->emRisco($trimestre, $turmas)]);
    }

    public function insights(PedidoIaRequest $request): RegistoResource
    {
        abort_unless($request->user()->temPermissao('pedagogico.supervisionar', 'estatisticas.ver'), Response::HTTP_FORBIDDEN);

        return $this->executar(fn () => $this->assistente->executar(
            $request->user(),
            'insights',
            'Prepara uma análise para a direcção da escola: principais tendências, turmas e disciplinas críticas, riscos, '
            .'e recomendações prioritárias (pedagógicas e de gestão) com indicadores para acompanhar.',
            $request->validated('pedido') ?: 'Faz a análise da escola.',
            $this->contexto->escola((int) $request->validated('trimestre')),
        ));
    }

    /**
     * Acompanhamento do aluno: o próprio aluno, o educando do encarregado ou, para a equipa
     * pedagógica, um aluno indicado.
     */
    public function acompanhamento(PedidoIaRequest $request): RegistoResource
    {
        $user = $request->user();
        $aluno = $this->alunoEmFoco($request, $user);

        return $this->executar(fn () => $this->assistente->executar(
            $user,
            'aprendizagem',
            'Acompanha a aprendizagem deste aluno: explica a situação em linguagem simples, destaca progressos, identifica as disciplinas '
            .'em risco e propõe um plano de estudo semanal concreto (horas, matérias, tipo de exercícios) e dicas para o encarregado.',
            $request->validated('pedido') ?: 'Como está o meu desempenho e o que devo fazer para melhorar?',
            $this->contexto->aluno($aluno),
            referencia: $aluno,
        ));
    }

    public function conversas(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection(ConversaIa::query()
            ->where('user_id', $request->user()->id)
            ->when($request->filled('tipo'), fn ($query) => $query->where('tipo', $request->string('tipo')))
            ->latest('updated_at')
            ->paginate($request->integer('per_page', 20)));
    }

    public function conversa(Request $request, ConversaIa $conversa): RegistoResource
    {
        abort_unless($conversa->user_id === $request->user()->id, Response::HTTP_NOT_FOUND);

        return new RegistoResource($conversa->load('mensagens'));
    }

    /**
     * Pergunta livre (ou continuação de uma conversa), com os dados a que o utilizador já tem acesso.
     */
    public function perguntar(PedidoIaRequest $request): RegistoResource
    {
        $user = $request->user();
        $conversa = $request->filled('conversa_id')
            ? ConversaIa::query()->where('user_id', $user->id)->findOrFail($request->integer('conversa_id'))
            : null;
        $tipo = $conversa?->tipo ?? ($user->isAreaAluno() ? 'aprendizagem' : 'assistente');

        abort_unless($user->temPermissao($tipo === 'aprendizagem' ? 'ia.aprender' : 'ia.perguntar') || $conversa !== null, Response::HTTP_FORBIDDEN);

        return $this->executar(fn () => $this->assistente->executar(
            $user,
            $tipo,
            'Responde às perguntas do utilizador sobre a escola, o ensino e a aprendizagem, usando os dados disponíveis.',
            $request->validated('mensagem'),
            $conversa === null ? $this->contexto->paraUtilizador($user, $user->isAreaAluno() ? AlunoRepresentado::doPedido($request) : null) : null,
            $conversa,
        ));
    }

    public function eliminar(Request $request, ConversaIa $conversa): Response
    {
        abort_unless($conversa->user_id === $request->user()->id, Response::HTTP_NOT_FOUND);

        $conversa->delete();

        return response()->noContent();
    }

    /**
     * @param  callable(): ConversaIa  $accao
     */
    private function executar(callable $accao): RegistoResource
    {
        try {
            return new RegistoResource($accao());
        } catch (FalhaIa $erro) {
            throw ValidationException::withMessages(['ia' => $erro->getMessage()]);
        }
    }

    private function garantirAcessoATurma(User $user, Turma $turma): void
    {
        $permitido = $user->temPermissao('pedagogico.supervisionar', 'pautas.ver')
            || ($user->professor !== null && $turma->turmaDisciplinas()->where('professor_id', $user->professor->id)->exists());

        abort_unless($permitido, Response::HTTP_FORBIDDEN);
    }

    private function alunoEmFoco(PedidoIaRequest $request, User $user): Aluno
    {
        if ($request->filled('aluno_id') && $user->temPermissao('alunos.ver') && $user->temPermissao('ia.analisar')) {
            return Aluno::query()->findOrFail($request->integer('aluno_id'));
        }

        abort_unless($user->temPermissao('ia.aprender'), Response::HTTP_FORBIDDEN);

        return AlunoRepresentado::doPedido($request) ?? abort(Response::HTTP_NOT_FOUND, __('Perfil de aluno não encontrado.'));
    }
}
