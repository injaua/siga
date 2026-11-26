<?php

namespace App\Modules\HumanResources\Controllers;

use App\Modules\HumanResources\Models\Ausencia;
use App\Modules\HumanResources\Models\Candidatura;
use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\HumanResources\Models\ProcessamentoSalarial;
use App\Modules\HumanResources\Requests\RhRequest;
use App\Modules\HumanResources\Services\AusenciaService;
use App\Modules\HumanResources\Services\RecrutamentoService;
use App\Modules\HumanResources\Services\SalarioService;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Recursos humanos: candidaturas e contratação, férias, dispensas e licenças, salários e a área
 * pessoal do funcionário (os seus pedidos e recibos).
 */
class RecursosHumanosController extends Controller
{
    public function __construct(
        private readonly AusenciaService $ausencias,
        private readonly SalarioService $salarios,
        private readonly RecrutamentoService $recrutamento,
    ) {}

    public function candidaturas(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection(Candidatura::query()
            ->with('vaga:id,titulo,cargo')
            ->when($request->filled('vaga_id'), fn ($query) => $query->where('vaga_id', $request->integer('vaga_id')))
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')))
            ->latest('id')
            ->paginate($request->integer('per_page', 20)));
    }

    public function candidatar(RhRequest $request): RegistoResource
    {
        $candidatura = Candidatura::query()->create($request->safe()->except('cv'));

        if ($request->hasFile('cv')) {
            $candidatura->update([
                'cv_path' => $request->file('cv')->store("rh/candidaturas/{$candidatura->escola_id}"),
                'nome_original' => $request->file('cv')->getClientOriginalName(),
            ]);
        }

        return new RegistoResource($candidatura->load('vaga:id,titulo'));
    }

    public function actualizarCandidatura(RhRequest $request, Candidatura $candidatura): RegistoResource
    {
        if ($candidatura->estado === 'contratada') {
            throw ValidationException::withMessages(['estado' => __('O candidato já foi contratado.')]);
        }

        $candidatura->update($request->validated());

        return new RegistoResource($candidatura);
    }

    public function curriculo(Candidatura $candidatura): StreamedResponse
    {
        abort_if($candidatura->cv_path === null, Response::HTTP_NOT_FOUND);

        return Storage::download($candidatura->cv_path, $candidatura->nome_original);
    }

    public function contratar(RhRequest $request, Candidatura $candidatura): RegistoResource
    {
        return new RegistoResource($this->recrutamento->contratar($candidatura, $request->validated()));
    }

    public function listaAusencias(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection(Ausencia::query()
            ->with(['funcionario:id,nome,cargo', 'decisor:id,name'])
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')))
            ->when($request->filled('tipo'), fn ($query) => $query->where('tipo', $request->string('tipo')))
            ->when($request->filled('funcionario_id'), fn ($query) => $query->where('funcionario_id', $request->integer('funcionario_id')))
            ->latest('inicio')
            ->paginate($request->integer('per_page', 20)));
    }

    /**
     * Registo pelos RH (com "aprovar", fica logo aprovada).
     */
    public function registarAusencia(RhRequest $request): RegistoResource
    {
        $funcionario = Funcionario::query()->findOrFail($request->integer('funcionario_id'));

        return new RegistoResource($this->ausencias->pedir($funcionario, $request->safe()->only(['tipo', 'inicio', 'fim', 'motivo']), $request->user(), $request->boolean('aprovar')));
    }

    public function decidir(RhRequest $request, Ausencia $ausencia): RegistoResource
    {
        return new RegistoResource($this->ausencias->decidir($ausencia, $request->boolean('aprovada'), $request->validated('observacao'), $request->user()));
    }

    public function processamentos(): AnonymousResourceCollection
    {
        return RegistoResource::collection(ProcessamentoSalarial::query()->withCount('recibos')->latest('referencia')->get());
    }

    public function processamento(ProcessamentoSalarial $processamento): RegistoResource
    {
        return new RegistoResource($processamento->load('recibos.funcionario:id,nome,cargo,nib,banco'));
    }

    public function processar(RhRequest $request): RegistoResource
    {
        return new RegistoResource($this->salarios->processar($request->validated('referencia'), $request->user()->id)->load('recibos.funcionario:id,nome,cargo'));
    }

    public function fechar(Request $request, ProcessamentoSalarial $processamento): RegistoResource
    {
        return new RegistoResource($this->salarios->fechar($processamento, $request->user()->id));
    }

    /**
     * Área pessoal: o funcionário associado ao utilizador, as suas ausências e os recibos dos
     * processamentos já fechados.
     */
    public function eu(Request $request): JsonResponse
    {
        $funcionario = $this->funcionarioDe($request);

        return response()->json(['data' => [
            'funcionario' => $funcionario?->only(['id', 'nome', 'cargo', 'departamento', 'data_admissao', 'tipo_vinculo']),
            'ausencias' => $funcionario?->ausencias()->latest('inicio')->get() ?? [],
            'recibos' => $funcionario
                ? $funcionario->recibos()
                    ->whereHas('processamento', fn ($query) => $query->where('estado', 'fechado'))
                    ->with('processamento:id,referencia')
                    ->latest('id')
                    ->get()
                : [],
        ]]);
    }

    public function pedirAusencia(RhRequest $request): RegistoResource
    {
        $funcionario = $this->funcionarioDe($request) ?? abort(Response::HTTP_NOT_FOUND, __('A sua conta não está associada a uma ficha de funcionário.'));

        return new RegistoResource($this->ausencias->pedir($funcionario, $request->validated(), $request->user()));
    }

    public function cancelarAusencia(Request $request, Ausencia $ausencia): Response
    {
        abort_unless($ausencia->funcionario_id === $this->funcionarioDe($request)?->id && $ausencia->estado === 'pedida', Response::HTTP_FORBIDDEN);

        $ausencia->update(['estado' => 'cancelada']);

        return response()->noContent();
    }

    private function funcionarioDe(Request $request): ?Funcionario
    {
        return Funcionario::query()->where('user_id', $request->user()->id)->first();
    }
}
