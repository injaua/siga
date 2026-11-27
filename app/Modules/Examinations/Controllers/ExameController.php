<?php

namespace App\Modules\Examinations\Controllers;

use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Examinations\Models\Exame;
use App\Modules\Examinations\Models\InscricaoExame;
use App\Modules\Examinations\Requests\ExameRequest;
use App\Modules\Examinations\Services\ExameService;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Exames: calendário, vigilantes, inscrições, presenças, ocorrências e notas; o aluno e o
 * encarregado consultam os exames do aluno.
 */
class ExameController extends Controller
{
    public function __construct(private readonly ExameService $exames) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        return RegistoResource::collection(Exame::query()
            ->with(['disciplina:id,nome', 'vigilantes.user:id,name'])
            ->withCount('inscricoes')
            ->when(! $user->temPermissao('exames.ver', 'exames.gerir'), fn ($query) => $query->whereHas('vigilantes', fn ($v) => $v->whereKey($user->professor?->id ?? 0)))
            // Com âmbito pedagógico, só os exames das classes (e disciplina) do âmbito.
            ->tap(fn ($query) => app(AmbitoPedagogico::class)->filtrarPorClasseEDisciplina($query, $user, 'exames.ver', 'exames.gerir'))
            ->when($request->filled('classe'), fn ($query) => $query->where('classe', $request->integer('classe')))
            ->when($request->filled('epoca'), fn ($query) => $query->where('epoca', $request->string('epoca')))
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')))
            ->when($request->filled('inicio'), fn ($query) => $query->whereDate('data', '>=', $request->date('inicio')))
            ->when($request->filled('fim'), fn ($query) => $query->whereDate('data', '<=', $request->date('fim')))
            ->orderBy('data')
            ->orderBy('hora_inicio')
            ->paginate($request->integer('per_page', 30)));
    }

    public function store(ExameRequest $request): RegistoResource
    {
        $this->exigirClasse($request, (int) $request->validated('classe'));

        return $this->resposta($this->exames->guardar($request->safe()->except('vigilantes'), $request->validated('vigilantes', [])));
    }

    public function update(ExameRequest $request, Exame $exame): RegistoResource
    {
        $this->exigirClasse($request, $exame->classe);
        $this->exigirClasse($request, (int) $request->validated('classe'));

        return $this->resposta($this->exames->guardar($request->safe()->except('vigilantes'), $request->validated('vigilantes', $exame->vigilantes()->pluck('professores.id')->all()), $exame));
    }

    public function destroy(Request $request, Exame $exame): Response
    {
        $this->exigirClasse($request, $exame->classe);

        $exame->delete();

        return response()->noContent();
    }

    public function inscrever(Request $request, Exame $exame): JsonResponse
    {
        $this->exigirClasse($request, $exame->classe);

        return response()->json(['data' => ['inscritos' => $this->exames->inscreverAlunos($exame), 'total' => $exame->inscricoes()->count()]]);
    }

    public function inscricoes(Request $request, Exame $exame): AnonymousResourceCollection
    {
        $this->garantirAcesso($request, $exame);

        return RegistoResource::collection($exame->inscricoes()->with('aluno.user:id,name')->get()->sortBy('aluno.user.name')->values());
    }

    public function resultados(ExameRequest $request, Exame $exame): JsonResponse
    {
        $this->garantirAcesso($request, $exame);
        $this->exames->registarResultados($exame, $request->validated('linhas'), $request->user());

        return response()->json(['data' => ['estado' => $exame->refresh()->estado]]);
    }

    /**
     * Exames do aluno (o próprio ou o educando), com a nota quando o exame já foi realizado.
     */
    public function meus(Request $request): AnonymousResourceCollection
    {
        $aluno = AlunoRepresentado::doPedido($request);

        return RegistoResource::collection(InscricaoExame::query()
            ->where('aluno_id', $aluno?->id ?? 0)
            ->with('exame.disciplina:id,nome')
            ->get()
            ->each(fn (InscricaoExame $inscricao) => $inscricao->exame->estado !== 'realizado' ? $inscricao->setAttribute('nota', null) : null)
            ->sortBy('exame.data')
            ->values());
    }

    private function garantirAcesso(Request $request, Exame $exame): void
    {
        abort_unless($request->user()->temPermissao('exames.gerir') || $this->exames->isVigilante($exame, $request->user()), Response::HTTP_FORBIDDEN);
    }

    private function resposta(Exame $exame): RegistoResource
    {
        return new RegistoResource($exame->load(['disciplina:id,nome', 'vigilantes.user:id,name'])->loadCount('inscricoes'));
    }

    /**
     * Quem gere exames com âmbito pedagógico (Director Adjunto de um ciclo) só os das classes do ciclo.
     */
    private function exigirClasse(Request $request, int $classe): void
    {
        abort_unless(app(AmbitoPedagogico::class)->abrangeClasse($request->user(), $classe, 'exames.gerir'), 403, __('A :n.ª classe não está no seu âmbito.', ['n' => $classe]));
    }
}
