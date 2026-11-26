<?php

namespace App\Modules\Academic\Controllers;

use App\Modules\Academic\Models\Aula;
use App\Modules\Academic\Models\Material;
use App\Modules\Academic\Requests\StoreMaterialRequest;
use App\Modules\Academic\Resources\MaterialResource;
use App\Shared\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialController extends Controller
{
    public function store(StoreMaterialRequest $request, Aula $aula): MaterialResource
    {
        Gate::authorize('leccionar', $aula->turmaDisciplina);

        $ficheiro = $request->file('ficheiro');

        $material = $aula->materiais()->create([
            'titulo' => $request->validated('titulo') ?: pathinfo($ficheiro->getClientOriginalName(), PATHINFO_FILENAME),
            'ficheiro' => $ficheiro->store('materiais/'.$aula->id),
            'nome_original' => $ficheiro->getClientOriginalName(),
            'tamanho' => $ficheiro->getSize(),
        ]);

        return new MaterialResource($material);
    }

    public function download(Material $material): StreamedResponse
    {
        Gate::authorize('view', $material->aula->turmaDisciplina);

        return Storage::download($material->ficheiro, $material->nome_original);
    }

    public function destroy(Material $material): Response
    {
        Gate::authorize('leccionar', $material->aula->turmaDisciplina);

        Storage::delete($material->ficheiro);
        $material->delete();

        return response()->noContent();
    }
}
