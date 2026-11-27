<?php

namespace App\Modules\Academic\Controllers;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Requests\SaveTurmaRequest;
use App\Modules\Academic\Resources\TurmaResource;
use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Academic\Services\EstruturaEnsinoService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TurmaController extends Controller
{
    /**
     * Turmas do ano lectivo (por omissão o corrente), opcionalmente de um nível de ensino e ciclo.
     */
    public function __construct(private readonly AmbitoPedagogico $ambito) {}

    /**
     * Turmas do ano lectivo (por omissão o corrente), opcionalmente de um nível de ensino e ciclo.
     * Quem tem um âmbito pedagógico (ciclo, classe, turma ou disciplina) só vê as suas.
     */
    public function index(Request $request, EstruturaEnsinoService $ensino): AnonymousResourceCollection
    {
        $anoLectivoId = $request->integer('ano_lectivo_id') ?: AnoLectivo::corrente()?->id;
        $classesDoEnsino = $request->filled('nivel_ensino') ? $ensino->classesDe($request->string('nivel_ensino'), $request->integer('ciclo') ?: null) : null;

        return TurmaResource::collection(
            Turma::query()
                ->with('anoLectivo')
                ->withCount(['matriculasActivas', 'turmaDisciplinas'])
                ->when($anoLectivoId, fn ($query) => $query->where('ano_lectivo_id', $anoLectivoId))
                ->when($classesDoEnsino !== null, fn ($query) => $query->whereIn('classe', $classesDoEnsino))
                ->tap(fn ($query) => $this->ambito->filtrarTurmas($query, $request->user(), 'turmas.ver'))
                ->orderBy('classe')
                ->orderBy('nome')
                ->get()
        );
    }

    /**
     * Cria a turma e, opcionalmente, associa logo as disciplinas do plano de estudos.
     */
    public function store(SaveTurmaRequest $request): TurmaResource
    {
        $this->exigirClasse($request, (int) $request->validated('classe'));

        $turma = DB::transaction(function () use ($request) {
            $turma = Turma::query()->create(Arr::except($request->validated(), 'disciplina_ids'));

            foreach ($request->validated('disciplina_ids', []) as $disciplinaId) {
                $turma->turmaDisciplinas()->create(['disciplina_id' => $disciplinaId]);
            }

            return $turma;
        });

        return new TurmaResource($turma->load('anoLectivo')->loadCount(['matriculasActivas', 'turmaDisciplinas']));
    }

    public function show(Request $request, Turma $turma): TurmaResource
    {
        abort_unless($this->ambito->abrangeTurma($request->user(), $turma, 'turmas.ver'), Response::HTTP_FORBIDDEN, __('Esta turma não está no seu âmbito.'));

        return new TurmaResource($turma->load([
            'anoLectivo',
            // O delegado de disciplina vê, na turma, só a sua disciplina.
            'turmaDisciplinas' => fn ($query) => $query->with(['disciplina', 'professor.user'])->withCount(['aulas', 'horarios'])
                ->tap(fn ($q) => $this->ambito->filtrarTurmaDisciplinas($q, $request->user(), 'turmas.ver')),
            'matriculasActivas' => fn ($query) => $query->with('aluno.user'),
        ])->loadCount(['matriculasActivas', 'turmaDisciplinas']));
    }

    public function update(SaveTurmaRequest $request, Turma $turma): TurmaResource
    {
        $this->exigirClasse($request, $turma->classe);
        $this->exigirClasse($request, (int) ($request->validated('classe') ?? $turma->classe));
        $turma->update(Arr::except($request->validated(), 'disciplina_ids'));

        return new TurmaResource($turma->load('anoLectivo')->loadCount(['matriculasActivas', 'turmaDisciplinas']));
    }

    public function destroy(Request $request, Turma $turma): Response
    {
        $this->exigirClasse($request, $turma->classe);

        if ($turma->matriculas()->exists()) {
            throw ValidationException::withMessages(['turma' => __('Não é possível eliminar uma turma com alunos matriculados.')]);
        }

        $turma->delete();

        return response()->noContent();
    }

    /**
     * O Director Adjunto Pedagógico de um ciclo só cria e altera turmas das classes do ciclo.
     */
    private function exigirClasse(Request $request, int $classe): void
    {
        if (! $this->ambito->abrangeClasse($request->user(), $classe, 'turmas.gerir')) {
            throw ValidationException::withMessages(['classe' => __('A :n.ª classe não está no seu âmbito.', ['n' => $classe])]);
        }
    }
}
