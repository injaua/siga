<?php

namespace App\Modules\Academic\Controllers;

use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Academic\Requests\SaveTurmaDisciplinaRequest;
use App\Modules\Academic\Resources\TurmaDisciplinaResource;
use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Shared\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TurmaDisciplinaController extends Controller
{
    /**
     * Lista as turmas/disciplinas visíveis ao utilizador (professor: as suas; aluno: as da sua turma;
     * encarregado: as do educando escolhido).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return TurmaDisciplinaResource::collection(
            TurmaDisciplina::query()
                ->visivelPara($request->user(), AlunoRepresentado::doPedido($request))
                // Quem supervisiona com âmbito pedagógico vê só as do âmbito.
                ->tap(fn ($query) => app(AmbitoPedagogico::class)->filtrarTurmaDisciplinas($query, $request->user(), 'pedagogico.supervisionar', 'pautas.ver'))
                ->whereHas('turma.anoLectivo', fn ($query) => $query->where('activo', true))
                ->with(['turma' => fn ($query) => $query->withCount('matriculasActivas'), 'disciplina', 'professor.user'])
                ->withCount('aulas')
                ->get()
                ->sortBy([['turma.classe', 'asc'], ['turma.nome', 'asc'], ['disciplina.nome', 'asc']])
                ->values()
        );
    }

    public function show(TurmaDisciplina $turmaDisciplina): TurmaDisciplinaResource
    {
        Gate::authorize('view', $turmaDisciplina);

        return new TurmaDisciplinaResource($turmaDisciplina->load([
            'turma' => fn ($query) => $query->withCount('matriculasActivas'),
            'disciplina',
            'professor.user',
            'aulas' => fn ($query) => $query->withCount(['conteudos', 'materiais', 'tarefas', 'presencas'])->orderByDesc('data'),
        ]));
    }

    public function store(SaveTurmaDisciplinaRequest $request): TurmaDisciplinaResource
    {
        $this->exigirTurma($request, Turma::query()->findOrFail($request->integer('turma_id')));

        $turmaDisciplina = TurmaDisciplina::query()->create($request->validated());

        return new TurmaDisciplinaResource($turmaDisciplina->load(['disciplina', 'professor.user']));
    }

    /**
     * Atribui (ou retira) o professor da disciplina na turma.
     */
    public function update(SaveTurmaDisciplinaRequest $request, TurmaDisciplina $turmaDisciplina): TurmaDisciplinaResource
    {
        $this->exigirTurma($request, $turmaDisciplina->turma);

        $turmaDisciplina->update($request->validated());

        return new TurmaDisciplinaResource($turmaDisciplina->load(['disciplina', 'professor.user']));
    }

    public function destroy(Request $request, TurmaDisciplina $turmaDisciplina): Response
    {
        $this->exigirTurma($request, $turmaDisciplina->turma);

        if ($turmaDisciplina->aulas()->exists() || $turmaDisciplina->notas()->exists()) {
            throw ValidationException::withMessages([
                'turma_disciplina' => __('Já existem aulas ou notas registadas para esta disciplina na turma.'),
            ]);
        }

        $turmaDisciplina->delete();

        return response()->noContent();
    }

    /**
     * Quem atribui disciplinas e professores com um âmbito (Director Adjunto Pedagógico de um
     * ciclo) só o faz nas turmas desse âmbito.
     */
    private function exigirTurma(Request $request, Turma $turma): void
    {
        abort_unless(app(AmbitoPedagogico::class)->abrangeClasse($request->user(), $turma->classe, 'atribuicoes.gerir'), Response::HTTP_FORBIDDEN, __('Esta turma não está no seu âmbito.'));
    }
}
