<?php

namespace App\Modules\Students\Controllers;

use App\Modules\Students\Models\Aluno;
use App\Modules\Students\Models\Encarregado;
use App\Modules\Students\Requests\SaveEncarregadoRequest;
use App\Modules\Students\Resources\EncarregadoResource;
use App\Modules\Students\Services\EncarregadoService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Encarregados de educação: gestão na ficha do aluno e lista de educandos do próprio encarregado.
 */
class EncarregadoController extends Controller
{
    public function __construct(private readonly EncarregadoService $encarregados) {}

    /**
     * Educandos do encarregado autenticado, com a turma do ano lectivo corrente.
     */
    public function educandos(Request $request): JsonResponse
    {
        $educandos = $request->user()->alunosRepresentados()->load('matriculaActual.turma');

        return response()->json(['data' => $educandos->map(fn (Aluno $aluno) => [
            'id' => $aluno->id,
            'name' => $aluno->user->name,
            'numero_matricula' => $aluno->numero_matricula,
            'parentesco' => $aluno->pivot?->parentesco,
            'turma' => $aluno->matriculaActual?->turma ? [
                'id' => $aluno->matriculaActual->turma->id,
                'nome' => $aluno->matriculaActual->turma->nome,
                'classe' => $aluno->matriculaActual->turma->classe,
            ] : null,
        ])->values()]);
    }

    public function index(Aluno $aluno): AnonymousResourceCollection
    {
        return EncarregadoResource::collection(
            $aluno->encarregados()->with('user')->withCount('educandos')->get()
        );
    }

    public function store(SaveEncarregadoRequest $request, Aluno $aluno): JsonResponse
    {
        $encarregado = $this->encarregados->vincular($aluno, $request->validated());

        return (new EncarregadoResource($this->comPivot($aluno, $encarregado)))->response()->setStatusCode(201);
    }

    public function update(SaveEncarregadoRequest $request, Aluno $aluno, Encarregado $encarregado): EncarregadoResource
    {
        abort_unless($aluno->encarregados()->whereKey($encarregado->id)->exists(), 404);

        $this->encarregados->actualizar($aluno, $encarregado, $request->validated());

        return new EncarregadoResource($this->comPivot($aluno, $encarregado));
    }

    /**
     * Desassocia o encarregado deste aluno; a conta mantém-se (pode ter outros educandos).
     */
    public function destroy(Aluno $aluno, Encarregado $encarregado): Response
    {
        $aluno->encarregados()->detach($encarregado->id);

        return response()->noContent();
    }

    private function comPivot(Aluno $aluno, Encarregado $encarregado): Encarregado
    {
        return $aluno->encarregados()->with('user')->withCount('educandos')->findOrFail($encarregado->id);
    }
}
