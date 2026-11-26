<?php

namespace App\Modules\Gallery\Controllers;

use App\Modules\Gallery\Models\Album;
use App\Modules\Gallery\Models\Foto;
use App\Modules\Gallery\Services\GaleriaService;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Galeria da escola: álbuns, fotografias e a sua publicação.
 */
class GaleriaController extends Controller
{
    public function __construct(private readonly GaleriaService $galeria) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection($this->galeria->visiveisPara($request->user())
            ->withCount('fotos')
            ->with(['fotos' => fn ($query) => $query->orderBy('ordem')->limit(1)])
            ->when($request->filled('q'), fn ($query) => $query->where('titulo', 'like', '%'.$request->string('q').'%'))
            ->latest('data')
            ->latest('id')
            ->paginate($request->integer('per_page', 12)));
    }

    public function show(Request $request, Album $album): RegistoResource
    {
        abort_unless($this->galeria->podeVer($request->user(), $album), Response::HTTP_NOT_FOUND);

        return new RegistoResource($album->load('fotos'));
    }

    public function store(Request $request): RegistoResource
    {
        return new RegistoResource(Album::query()->create([...$this->validarAlbum($request), 'user_id' => $request->user()->id]));
    }

    public function update(Request $request, Album $album): RegistoResource
    {
        $album->update($this->validarAlbum($request));

        return new RegistoResource($album);
    }

    public function destroy(Album $album): Response
    {
        $this->galeria->eliminarAlbum($album);

        return response()->noContent();
    }

    public function carregar(Request $request, Album $album): JsonResponse
    {
        $request->validate([
            'fotos' => ['required', 'array', 'max:30'],
            'fotos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        return response()->json(['data' => ['carregadas' => $this->galeria->adicionarFotos($album, $request->file('fotos'))]]);
    }

    public function foto(Request $request, Foto $foto): StreamedResponse
    {
        abort_unless($this->galeria->podeVer($request->user(), $foto->album), Response::HTTP_NOT_FOUND);

        return Storage::response($foto->caminho, headers: ['Cache-Control' => 'private, max-age=86400']);
    }

    public function actualizarFoto(Request $request, Foto $foto): RegistoResource
    {
        $foto->update($request->validate(['legenda' => ['nullable', 'string', 'max:255'], 'ordem' => ['sometimes', 'integer', 'min:0']]));

        return new RegistoResource($foto);
    }

    public function eliminarFoto(Foto $foto): Response
    {
        $this->galeria->eliminarFoto($foto);

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function validarAlbum(Request $request): array
    {
        return $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:2000'],
            'data' => ['nullable', 'date'],
            'publico' => ['required', Rule::in(Album::PUBLICOS)],
            'publicado' => ['sometimes', 'boolean'],
        ]);
    }
}
