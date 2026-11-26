<?php

namespace App\Modules\Transport\Controllers;

use App\Modules\Students\Models\Aluno;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Modules\Transport\Models\InscricaoTransporte;
use App\Modules\Transport\Models\Rota;
use App\Modules\Transport\Models\Viatura;
use App\Modules\Transport\Services\TransporteService;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use App\Shared\Support\NaEscola;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Alunos inscritos nas rotas, alertas das viaturas (seguro e inspecção) e a rota do aluno.
 */
class InscricaoTransporteController extends Controller
{
    public function __construct(private readonly TransporteService $transporte) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection(InscricaoTransporte::query()
            ->with(['aluno.user:id,name', 'aluno.matriculaActual.turma:id,nome', 'rota:id,nome'])
            ->when($request->filled('rota_id'), fn ($query) => $query->where('rota_id', $request->integer('rota_id')))
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')))
            ->latest('id')
            ->paginate($request->integer('per_page', 30)));
    }

    public function store(Request $request): RegistoResource
    {
        $dados = $request->validate([
            'rota_id' => ['required', 'integer', NaEscola::existe('rotas_transporte')],
            'aluno_id' => ['required', 'integer', NaEscola::existe('alunos')],
            'paragem' => ['nullable', 'string', 'max:255'],
        ]);

        return new RegistoResource($this->transporte->inscrever(Rota::query()->findOrFail($dados['rota_id']), Aluno::query()->findOrFail($dados['aluno_id']), $dados['paragem'] ?? null)
            ->load(['aluno.user:id,name', 'rota:id,nome']));
    }

    public function update(Request $request, InscricaoTransporte $inscricao): RegistoResource
    {
        $inscricao->update($request->validate([
            'paragem' => ['nullable', 'string', 'max:255'],
            'estado' => ['required', Rule::in(InscricaoTransporte::ESTADOS)],
        ]));

        return new RegistoResource($inscricao);
    }

    public function destroy(InscricaoTransporte $inscricao): Response
    {
        $inscricao->delete();

        return response()->noContent();
    }

    /**
     * Viaturas com o seguro ou a inspecção vencidos ou a vencer nos próximos 30 dias.
     */
    public function alertas(): JsonResponse
    {
        $limite = today()->addDays(30);

        return response()->json(['data' => Viatura::query()
            ->where(fn ($query) => $query->whereDate('seguro_valido_ate', '<=', $limite)->orWhereDate('inspeccao_valida_ate', '<=', $limite))
            ->orderBy('matricula')
            ->get()]);
    }

    /**
     * A rota do aluno (o próprio ou o educando do encarregado).
     */
    public function meu(Request $request): JsonResponse
    {
        $aluno = AlunoRepresentado::doPedido($request);
        $inscricao = InscricaoTransporte::query()
            ->where('aluno_id', $aluno?->id ?? 0)
            ->where('estado', 'activa')
            ->with(['rota.viatura:id,matricula,marca,modelo', 'rota.motorista:id,nome,contacto'])
            ->first();

        return response()->json(['data' => $inscricao]);
    }
}
