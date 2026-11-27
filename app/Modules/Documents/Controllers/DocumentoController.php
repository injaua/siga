<?php

namespace App\Modules\Documents\Controllers;

use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Documents\Models\Documento;
use App\Modules\Documents\Models\EnvioDocumento;
use App\Modules\Documents\Models\PastaDocumento;
use App\Modules\Documents\Requests\EnviarDocumentoRequest;
use App\Modules\Documents\Requests\SaveDocumentoRequest;
use App\Modules\Documents\Requests\SavePastaRequest;
use App\Modules\Documents\Services\DocumentoService;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Support\ContextoEscola;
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
 * Documentos partilhados: lista dos visíveis para o utilizador, carregamento, partilha e
 * transferência.
 */
class DocumentoController extends Controller
{
    public function __construct(private readonly DocumentoService $documentos) {}

    /**
     * Vistas: "meus" (os do utilizador, numa pasta; sem pasta = na raiz), "partilhados" (os dos
     * outros que pode ver) e "todos". Na vista "meus" vêm também as subpastas e o caminho da pasta.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $vista = $request->string('vista', $request->boolean('meus') ? 'meus' : 'todos')->toString();
        $pasta = $request->filled('pasta_id') ? PastaDocumento::query()->where('user_id', $user->id)->findOrFail($request->integer('pasta_id')) : null;
        $pesquisa = $request->filled('q');

        $lista = $this->documentos->visiveisPara($user)
            ->with(['autor:id,name', 'perfisPartilha:id,nome', 'utilizadoresPartilha:id,name'])
            ->withCount('envios')
            ->when($vista === 'meus', fn ($query) => $query->where('user_id', $user->id)
                ->when(! $pesquisa, fn ($naPasta) => $naPasta->where('pasta_id', $pasta?->id)))
            ->when($vista === 'partilhados', fn ($query) => $query->where('user_id', '!=', $user->id))
            ->when($request->filled('categoria'), fn ($query) => $query->where('categoria', $request->string('categoria')))
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($sub) => $sub
                ->where('titulo', 'like', '%'.$request->string('q').'%')
                ->orWhere('descricao', 'like', '%'.$request->string('q').'%')
                ->orWhere('nome_original', 'like', '%'.$request->string('q').'%')))
            ->latest('id')
            ->paginate($request->integer('per_page', 20));

        $lista->getCollection()->each(fn (Documento $documento) => $documento->setAttribute('editavel', $this->documentos->podeAlterar($user, $documento)));

        return RegistoResource::collection($lista)->additional([
            'pastas' => $vista === 'meus' && ! $pesquisa
                ? PastaDocumento::query()->where('user_id', $user->id)->where('pasta_pai_id', $pasta?->id)->withCount(['documentos', 'subpastas'])->orderBy('nome')->get()
                : [],
            'caminho' => $pasta?->caminho() ?? [],
            'recebidos_por_ler' => $this->documentos->naoLidos($user),
        ]);
    }

    /**
     * Caixa de recebidos (enviados ao utilizador) ou de enviados (pelo utilizador).
     */
    public function envios(Request $request, string $caixa): JsonResponse
    {
        $user = $request->user();
        $recebidos = $caixa === 'recebidos';
        $lista = EnvioDocumento::query()
            ->where($recebidos ? 'destinatario_id' : 'remetente_id', $user->id)
            ->whereHas('documento')
            ->with(['documento:id,titulo,nome_original,mime,tamanho,categoria', $recebidos ? 'remetente:id,name' : 'destinatario:id,name'])
            ->when($request->boolean('nao_lidos'), fn ($query) => $query->whereNull('lido_em'))
            ->when($request->filled('q'), fn ($query) => $query->whereHas('documento', fn ($documento) => $documento->where('titulo', 'like', '%'.$request->string('q').'%')))
            ->latest('id')
            ->paginate($request->integer('per_page', 20));

        return response()->json([
            'data' => $lista->items(),
            'meta' => ['current_page' => $lista->currentPage(), 'last_page' => $lista->lastPage(), 'total' => $lista->total(), 'from' => $lista->firstItem(), 'to' => $lista->lastItem()],
            'recebidos_por_ler' => $this->documentos->naoLidos($user),
        ]);
    }

    public function enviar(EnviarDocumentoRequest $request, Documento $documento): JsonResponse
    {
        abort_unless($this->documentos->podeVer($request->user(), $documento), Response::HTTP_NOT_FOUND);

        $n = $this->documentos->enviar($documento, $request->user(), $request->validated('utilizadores', []), $request->validated('perfis', []), $request->validated('mensagem'));

        return response()->json(['data' => ['enviados' => $n]]);
    }

    public function marcarLido(Request $request, EnvioDocumento $envio): Response
    {
        abort_unless($envio->destinatario_id === $request->user()->id, Response::HTTP_NOT_FOUND);

        $envio->update(['lido_em' => $envio->lido_em ?? now()]);

        return response()->noContent();
    }

    public function mover(Request $request, Documento $documento): RegistoResource
    {
        abort_unless($documento->user_id === $request->user()->id, Response::HTTP_FORBIDDEN);
        $request->validate(['pasta_id' => ['nullable', 'integer', Rule::exists('pastas_documentos', 'id')->where('user_id', $request->user()->id)]]);

        $this->documentos->mover($documento, $request->filled('pasta_id') ? PastaDocumento::query()->find($request->integer('pasta_id')) : null);

        return $this->resposta($documento);
    }

    /**
     * Todas as pastas do utilizador (para escolher o destino ao mover).
     */
    public function pastas(Request $request): JsonResponse
    {
        return response()->json(['data' => PastaDocumento::query()->where('user_id', $request->user()->id)->orderBy('nome')->get(['id', 'nome', 'pasta_pai_id'])]);
    }

    public function guardarPasta(SavePastaRequest $request, ?PastaDocumento $pasta = null): RegistoResource
    {
        abort_if($pasta && $pasta->user_id !== $request->user()->id, Response::HTTP_NOT_FOUND);

        return new RegistoResource($this->documentos->guardarPasta($request->validated(), $request->user(), $pasta));
    }

    public function eliminarPasta(Request $request, PastaDocumento $pasta): Response
    {
        abort_if($pasta->user_id !== $request->user()->id, Response::HTTP_NOT_FOUND);

        $this->documentos->eliminarPasta($pasta);

        return response()->noContent();
    }

    /**
     * Perfis da escola e utilizadores (pesquisa por nome) com quem se pode partilhar.
     */
    public function destinatarios(Request $request, ContextoEscola $contexto): JsonResponse
    {
        $escola = $contexto->escola();

        return response()->json(['data' => [
            'perfis' => Perfil::query()->atribuiveisEm($escola)->orderBy('nome')->get(['id', 'nome']),
            'utilizadores' => User::query()
                ->where('entidade_id', $escola->id)
                ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%'.$request->string('q').'%'))
                // Com âmbito pedagógico, só as pessoas do âmbito (e os funcionários).
                ->tap(fn ($query) => app(AmbitoPedagogico::class)->filtrarUtilizadores($query, $request->user()))
                ->orderBy('name')
                ->limit(30)
                ->get(['id', 'name', 'email']),
            'categorias' => Documento::query()->whereNotNull('categoria')->distinct()->orderBy('categoria')->pluck('categoria'),
        ]]);
    }

    public function store(SaveDocumentoRequest $request): RegistoResource
    {
        return $this->resposta($this->documentos->guardar($request->safe()->except('ficheiro'), $request->file('ficheiro'), $request->user()));
    }

    /**
     * Enviado como multipart (POST) para permitir substituir o ficheiro.
     */
    public function update(SaveDocumentoRequest $request, Documento $documento): RegistoResource
    {
        abort_unless($this->documentos->podeAlterar($request->user(), $documento), Response::HTTP_FORBIDDEN);

        return $this->resposta($this->documentos->guardar($request->safe()->except('ficheiro'), $request->file('ficheiro'), $request->user(), $documento));
    }

    public function download(Request $request, Documento $documento): StreamedResponse
    {
        abort_unless($this->documentos->podeVer($request->user(), $documento), Response::HTTP_NOT_FOUND);
        $this->documentos->marcarLido($documento, $request->user());

        return Storage::download($documento->ficheiro_path, $documento->nome_original);
    }

    public function destroy(Request $request, Documento $documento): Response
    {
        abort_unless($this->documentos->podeAlterar($request->user(), $documento), Response::HTTP_FORBIDDEN);

        $this->documentos->eliminar($documento);

        return response()->noContent();
    }

    private function resposta(Documento $documento): RegistoResource
    {
        return new RegistoResource($documento->load(['autor:id,name', 'perfisPartilha:id,nome', 'utilizadoresPartilha:id,name']));
    }
}
