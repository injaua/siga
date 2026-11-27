<?php

namespace App\Modules\IndividualRecords\Controllers;

use App\Modules\IndividualRecords\Enums\TipoProcesso;
use App\Modules\IndividualRecords\Models\DocumentoProcessoIndividual;
use App\Modules\IndividualRecords\Requests\CarregarDocumentosProcessoRequest;
use App\Modules\IndividualRecords\Services\ProcessoIndividualService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Processos individuais: pastas dos alunos, professores e funcionários, a subpasta de cada
 * pessoa e os documentos que nela se carregam.
 */
class ProcessoIndividualController extends Controller
{
    public function __construct(private readonly ProcessoIndividualService $processos) {}

    /**
     * Subpastas (pessoas) de uma das três pastas.
     */
    public function index(Request $request, TipoProcesso $tipo): JsonResponse
    {
        $pagina = $this->processos->pessoas($tipo, $request->string('q')->trim()->toString() ?: null, min($request->integer('per_page', 30), 100));

        return response()->json([
            'data' => $pagina->items(),
            'meta' => ['current_page' => $pagina->currentPage(), 'last_page' => $pagina->lastPage(), 'per_page' => $pagina->perPage(), 'total' => $pagina->total(), 'from' => $pagina->firstItem(), 'to' => $pagina->lastItem()],
            'pasta' => ['tipo' => $tipo->value, 'nome' => $tipo->label()],
        ]);
    }

    /**
     * A subpasta de uma pessoa, com os documentos do processo.
     */
    public function show(TipoProcesso $tipo, int $pessoa): JsonResponse
    {
        $registo = $this->processos->pessoa($tipo, $pessoa);
        $documentos = DocumentoProcessoIndividual::query()
            ->whereMorphedTo('pessoa', $registo)
            ->with('autor:id,name')
            ->latest('id')
            ->get();

        return response()->json(['data' => [
            'id' => $registo->getKey(),
            'nome' => $this->processos->nome($registo),
            'detalhe' => $this->processos->detalhe($registo),
            'pasta' => $this->processos->pasta($registo),
            'tipo' => ['value' => $tipo->value, 'label' => $tipo->label()],
            'documentos' => $documentos,
        ]]);
    }

    public function store(CarregarDocumentosProcessoRequest $request, TipoProcesso $tipo, int $pessoa): JsonResponse
    {
        $documentos = $this->processos->carregar(
            $this->processos->pessoa($tipo, $pessoa),
            [$request->file('ficheiro')],
            $request->validated('titulo'),
            $request->validated('categoria'),
            $request->user(),
        );

        return response()->json(['data' => $documentos], Response::HTTP_CREATED);
    }

    public function download(DocumentoProcessoIndividual $documento): StreamedResponse
    {
        return Storage::download($documento->ficheiro_path, $documento->nome_original);
    }

    public function destroy(DocumentoProcessoIndividual $documento): Response
    {
        $this->processos->eliminar($documento);

        return response()->noContent();
    }
}
