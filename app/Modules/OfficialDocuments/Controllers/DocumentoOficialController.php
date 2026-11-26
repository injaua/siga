<?php

namespace App\Modules\OfficialDocuments\Controllers;

use App\Modules\OfficialDocuments\Models\DocumentoOficial;
use App\Modules\OfficialDocuments\Models\ModeloDocumento;
use App\Modules\OfficialDocuments\Services\DocumentoOficialService;
use App\Modules\Students\Models\Aluno;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use App\Shared\Support\NaEscola;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Emissão, aprovação, anulação, impressão e verificação dos documentos oficiais, e os modelos
 * editáveis de cada tipo de documento.
 */
class DocumentoOficialController extends Controller
{
    public function __construct(private readonly DocumentoOficialService $documentos) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection($this->paginar(DocumentoOficial::query()
            ->with(['aluno.user:id,name', 'emissor:id,name', 'aprovador:id,name'])
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')))
            ->when($request->filled('tipo'), fn ($query) => $query->where('tipo', $request->string('tipo')))
            ->when($request->filled('aluno_id'), fn ($query) => $query->where('aluno_id', $request->integer('aluno_id')))
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($sub) => $sub->where('numero', 'like', '%'.$request->string('q').'%')
                ->orWhereHas('aluno.user', fn ($user) => $user->where('name', 'like', '%'.$request->string('q').'%'))))
            ->latest('id'), $request));
    }

    public function store(Request $request): RegistoResource
    {
        $dados = $request->validate([
            'aluno_id' => ['required', 'integer', NaEscola::existe('alunos')],
            'tipo' => ['required', Rule::in(array_keys(DocumentoOficialService::MODELOS_PADRAO))],
            'finalidade' => ['nullable', 'string', 'max:255'],
            'escola_destino' => ['nullable', 'string', 'max:255'],
        ]);

        $documento = $this->documentos->emitir(Aluno::query()->findOrFail($dados['aluno_id']), $dados['tipo'], $dados, $request->user());

        return new RegistoResource($documento->load(['aluno.user:id,name', 'emissor:id,name', 'aprovador:id,name']));
    }

    public function aprovar(Request $request, DocumentoOficial $documento): RegistoResource
    {
        return new RegistoResource($this->documentos->aprovar($documento, $request->user())->load(['aluno.user:id,name', 'aprovador:id,name']));
    }

    public function anular(Request $request, DocumentoOficial $documento): RegistoResource
    {
        $dados = $request->validate(['motivo' => ['required', 'string', 'max:255']]);

        return new RegistoResource($this->documentos->anular($documento, $dados['motivo']));
    }

    /**
     * Página para imprimir: a secretaria e a direcção vêem todos; o aluno e o encarregado apenas
     * os documentos emitidos do aluno.
     */
    public function imprimir(Request $request, DocumentoOficial $documento): Response
    {
        $gestao = $request->user()->temPermissao('documentos.emitir', 'documentos.aprovar');
        $proprio = $documento->estado === 'emitido' && $documento->aluno_id === AlunoRepresentado::doPedido($request)?->id;

        abort_unless($gestao || $proprio, 403);

        return response($this->documentos->html($documento))->header('Content-Type', 'text/html; charset=UTF-8');
    }

    /**
     * Modelos de cada tipo (o da escola ou o modelo por omissão) e os marcadores disponíveis.
     */
    public function modelos(): JsonResponse
    {
        $proprios = ModeloDocumento::query()->get()->keyBy('tipo');

        return response()->json(['data' => [
            'modelos' => collect(DocumentoOficialService::MODELOS_PADRAO)->map(fn (array $padrao, string $tipo) => [
                'tipo' => $tipo,
                'titulo' => $proprios[$tipo]->titulo ?? $padrao['titulo'],
                'corpo' => $proprios[$tipo]->corpo ?? $padrao['corpo'],
                'rodape' => $proprios[$tipo]->rodape ?? null,
                'personalizado' => isset($proprios[$tipo]),
            ])->values(),
            'marcadores' => DocumentoOficialService::MARCADORES,
        ]]);
    }

    public function guardarModelo(Request $request, string $tipo): RegistoResource
    {
        abort_unless(array_key_exists($tipo, DocumentoOficialService::MODELOS_PADRAO), 404);

        $dados = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'corpo' => ['required', 'string', 'max:20000'],
            'rodape' => ['nullable', 'string', 'max:2000'],
        ]);

        return new RegistoResource(ModeloDocumento::query()->updateOrCreate(['tipo' => $tipo], [...$dados, 'activo' => true]));
    }

    public function reporModelo(string $tipo): Response
    {
        ModeloDocumento::query()->where('tipo', $tipo)->delete();

        return response()->noContent();
    }

    /**
     * Verificação pública da autenticidade (sem sessão).
     */
    public function verificar(string $codigo): JsonResponse
    {
        $resultado = $this->documentos->verificar($codigo);

        return $resultado === null
            ? response()->json(['message' => __('Não existe nenhum documento com este código.')], 404)
            : response()->json(['data' => $resultado]);
    }
}
