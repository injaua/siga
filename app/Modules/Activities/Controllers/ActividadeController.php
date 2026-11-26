<?php

namespace App\Modules\Activities\Controllers;

use App\Modules\Activities\Models\Actividade;
use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use App\Shared\Support\NaEscola;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Actividades escolares (culturais, desportivas, científicas, visitas de estudo…): planeamento,
 * participantes (alunos ou turmas inteiras) e relatório. O aluno e o encarregado vêem as do aluno.
 */
class ActividadeController extends Controller
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $aluno = $request->user()->isAreaAluno() ? AlunoRepresentado::doPedido($request) : null;

        return RegistoResource::collection(Actividade::query()
            ->with('responsavel:id,name')
            ->withCount('participantes')
            ->when($aluno !== null, fn ($query) => $query->where(fn ($sub) => $sub
                ->whereHas('participantes', fn ($p) => $p->whereKey($aluno->id))
                ->orWhereIn('estado', ['aprovada', 'realizada'])))
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')))
            ->when($request->filled('tipo'), fn ($query) => $query->where('tipo', $request->string('tipo')))
            ->when($request->filled('q'), fn ($query) => $query->where('titulo', 'like', '%'.$request->string('q').'%'))
            ->latest('inicio')
            ->paginate($request->integer('per_page', 20)));
    }

    public function show(Actividade $actividade): RegistoResource
    {
        return new RegistoResource($actividade->load(['responsavel:id,name', 'participantes.user:id,name']));
    }

    public function store(Request $request): RegistoResource
    {
        $actividade = Actividade::query()->create($this->validar($request));
        $this->auditoria->registar('actividade.criada', __('Actividade criada: :titulo', ['titulo' => $actividade->titulo]), $actividade);

        return new RegistoResource($actividade);
    }

    public function update(Request $request, Actividade $actividade): RegistoResource
    {
        $actividade->update($this->validar($request));

        return new RegistoResource($actividade);
    }

    public function destroy(Actividade $actividade): Response
    {
        $actividade->delete();

        return response()->noContent();
    }

    /**
     * Define os participantes: alunos indicados e/ou todos os alunos das turmas indicadas.
     */
    public function participantes(Request $request, Actividade $actividade): RegistoResource
    {
        $dados = $request->validate([
            'alunos' => ['sometimes', 'array'],
            'alunos.*' => ['integer', NaEscola::existe('alunos')],
            'turmas' => ['sometimes', 'array'],
            'turmas.*' => ['integer', NaEscola::existe('turmas')],
        ]);

        $daTurma = Matricula::query()->whereIn('turma_id', $dados['turmas'] ?? [])->where('estado', EstadoMatricula::Activa->value)->pluck('aluno_id');
        $actividade->participantes()->sync(collect($dados['alunos'] ?? [])->merge($daTurma)->unique()->values());

        return new RegistoResource($actividade->load('participantes.user:id,name')->loadCount('participantes'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request): array
    {
        return $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'tipo' => ['required', Rule::in(Actividade::TIPOS)],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'responsavel_id' => ['nullable', 'integer', NaEscola::utilizador()],
            'inicio' => ['required', 'date'],
            'fim' => ['nullable', 'date', 'after_or_equal:inicio'],
            'local' => ['nullable', 'string', 'max:255'],
            'orcamento' => ['nullable', 'numeric', 'min:0'],
            'estado' => ['required', Rule::in(Actividade::ESTADOS)],
            'relatorio' => ['nullable', 'string', 'max:20000'],
        ]);
    }
}
