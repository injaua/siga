<?php

namespace App\Modules\Planning\Controllers;

use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Planning\Enums\FuncaoPedagogica as Funcao;
use App\Modules\Planning\Models\FuncaoPedagogica;
use App\Modules\Planning\Requests\AtribuirFuncaoRequest;
use App\Modules\Planning\Services\FuncoesPedagogicasService;
use App\Modules\Teachers\Models\Professor;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Menu Funções: coordenadores do ciclo, coordenadores de classe, delegados de disciplina e
 * directores de turma. O Director Adjunto Pedagógico de cada ciclo vê e atribui as do seu ciclo.
 */
class FuncaoPedagogicaController extends Controller
{
    public function __construct(
        private readonly AmbitoPedagogico $ambito,
        private readonly FuncoesPedagogicasService $funcoes,
    ) {}

    /**
     * Quem tem a função indicada, no âmbito de quem pergunta.
     */
    public function index(Request $request): JsonResponse
    {
        $dados = $request->validate(['funcao' => ['required', Rule::in([Funcao::CoordenadorCiclo->value, Funcao::CoordenadorClasse->value, Funcao::DelegadoDisciplina->value, Funcao::DirectorTurma->value])]]);

        $lista = FuncaoPedagogica::query()
            ->where('funcao', $dados['funcao'])
            ->with(['user:id,name,email', 'user.professor:id,user_id', 'turma:id,nome,classe', 'disciplina:id,nome'])
            ->get()
            ->filter(fn (FuncaoPedagogica $funcao) => $this->ambito->abrangeFuncao($request->user(), $this->dados($funcao)))
            ->sortBy(fn (FuncaoPedagogica $funcao) => [$funcao->classe ?? $funcao->turma?->classe ?? 0, $funcao->turma?->nome, $funcao->disciplina?->nome, $funcao->user?->name])
            ->map(fn (FuncaoPedagogica $funcao) => [
                'id' => $funcao->id,
                'professor' => $funcao->user?->name,
                'professor_id' => $funcao->user?->professor?->id,
                'email' => $funcao->user?->email,
                'nivel' => $funcao->nivel?->value,
                'nivel_label' => $funcao->nivel?->label(),
                'ciclo' => $funcao->ciclo?->value,
                'ciclo_label' => $funcao->ciclo?->label(),
                'classe' => $funcao->classe,
                'turma' => $funcao->turma ? ['id' => $funcao->turma->id, 'nome' => $funcao->turma->nome, 'classe' => $funcao->turma->classe] : null,
                'disciplina' => $funcao->disciplina ? ['id' => $funcao->disciplina->id, 'nome' => $funcao->disciplina->nome] : null,
                'desde' => $funcao->created_at?->toDateString(),
            ])
            ->values();

        return response()->json(['data' => $lista]);
    }

    public function store(AtribuirFuncaoRequest $request): JsonResponse
    {
        $professor = Professor::query()->with('user')->findOrFail($request->integer('professor_id'));
        $funcao = $this->funcoes->acrescentar($professor->user, $request->validated('funcoes')[0]);

        return response()->json(['data' => ['id' => $funcao->id]], Response::HTTP_CREATED);
    }

    public function destroy(Request $request, FuncaoPedagogica $funcao): Response
    {
        abort_unless($this->ambito->abrangeFuncao($request->user(), $this->dados($funcao)), Response::HTTP_FORBIDDEN, __('Esta função não é do seu ciclo.'));

        $this->funcoes->retirar($funcao);

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function dados(FuncaoPedagogica $funcao): array
    {
        return ['funcao' => $funcao->funcao->value, 'nivel' => $funcao->nivel?->value, 'ciclo' => $funcao->ciclo?->value, 'classe' => $funcao->classe, 'turma_id' => $funcao->turma_id];
    }
}
