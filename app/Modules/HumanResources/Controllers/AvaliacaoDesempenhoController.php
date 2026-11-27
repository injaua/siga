<?php

namespace App\Modules\HumanResources\Controllers;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Grades\Services\AvaliacaoService;
use App\Modules\HumanResources\Models\AvaliacaoDesempenho;
use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\Teachers\Models\Professor;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use App\Shared\Support\NaEscola;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/**
 * Avaliação de desempenho de professores e funcionários (critérios de 1 a 5, classificação de 0 a
 * 20 e menção), homologação pela direcção com premiação, consulta e comentário pelo avaliado, e o
 * quadro de honra dos melhores alunos.
 */
class AvaliacaoDesempenhoController extends Controller
{
    /**
     * @var array<string, array<string, string>>
     */
    public const CRITERIOS = [
        'professor' => [
            'planificacao' => 'Planificação e preparação das aulas',
            'leccionacao' => 'Qualidade da leccionação e domínio científico',
            'avaliacao' => 'Avaliação dos alunos e lançamento das notas nos prazos',
            'assiduidade' => 'Assiduidade e pontualidade',
            'relacao' => 'Relação com alunos, colegas e encarregados',
            'participacao' => 'Participação na vida da escola (reuniões, actividades, formação)',
        ],
        'funcionario' => [
            'qualidade' => 'Qualidade e rigor do trabalho',
            'produtividade' => 'Produtividade e cumprimento das tarefas',
            'assiduidade' => 'Assiduidade e pontualidade',
            'iniciativa' => 'Iniciativa e responsabilidade',
            'relacao' => 'Relação com a comunidade escolar',
            'normas' => 'Cumprimento das normas e orientações',
        ],
    ];

    public function __construct(private readonly AuditoriaService $auditoria) {}

    public function criterios(): JsonResponse
    {
        return response()->json(['data' => collect(self::CRITERIOS)->map(fn (array $lista) => collect($lista)->map(fn (string $rotulo) => __($rotulo)))]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = AvaliacaoDesempenho::query()
            ->with(['professor.user:id,name', 'funcionario:id,nome,cargo', 'avaliador:id,name', 'homologador:id,name'])
            ->when($request->filled('ano'), fn ($q) => $q->where('ano', $request->integer('ano')))
            ->when($request->input('tipo') === 'professor', fn ($q) => $q->whereNotNull('professor_id'))
            ->when($request->input('tipo') === 'funcionario', fn ($q) => $q->whereNotNull('funcionario_id'))
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->string('estado')))
            ->when($request->boolean('premiados'), fn ($q) => $q->where('premiado', true))
            // Com âmbito pedagógico, só as avaliações dos professores do âmbito.
            ->when(app(AmbitoPedagogico::class)->restrito($request->user(), 'desempenho.avaliar', 'desempenho.homologar'), fn ($q) => $q->whereHas('professor', fn ($p) => app(AmbitoPedagogico::class)->filtrarProfessores($p, $request->user(), 'desempenho.avaliar', 'desempenho.homologar')))
            ->orderByDesc('ano')->orderByDesc('classificacao');

        return RegistoResource::collection($this->paginar($query, $request));
    }

    public function store(Request $request): RegistoResource
    {
        $dados = $this->validar($request);
        // Com âmbito pedagógico, só avalia os professores do âmbito (e não os funcionários).
        if (app(AmbitoPedagogico::class)->restrito($request->user(), 'desempenho.avaliar')) {
            $professor = Professor::query()->find($dados['professor_id'] ?? 0);
            abort_unless($professor && app(AmbitoPedagogico::class)->abrangeProfessor($request->user(), $professor, 'desempenho.avaliar'), 403, __('Este professor não está no seu âmbito.'));
        }

        $repetida = AvaliacaoDesempenho::query()
            ->where($dados['professor_id'] ? 'professor_id' : 'funcionario_id', $dados['professor_id'] ?? $dados['funcionario_id'])
            ->where('ano', $dados['ano'])->where('trimestre', $dados['trimestre'] ?? null)->exists();
        if ($repetida) {
            throw ValidationException::withMessages(['ano' => __('Já existe uma avaliação desta pessoa neste período.')]);
        }

        $avaliacao = AvaliacaoDesempenho::query()->create([...$dados, 'avaliador_id' => $request->user()->id, 'estado' => 'concluida']);
        $this->auditoria->registar('desempenho.avaliado', __('Avaliação de desempenho registada (:mencao)', ['mencao' => $avaliacao->mencao]), $avaliacao);

        return new RegistoResource($avaliacao->load(['professor.user:id,name', 'funcionario:id,nome']));
    }

    public function update(Request $request, AvaliacaoDesempenho $avaliacao): RegistoResource
    {
        if ($avaliacao->estado === 'homologada') {
            throw ValidationException::withMessages(['estado' => __('A avaliação já foi homologada e não pode ser alterada.')]);
        }
        abort_unless($avaliacao->avaliador_id === $request->user()->id || $request->user()->temPermissao('desempenho.homologar'), 403);

        $avaliacao->update($this->validar($request));

        return new RegistoResource($avaliacao);
    }

    public function homologar(Request $request, AvaliacaoDesempenho $avaliacao): RegistoResource
    {
        $dados = $request->validate(['premiado' => ['sometimes', 'boolean'], 'premio' => ['nullable', 'required_if:premiado,true', 'string', 'max:255']]);

        $avaliacao->update([...$dados, 'estado' => 'homologada', 'homologado_por' => $request->user()->id, 'homologado_em' => now()]);
        $this->auditoria->registar('desempenho.homologado', __('Avaliação de desempenho homologada'), $avaliacao);

        return new RegistoResource($avaliacao);
    }

    /**
     * As avaliações da própria pessoa (como professor ou como funcionário).
     */
    public function minhas(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $funcionarios = Funcionario::query()->where('user_id', $user->id)->pluck('id');

        return RegistoResource::collection(AvaliacaoDesempenho::query()
            ->where(fn ($q) => $q->where('professor_id', $user->professor?->id ?? 0)->orWhereIn('funcionario_id', $funcionarios))
            ->with(['avaliador:id,name'])
            ->orderByDesc('ano')
            ->get());
    }

    /**
     * O avaliado toma conhecimento e pode deixar o seu comentário.
     */
    public function comentar(Request $request, AvaliacaoDesempenho $avaliacao): RegistoResource
    {
        $user = $request->user();
        $proprio = ($avaliacao->professor_id && $avaliacao->professor_id === $user->professor?->id)
            || ($avaliacao->funcionario_id && Funcionario::query()->whereKey($avaliacao->funcionario_id)->where('user_id', $user->id)->exists());
        abort_unless($proprio, 403);

        $avaliacao->update([...$request->validate(['comentario_avaliado' => ['nullable', 'string', 'max:3000']]), 'visto_em' => now()]);

        return new RegistoResource($avaliacao);
    }

    /**
     * Quadro de honra: os três melhores alunos (média global) de cada turma do ano corrente.
     */
    public function quadroHonra(Request $request, AvaliacaoService $avaliacoes, AmbitoPedagogico $ambito): JsonResponse
    {
        $ano = AnoLectivo::corrente();
        abort_if($ano === null, 422, __('Não há ano lectivo activo.'));

        $restrito = $ambito->restritoNaPedagogia($request->user());
        $chave = "quadro-honra.{$ano->escola_id}.{$ano->id}".($restrito ? ".utilizador{$request->user()->id}" : '');

        // Com âmbito pedagógico, só as turmas do âmbito.
        $dados = Cache::remember($chave, now()->addMinutes(15), fn () => Turma::query()
            ->where('ano_lectivo_id', $ano->id)->orderBy('classe')->orderBy('nome')
            ->when($restrito, fn ($q) => $ambito->filtrarTurmas($q, $request->user(), 'turmas.ver', 'alunos.ver', 'professores.ver', 'pautas.ver', 'horarios.ver'))
            ->with(['matriculas' => fn ($q) => $q->where('estado', EstadoMatricula::Activa->value)->with('aluno.user:id,name')])->get()
            ->map(function (Turma $turma) use ($avaliacoes) {
                // Médias de toda a turma calculadas de uma vez (e não aluno a aluno).
                $situacoes = $avaliacoes->situacoesDaTurma($turma);

                return [
                    'turma' => $turma->nome,
                    'classe' => $turma->classe,
                    'alunos' => $turma->matriculas->map(fn ($matricula) => [
                        'aluno' => $matricula->aluno->user?->name, 'numero_matricula' => $matricula->aluno->numero_matricula,
                        'media' => $situacoes[$matricula->aluno_id]['media_global'] ?? null, 'situacao' => $situacoes[$matricula->aluno_id]['situacao'] ?? null,
                    ])->filter(fn (array $a) => $a['media'] !== null)->sortByDesc('media')->take(3)->values(),
                ];
            })->filter(fn (array $t) => $t['alunos']->isNotEmpty())->values()->all());

        return response()->json(['data' => $dados]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request): array
    {
        $dados = $request->validate([
            'professor_id' => ['nullable', 'required_without:funcionario_id', 'prohibits:funcionario_id', 'integer', NaEscola::existe('professores')],
            'funcionario_id' => ['nullable', 'required_without:professor_id', 'integer', NaEscola::existe('funcionarios')],
            'ano' => ['required', 'integer', 'between:2000,2100'],
            'trimestre' => ['nullable', 'integer', 'between:1,3'],
            'criterios' => ['required', 'array'],
            'criterios.*' => ['required', 'integer', 'between:1,5'],
            'pontos_fortes' => ['nullable', 'string', 'max:3000'],
            'a_melhorar' => ['nullable', 'string', 'max:3000'],
        ]);

        $tipo = ! empty($dados['professor_id']) ? 'professor' : 'funcionario';
        $esperados = array_keys(self::CRITERIOS[$tipo]);
        if (array_diff($esperados, array_keys($dados['criterios'])) !== [] || array_diff(array_keys($dados['criterios']), $esperados) !== []) {
            throw ValidationException::withMessages(['criterios' => __('Pontue todos os critérios (de 1 a 5).')]);
        }

        $avaliado = $tipo === 'professor' ? Professor::query()->find($dados['professor_id'])?->user_id : Funcionario::query()->find($dados['funcionario_id'])?->user_id;
        if ($avaliado !== null && $avaliado === $request->user()->id) {
            throw ValidationException::withMessages([$tipo.'_id' => __('Ninguém pode avaliar o seu próprio desempenho.')]);
        }

        $classificacao = round(array_sum($dados['criterios']) / count($dados['criterios']) * 4, 1);

        return [
            ...$dados,
            'professor_id' => $dados['professor_id'] ?? null,
            'funcionario_id' => $dados['funcionario_id'] ?? null,
            'classificacao' => $classificacao,
            'mencao' => match (true) {
                $classificacao >= 18 => 'Excelente',
                $classificacao >= 15 => 'Muito Bom',
                $classificacao >= 12 => 'Bom',
                $classificacao >= 10 => 'Satisfatório',
                default => 'Insuficiente',
            },
        ];
    }
}
