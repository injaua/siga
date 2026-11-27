<?php

namespace App\Modules\Planning\Controllers;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Academic\Services\EstruturaEnsinoService;
use App\Modules\Planning\Enums\TipoPlanificacao;
use App\Modules\Planning\Models\Planificacao;
use App\Modules\Planning\Requests\ExtrairPlanificacaoRequest;
use App\Modules\Planning\Requests\SavePlanificacaoRequest;
use App\Modules\Planning\Resources\PlanificacaoResource;
use App\Modules\Planning\Services\AmbitoPlanificacao;
use App\Modules\Planning\Services\ExtractorDocumento;
use App\Modules\Planning\Services\InterpretadorPlanificacao;
use App\Modules\Planning\Services\PlanificacaoService;
use App\Modules\Schools\Support\ContextoEscola;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Planificação pedagógica: programas de ensino, planos analíticos, planos quinzenais e planos
 * de aula, filtrados por nível de ensino, ciclo, classe, disciplina, trimestre e período.
 */
class PlanificacaoController extends Controller
{
    public function __construct(
        private readonly AmbitoPlanificacao $ambito,
        private readonly PlanificacaoService $planificacoes,
    ) {}

    /**
     * O que o utilizador vê e pode elaborar, e os dados de referência dos formulários.
     */
    public function ambito(Request $request, ContextoEscola $contexto): JsonResponse
    {
        $user = $request->user();
        $escola = $contexto->escola();

        return response()->json(['data' => [
            ...$this->ambito->resumo($user),
            'disciplinas' => Disciplina::query()->orderBy('nome')->get(['id', 'nome']),
            'anos_lectivos' => AnoLectivo::query()->orderByDesc('ano')->get(['id', 'ano', 'activo']),
            'turmas_leccionadas' => $user->professor ? TurmaDisciplina::query()
                ->where('professor_id', $user->professor->id)
                ->whereHas('turma', fn ($turma) => $turma->where('ano_lectivo_id', AnoLectivo::corrente()?->id ?? 0))
                ->with('turma:id,nome,classe')
                ->get()
                ->map(fn (TurmaDisciplina $td) => ['turma_id' => $td->turma_id, 'turma' => $td->turma->nome, 'classe' => $td->turma->classe, 'disciplina_id' => $td->disciplina_id])
                ->values() : [],
            'cabecalho_padrao' => array_values(array_filter([
                __('REPÚBLICA DE MOÇAMBIQUE'),
                $escola?->provincia ? __('GOVERNO DA PROVÍNCIA DE :provincia', ['provincia' => mb_strtoupper($escola->provincia)]) : null,
                __('DIRECÇÃO PROVINCIAL DE EDUCAÇÃO'),
                $escola ? mb_strtoupper($escola->nome) : null,
            ])),
            'tipos' => array_map(fn (TipoPlanificacao $tipo) => [
                'tipo' => $tipo->value,
                'label' => $tipo->label(),
                'pai' => $tipo->pai()?->value,
                'colunas' => collect($tipo->colunas())->map(fn (string $label, string $chave) => ['chave' => $chave, 'label' => $label])->values(),
                'campos_extra' => collect($tipo->camposExtra())->map(fn (string $label, string $chave) => ['chave' => $chave, 'label' => $label])->values(),
            ], TipoPlanificacao::cases()),
        ]]);
    }

    public function index(Request $request, EstruturaEnsinoService $ensino): AnonymousResourceCollection
    {
        $request->validate([
            'tipo' => ['required', Rule::enum(TipoPlanificacao::class)],
            'classe' => ['nullable', 'integer'],
            'disciplina_id' => ['nullable', 'integer'],
            'trimestre' => ['nullable', 'integer'],
            'ano_lectivo_id' => ['nullable', 'integer'],
            'plano_pai_id' => ['nullable', 'integer'],
        ]);
        $tipo = TipoPlanificacao::from($request->string('tipo'));
        $classesDoNivel = $request->filled('nivel') ? $ensino->classesDe($request->string('nivel'), $request->integer('ciclo') ?: null) : null;

        $query = Planificacao::query()
            ->where('tipo', $tipo->value)
            ->with(['disciplina:id,nome', 'anoLectivo:id,ano', 'professor.user:id,name', 'turmas:id,nome', 'pai:id,tipo,titulo,data_inicio,data_fim', 'quinzenal:id,titulo,data_inicio,data_fim'])
            ->withCount('filhos')
            ->when($classesDoNivel !== null, fn ($q) => $q->whereIn('classe', $classesDoNivel ?: [0]))
            ->when($request->filled('classe'), fn ($q) => $q->where('classe', $request->integer('classe')))
            ->when($request->filled('disciplina_id'), fn ($q) => $q->where('disciplina_id', $request->integer('disciplina_id')))
            ->when($request->filled('trimestre'), fn ($q) => $q->where('trimestre', $request->integer('trimestre')))
            ->when($request->filled('ano_lectivo_id'), fn ($q) => $q->where('ano_lectivo_id', $request->integer('ano_lectivo_id')))
            ->when($request->filled('plano_pai_id'), fn ($q) => $q->where('plano_pai_id', $request->integer('plano_pai_id')))
            ->when($request->filled('q'), fn ($q) => $q->where('titulo', 'like', '%'.$request->string('q').'%'));

        $this->ambito->filtrar($query, $request->user(), $tipo);

        return PlanificacaoResource::collection(
            $query->orderBy('classe')->orderByDesc('data_inicio')->orderByDesc('data')->orderByDesc('updated_at')->paginate(20)->withQueryString()
        );
    }

    public function show(Planificacao $planificacao): PlanificacaoResource
    {
        Gate::authorize('view', $planificacao);

        return $this->resposta($planificacao);
    }

    public function store(SavePlanificacaoRequest $request): PlanificacaoResource
    {
        $planificacao = $this->planificacoes->guardar($request->tipo(), $request->safe()->except(['ficheiro', 'tipo', 'dados']), $request->file('ficheiro'), $request->user());

        return $this->resposta($planificacao);
    }

    /**
     * Enviado como multipart (POST com _method=PUT) para permitir substituir o ficheiro.
     */
    public function update(SavePlanificacaoRequest $request, Planificacao $planificacao): PlanificacaoResource
    {
        Gate::authorize('update', $planificacao);

        return $this->resposta($this->planificacoes->guardar($planificacao->tipo, $request->safe()->except(['ficheiro', 'tipo', 'dados']), $request->file('ficheiro'), $request->user(), $planificacao));
    }

    public function destroy(Planificacao $planificacao): Response
    {
        Gate::authorize('delete', $planificacao);

        $this->planificacoes->eliminar($planificacao);

        return response()->noContent();
    }

    public function ficheiro(Planificacao $planificacao): StreamedResponse
    {
        Gate::authorize('view', $planificacao);
        abort_unless($planificacao->ficheiro_path && Storage::exists($planificacao->ficheiro_path), Response::HTTP_NOT_FOUND);

        return Storage::download($planificacao->ficheiro_path, $planificacao->ficheiro_nome);
    }

    /**
     * Lê um ficheiro Word ou PDF e devolve a proposta de documento (cabeçalho, texto, tabela e
     * sugestões de classe, disciplina e trimestre), para rever no formulário. Não grava nada.
     */
    public function extrair(ExtrairPlanificacaoRequest $request, ExtractorDocumento $extractor, InterpretadorPlanificacao $interpretador): JsonResponse
    {
        $blocos = $extractor->blocos($request->file('ficheiro'));
        $tipo = TipoPlanificacao::from($request->string('tipo'));

        return response()->json(['data' => [
            ...$interpretador->interpretar($tipo, $blocos),
            'texto_integral' => ExtractorDocumento::texto($blocos),
        ]]);
    }

    private function resposta(Planificacao $planificacao): PlanificacaoResource
    {
        return (new PlanificacaoResource($planificacao->load([
            'disciplina:id,nome', 'anoLectivo:id,ano', 'professor.user:id,name', 'turmas:id,nome', 'autor:id,name',
            'pai:id,tipo,titulo,data_inicio,data_fim', 'filhos:id,plano_pai_id,tipo,titulo,data,data_inicio',
            'quinzenal:id,titulo,data_inicio,data_fim,pasta_id',
        ])))->completo();
    }
}
