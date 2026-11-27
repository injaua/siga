<?php

namespace App\Modules\Assessments\Controllers;

use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Assessments\Models\Questionario;
use App\Modules\Assessments\Models\TentativaQuestionario;
use App\Modules\Assessments\Services\QuestionarioService;
use App\Modules\Grades\Enums\TipoNota;
use App\Modules\Grades\Services\AvaliacaoService;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use App\Shared\Support\NaEscola;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Testes online do professor: criação, questões, publicação, resultados e correcção manual.
 */
class QuestionarioController extends Controller
{
    public function __construct(private readonly QuestionarioService $questionarios) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        return RegistoResource::collection($this->paginar(Questionario::query()
            ->with(['turmaDisciplina.turma:id,nome', 'turmaDisciplina.disciplina:id,nome'])
            ->withCount(['questoes', 'tentativas', 'tentativas as submetidas_count' => fn ($query) => $query->whereNotNull('submetida_em')])
            ->when(! $user->temPermissao('pedagogico.supervisionar'), fn ($query) => $query->whereHas('turmaDisciplina', fn ($td) => $td->where('professor_id', $user->professor?->id ?? 0)))
            ->whereHas('turmaDisciplina', fn ($td) => app(AmbitoPedagogico::class)->filtrarTurmaDisciplinas($td, $user, 'pedagogico.supervisionar'))
            ->when($request->filled('turma_disciplina_id'), fn ($query) => $query->where('turma_disciplina_id', $request->integer('turma_disciplina_id')))
            ->latest('inicio'), $request));
    }

    public function show(Request $request, Questionario $questionario): RegistoResource
    {
        Gate::authorize('acompanhar', $questionario->turmaDisciplina);

        return new RegistoResource($questionario->load(['questoes', 'turmaDisciplina.turma:id,nome', 'turmaDisciplina.disciplina:id,nome']));
    }

    public function store(Request $request): RegistoResource
    {
        $dados = $this->validar($request);
        Gate::authorize('leccionar', TurmaDisciplina::query()->findOrFail($dados['turma_disciplina_id']));

        return new RegistoResource(Questionario::query()->create([...$dados, 'user_id' => $request->user()->id])->refresh());
    }

    public function update(Request $request, Questionario $questionario): RegistoResource
    {
        Gate::authorize('leccionar', $questionario->turmaDisciplina);
        $dados = $this->validar($request);
        Gate::authorize('leccionar', TurmaDisciplina::query()->findOrFail($dados['turma_disciplina_id']));

        if (($dados['publicado'] ?? false) && ! $questionario->questoes()->exists()) {
            throw ValidationException::withMessages(['publicado' => __('Acrescente questões antes de publicar o teste.')]);
        }

        $questionario->update($dados);

        return new RegistoResource($questionario);
    }

    public function destroy(Questionario $questionario): Response
    {
        Gate::authorize('leccionar', $questionario->turmaDisciplina);
        $questionario->delete();

        return response()->noContent();
    }

    /**
     * Define as questões do teste (pela ordem indicada), com cotação própria opcional.
     */
    public function questoes(Request $request, Questionario $questionario): RegistoResource
    {
        Gate::authorize('leccionar', $questionario->turmaDisciplina);

        if ($questionario->tentativas()->exists()) {
            throw ValidationException::withMessages(['questoes' => __('O teste já foi iniciado por alunos: as questões não podem ser alteradas.')]);
        }

        $dados = $request->validate([
            'questoes' => ['present', 'array', 'max:100'],
            'questoes.*.id' => ['required', 'integer', NaEscola::existe('questoes')],
            'questoes.*.cotacao' => ['nullable', 'numeric', 'min:0.25', 'max:20'],
        ]);

        $questionario->questoes()->sync(collect($dados['questoes'])->values()->mapWithKeys(fn (array $q, int $i) => [$q['id'] => ['ordem' => $i + 1, 'cotacao' => $q['cotacao'] ?? null]])->all());

        return new RegistoResource($questionario->load('questoes'));
    }

    public function resultados(Questionario $questionario): AnonymousResourceCollection
    {
        Gate::authorize('acompanhar', $questionario->turmaDisciplina);

        return RegistoResource::collection($questionario->tentativas()->with('aluno.user:id,name')->orderBy('submetida_em')->get());
    }

    /**
     * Lança na pauta, como uma nota do trimestre, as notas dos alunos que já submeteram e não
     * têm respostas por corrigir (pode repetir-se depois de corrigir as restantes).
     */
    public function lancarNaPauta(Request $request, Questionario $questionario, AvaliacaoService $avaliacoes): JsonResponse
    {
        $turmaDisciplina = $questionario->turmaDisciplina;
        Gate::authorize('lancarNotas', $turmaDisciplina);

        $dados = $request->validate([
            'trimestre' => ['required', 'integer', Rule::in([$avaliacoes->trimestreActual()])],
            'tipo' => ['required', Rule::enum(TipoNota::class)->only(TipoNota::lancaveis())],
            'numero' => ['required', 'integer', 'between:1,5'],
        ], ['trimestre.in' => __('Só o trimestre actual (:n.º) está aberto ao lançamento de notas.', ['n' => $avaliacoes->trimestreActual()])]);

        $tentativas = $questionario->tentativas()->whereNotNull('submetida_em')->get();
        $prontas = $tentativas->where('pendente_correcao', false);

        $avaliacoes->lancarNotas($turmaDisciplina, $dados['trimestre'], $prontas->map(fn (TentativaQuestionario $t) => [
            'aluno_id' => $t->aluno_id, 'tipo' => $dados['tipo'], 'numero' => $dados['numero'], 'valor' => round((float) $t->nota, 1),
        ])->values()->all());

        $questionario->update(['lancamento_pauta' => [...$dados, 'lancadas' => $prontas->count(), 'em' => now()->toDateTimeString()]]);

        return response()->json(['data' => ['lancadas' => $prontas->count(), 'por_corrigir' => $tentativas->count() - $prontas->count()]]);
    }

    public function corrigir(Request $request, TentativaQuestionario $tentativa): RegistoResource
    {
        Gate::authorize('leccionar', $tentativa->questionario->turmaDisciplina);

        $dados = $request->validate(['correccoes' => ['required', 'array'], 'correccoes.*' => ['numeric', 'min:0']]);

        return new RegistoResource($this->questionarios->corrigir($tentativa, $dados['correccoes'])->load('aluno.user:id,name'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request): array
    {
        return $request->validate([
            'turma_disciplina_id' => ['required', 'integer', fn (string $atributo, mixed $valor, \Closure $falhar) => TurmaDisciplina::query()->whereKey($valor)->exists() || $falhar(__('A turma e disciplina não existem.'))],
            'titulo' => ['required', 'string', 'max:255'],
            'instrucoes' => ['nullable', 'string', 'max:3000'],
            'inicio' => ['required', 'date'],
            'fim' => ['required', 'date', 'after:inicio'],
            'duracao_minutos' => ['nullable', 'integer', 'between:1,600'],
            'baralhar' => ['sometimes', 'boolean'],
            'mostrar_resultado' => ['sometimes', 'boolean'],
            'publicado' => ['sometimes', 'boolean'],
        ]);
    }
}
