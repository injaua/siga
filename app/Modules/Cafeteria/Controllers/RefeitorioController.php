<?php

namespace App\Modules\Cafeteria\Controllers;

use App\Modules\Cafeteria\Models\Ementa;
use App\Modules\Cafeteria\Models\RefeicaoServida;
use App\Modules\Identity\Models\User;
use App\Modules\Students\Models\Aluno;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * Refeitório: ementa da semana e registo das refeições servidas (controlo de senhas).
 */
class RefeitorioController extends Controller
{
    /**
     * Ementa de uma semana (por omissão, a actual), para todos os que consultam o refeitório.
     */
    public function semana(Request $request): AnonymousResourceCollection
    {
        $inicio = ($request->filled('data') ? $request->date('data') : today())->startOfWeek();

        return RegistoResource::collection(Ementa::query()
            ->whereBetween('data', [$inicio->toDateString(), $inicio->copy()->endOfWeek()->toDateString()])
            ->withCount('servidas')
            ->orderBy('data')
            ->get());
    }

    public function servidas(Ementa $ementa): AnonymousResourceCollection
    {
        return RegistoResource::collection($ementa->servidas()->with('user:id,name')->latest('id')->get());
    }

    /**
     * Regista a refeição de uma pessoa, identificada pelo id ou pelo número de matrícula do aluno.
     *
     * @throws ValidationException
     */
    public function servir(Request $request, Ementa $ementa): RegistoResource
    {
        $dados = $request->validate([
            'user_id' => ['required_without:numero_matricula', 'nullable', 'integer'],
            'numero_matricula' => ['required_without:user_id', 'nullable', 'string', 'max:30'],
            'pago' => ['sometimes', 'boolean'],
        ]);

        $user = filled($dados['numero_matricula'] ?? null)
            ? Aluno::query()->where('numero_matricula', $dados['numero_matricula'])->first()?->user
            : User::query()->where('entidade_id', $ementa->escola_id)->find($dados['user_id']);

        if ($user === null) {
            throw ValidationException::withMessages(['numero_matricula' => __('Pessoa não encontrada nesta escola.')]);
        }

        if ($ementa->servidas()->where('user_id', $user->id)->exists()) {
            throw ValidationException::withMessages(['numero_matricula' => __(':nome já recebeu esta refeição.', ['nome' => $user->name])]);
        }

        return new RegistoResource($ementa->servidas()->create([
            'user_id' => $user->id,
            'pago' => $dados['pago'] ?? false,
            'registado_por' => $request->user()->id,
        ])->load('user:id,name'));
    }

    public function anular(RefeicaoServida $refeicao): Response
    {
        abort_unless(Ementa::query()->whereKey($refeicao->ementa_id)->exists(), Response::HTTP_NOT_FOUND);

        $refeicao->delete();

        return response()->noContent();
    }

    /**
     * Refeições servidas por dia e por refeição num período (para o planeamento das compras).
     */
    public function resumo(Request $request): JsonResponse
    {
        $inicio = $request->filled('inicio') ? $request->date('inicio') : today()->startOfMonth();
        $fim = $request->filled('fim') ? $request->date('fim') : today();

        return response()->json(['data' => Ementa::query()
            ->whereBetween('data', [$inicio->toDateString(), $fim->toDateString()])
            ->withCount(['servidas', 'servidas as pagas_count' => fn ($query) => $query->where('pago', true)])
            ->orderBy('data')
            ->get(['id', 'data', 'refeicao', 'prato', 'preco'])]);
    }
}
