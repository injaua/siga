<?php

namespace App\Modules\Movements\Correspondence\Controllers;

use App\Modules\Movements\Correspondence\Models\Correspondencia;
use App\Modules\Movements\Correspondence\Requests\SaveCorrespondenciaRequest;
use App\Modules\Movements\Correspondence\Services\CorrespondenciaService;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Expediente: entrada e saída de correspondência, despacho e documento digitalizado.
 */
class CorrespondenciaController extends Controller
{
    public function __construct(private readonly CorrespondenciaService $correspondencia) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection(Correspondencia::query()
            ->with(['encaminhadoPara:id,name', 'user:id,name'])
            ->when($request->filled('sentido'), fn ($query) => $query->where('sentido', $request->string('sentido')))
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')))
            ->when($request->boolean('minhas'), fn ($query) => $query->where('encaminhado_para_id', $request->user()->id))
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($sub) => $sub
                ->where('assunto', 'like', '%'.$request->string('q').'%')
                ->orWhere('numero', 'like', '%'.$request->string('q').'%')
                ->orWhere('entidade_externa', 'like', '%'.$request->string('q').'%')))
            ->latest('data')
            ->latest('id')
            ->paginate($request->integer('per_page', 20)));
    }

    public function store(SaveCorrespondenciaRequest $request): RegistoResource
    {
        return new RegistoResource($this->correspondencia->registar($request->safe()->except('ficheiro'), $request->file('ficheiro'), $request->user()->id));
    }

    /**
     * Enviado como multipart (POST) para permitir substituir o documento digitalizado.
     */
    public function update(SaveCorrespondenciaRequest $request, Correspondencia $correspondencia): RegistoResource
    {
        return new RegistoResource($this->correspondencia->actualizar($correspondencia, $request->safe()->except('ficheiro'), $request->file('ficheiro')));
    }

    public function despachar(SaveCorrespondenciaRequest $request, Correspondencia $correspondencia): RegistoResource
    {
        return new RegistoResource($this->correspondencia->despachar($correspondencia, $request->validated())->load('encaminhadoPara:id,name'));
    }

    public function download(Correspondencia $correspondencia): StreamedResponse
    {
        abort_if($correspondencia->ficheiro_path === null, Response::HTTP_NOT_FOUND);

        return Storage::download($correspondencia->ficheiro_path, $correspondencia->nome_original);
    }

    public function destroy(Correspondencia $correspondencia): Response
    {
        $this->correspondencia->eliminar($correspondencia);

        return response()->noContent();
    }
}
