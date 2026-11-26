<?php

namespace App\Modules\Assessments\Controllers;

use App\Modules\Assessments\Models\Questionario;
use App\Modules\Assessments\Models\TentativaQuestionario;
use App\Modules\Assessments\Services\QuestionarioService;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Testes online do aluno: os testes publicados das suas turmas, a realização e o resultado. O
 * encarregado vê a lista e os resultados do educando.
 */
class TesteAlunoController extends Controller
{
    public function __construct(private readonly QuestionarioService $questionarios) {}

    public function index(Request $request): JsonResponse
    {
        $aluno = AlunoRepresentado::doPedido($request);
        $turmaId = $aluno?->matriculaActual?->turma_id ?? 0;

        $testes = Questionario::query()
            ->where('publicado', true)
            ->whereHas('turmaDisciplina', fn ($query) => $query->where('turma_id', $turmaId))
            ->with(['turmaDisciplina.disciplina:id,nome', 'tentativas' => fn ($query) => $query->where('aluno_id', $aluno?->id ?? 0)])
            ->withCount('questoes')
            ->orderByDesc('inicio')
            ->get()
            ->map(function (Questionario $q) {
                $tentativa = $q->tentativas->first();

                return [
                    'id' => $q->id,
                    'titulo' => $q->titulo,
                    'disciplina' => $q->turmaDisciplina?->disciplina?->nome,
                    'inicio' => $q->inicio,
                    'fim' => $q->fim,
                    'duracao_minutos' => $q->duracao_minutos,
                    'questoes' => $q->questoes_count,
                    'estado' => match (true) {
                        $tentativa?->submetida_em !== null => 'submetido',
                        $tentativa !== null => now()->gt($tentativa->limite_em ?? $q->fim) ? 'expirado' : 'em_curso',
                        now()->lt($q->inicio) => 'agendado',
                        now()->gt($q->fim) => 'encerrado',
                        default => 'disponivel',
                    },
                    'tentativa_id' => $tentativa?->id,
                    'nota' => $q->mostrar_resultado && $tentativa?->submetida_em ? $tentativa->nota : null,
                    'pendente_correcao' => (bool) $tentativa?->pendente_correcao,
                ];
            });

        return response()->json(['data' => $testes]);
    }

    public function iniciar(Request $request, Questionario $questionario): JsonResponse
    {
        $aluno = $request->user()->aluno;
        abort_unless($aluno !== null && $questionario->turmaDisciplina->turma_id === $aluno->matriculaActual?->turma_id, 403);

        $tentativa = $this->questionarios->iniciar($questionario, $aluno);
        abort_if($tentativa->submetida_em !== null, 422, __('O teste já foi submetido.'));

        return response()->json(['data' => [
            'tentativa_id' => $tentativa->id,
            'titulo' => $questionario->titulo,
            'instrucoes' => $questionario->instrucoes,
            'limite_em' => $tentativa->limite_em,
            'respostas' => $tentativa->respostas ?? (object) [],
            'questoes' => $this->questionarios->questoesParaAluno($tentativa),
        ]]);
    }

    public function submeter(Request $request, TentativaQuestionario $tentativa): JsonResponse
    {
        abort_unless($tentativa->aluno_id === $request->user()->aluno?->id, 403);

        $dados = $request->validate(['respostas' => ['present', 'array']]);
        $tentativa = $this->questionarios->submeter($tentativa, $dados['respostas']);
        $mostrar = $tentativa->questionario->mostrar_resultado;

        return response()->json(['data' => [
            'submetida_em' => $tentativa->submetida_em,
            'nota' => $mostrar ? $tentativa->nota : null,
            'pontos' => $mostrar ? $tentativa->pontos : null,
            'total' => $mostrar ? $tentativa->total : null,
            'pendente_correcao' => $tentativa->pendente_correcao,
        ]]);
    }
}
