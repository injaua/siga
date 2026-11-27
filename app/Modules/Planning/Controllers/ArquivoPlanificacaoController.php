<?php

namespace App\Modules\Planning\Controllers;

use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Documents\Models\EnvioDocumento;
use App\Modules\Documents\Requests\EnviarDocumentoRequest;
use App\Modules\Planning\Enums\TipoPlanificacao;
use App\Modules\Planning\Models\DocumentoPlanificacao;
use App\Modules\Planning\Models\PastaPlanificacao;
use App\Modules\Planning\Requests\CarregarArquivoPlanificacaoRequest;
use App\Modules\Planning\Services\AmbitoPlanificacao;
use App\Modules\Planning\Services\ArquivoPlanificacaoService;
use App\Shared\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response as BaseResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Arquivo da planificação: pastas (com subpastas) de programas de ensino, planos analíticos e
 * planos quinzenais, com os ficheiros Word ou PDF. Todos os que acedem à planificação consultam,
 * pré-visualizam, imprimem e enviam; só quem gere o arquivo carrega, organiza e elimina.
 */
class ArquivoPlanificacaoController extends Controller
{
    public function __construct(
        private readonly ArquivoPlanificacaoService $arquivo,
        private readonly AmbitoPlanificacao $ambito,
    ) {}

    /**
     * Conteúdo de uma pasta (sem pasta_id = a pasta do tipo): subpastas e documentos. Com "q",
     * pesquisa os documentos de todas as pastas do tipo.
     */
    public function index(Request $request, TipoPlanificacao $tipo): JsonResponse
    {
        $this->exigirArquivo($tipo);
        $pasta = $request->filled('pasta_id') ? $this->arquivo->pasta($tipo, $request->integer('pasta_id')) : null;
        $pesquisa = $request->string('q')->trim()->toString();
        $filtros = array_filter($request->only(['classe', 'disciplina_id', 'ano_lectivo_id', 'trimestre']), 'filled');
        // Com pesquisa ou filtros, procura em todas as pastas do tipo.
        $global = $pesquisa !== '' || $filtros !== [];

        $documentos = $this->consulta($tipo)
            ->when($pesquisa !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->where('titulo', 'like', "%{$pesquisa}%")->orWhere('nome_original', 'like', "%{$pesquisa}%")))
            ->where($filtros)
            ->when(! $global, fn ($query) => $query->where('pasta_id', $pasta?->id))
            ->orderBy('classe')->orderBy('titulo')
            ->get();

        return response()->json([
            'data' => $documentos,
            'pastas' => $global ? [] : PastaPlanificacao::query()
                ->where('tipo', $tipo->value)->where('pasta_pai_id', $pasta?->id)
                ->withCount(['documentos', 'subpastas'])->orderBy('nome')->get(),
            'caminho' => $pasta?->caminho() ?? [],
            'tipo' => ['value' => $tipo->value, 'label' => $tipo->label()],
            'pode_gerir' => $this->ambito->gereArquivo($request->user()),
        ]);
    }

    /**
     * Todos os documentos do tipo (sem pastas), para escolher aquele de que outro depende: o
     * programa do plano analítico, o analítico do quinzenal e o quinzenal do plano de aula.
     */
    public function lista(Request $request, TipoPlanificacao $tipo): JsonResponse
    {
        $this->exigirArquivo($tipo);

        return response()->json(['data' => $this->consulta($tipo)
            ->where(array_filter($request->only(['classe', 'disciplina_id', 'ano_lectivo_id', 'trimestre']), 'filled'))
            ->orderBy('classe')->orderByDesc('data_inicio')->orderBy('titulo')
            ->get()]);
    }

    /**
     * Todas as pastas do tipo (para "Mover para…" e "Guardar na planificação").
     */
    public function pastas(TipoPlanificacao $tipo): JsonResponse
    {
        $this->exigirArquivo($tipo);

        return response()->json(['data' => PastaPlanificacao::query()->where('tipo', $tipo->value)->orderBy('nome')->get(['id', 'pasta_pai_id', 'nome'])]);
    }

    public function guardarPasta(Request $request, TipoPlanificacao $tipo, ?int $pasta = null): JsonResponse
    {
        $this->exigirGestao($request, $tipo);
        $dados = $request->validate(['nome' => ['required', 'string', 'max:120'], 'pasta_pai_id' => ['nullable', 'integer']]);

        $guardada = $this->arquivo->guardarPasta($tipo, $dados, $request->user(), $pasta ? $this->arquivo->pasta($tipo, $pasta) : null);

        return response()->json(['data' => $guardada], $pasta ? Response::HTTP_OK : Response::HTTP_CREATED);
    }

    public function eliminarPasta(Request $request, TipoPlanificacao $tipo, int $pasta): Response
    {
        $this->exigirGestao($request, $tipo);
        $this->arquivo->eliminarPasta($this->arquivo->pasta($tipo, $pasta));

        return response()->noContent();
    }

    public function store(CarregarArquivoPlanificacaoRequest $request, TipoPlanificacao $tipo): JsonResponse
    {
        $this->exigirGestao($request, $tipo);
        $pasta = $request->filled('pasta_id') ? $this->arquivo->pasta($tipo, $request->integer('pasta_id')) : null;

        $dependencias = $this->arquivo->dependencias($tipo, $request->validated(), $request->user());
        $documento = $this->arquivo->carregar($tipo, $pasta, $request->file('ficheiro'), $request->validated('titulo'), $request->user(), $dependencias);

        return response()->json(['data' => $this->consulta($tipo)->findOrFail($documento->id)], Response::HTTP_CREATED);
    }

    /**
     * Guarda no arquivo (na pasta indicada) um documento recebido pela caixa de Documentos.
     */
    public function guardarRecebido(Request $request, TipoPlanificacao $tipo, EnvioDocumento $envio): JsonResponse
    {
        $this->exigirGestao($request, $tipo);
        abort_unless($envio->destinatario_id === $request->user()->id && $envio->documento !== null, Response::HTTP_NOT_FOUND);
        $dados = $request->validate(['pasta_id' => ['nullable', 'integer'], ...CarregarArquivoPlanificacaoRequest::regrasDependencias($tipo, $request->date('data_inicio'))],
            ['data_fim.before_or_equal' => __('O plano quinzenal cobre no máximo duas semanas (14 dias).')]);
        $pasta = $request->filled('pasta_id') ? $this->arquivo->pasta($tipo, $request->integer('pasta_id')) : null;
        $dependencias = $this->arquivo->dependencias($tipo, $dados, $request->user());

        return response()->json(['data' => $this->arquivo->guardarRecebido($tipo, $pasta, $envio, $request->user(), $dependencias)], Response::HTTP_CREATED);
    }

    /**
     * Título, pasta e (sem documentos dependentes) a dependência e os dados.
     */
    public function update(Request $request, DocumentoPlanificacao $documento): JsonResponse
    {
        $this->exigirGestao($request, $documento->tipo, $documento);
        $dados = $request->validate([
            'titulo' => ['sometimes', 'required', 'string', 'max:255'],
            'pasta_id' => ['sometimes', 'nullable', 'integer'],
            ...CarregarArquivoPlanificacaoRequest::regrasDependencias($documento->tipo, $request->date('data_inicio'), obrigatorio: false),
        ], ['data_fim.before_or_equal' => __('O plano quinzenal cobre no máximo duas semanas (14 dias).')]);

        $this->arquivo->actualizar($documento, $dados, $request->user());

        return response()->json(['data' => $this->consulta($documento->tipo)->findOrFail($documento->id)]);
    }

    public function destroy(Request $request, DocumentoPlanificacao $documento): Response
    {
        $this->exigirGestao($request, $documento->tipo, $documento);
        $this->arquivo->eliminar($documento);

        return response()->noContent();
    }

    public function download(DocumentoPlanificacao $documento): StreamedResponse
    {
        $this->exigirDocumento($documento);
        abort_unless(Storage::exists($documento->ficheiro_path), Response::HTTP_NOT_FOUND);

        return Storage::download($documento->ficheiro_path, $documento->nome_original);
    }

    /**
     * Pré-visualização para ler e imprimir no navegador: PDF (o original ou a conversão do Word)
     * ou, sem conversão possível, o texto em HTML (JSON).
     */
    public function preVisualizacao(DocumentoPlanificacao $documento): BaseResponse
    {
        $this->exigirDocumento($documento);
        $resultado = $this->arquivo->preVisualizacao($documento);

        if (isset($resultado['html'])) {
            return response()->json(['data' => ['html' => $resultado['html']]]);
        }

        $nome = pathinfo($documento->nome_original, PATHINFO_FILENAME).'.pdf';

        return Storage::response($resultado['pdf'], $nome, ['Content-Type' => 'application/pdf'], 'inline');
    }

    public function enviar(EnviarDocumentoRequest $request, DocumentoPlanificacao $documento): JsonResponse
    {
        $this->exigirDocumento($documento);
        $n = $this->arquivo->enviar($documento, $request->user(), $request->validated('utilizadores', []), $request->validated('perfis', []), $request->validated('mensagem'));

        return response()->json(['data' => ['enviados' => $n]]);
    }

    /**
     * @param  Builder<DocumentoPlanificacao>  $query
     */
    private function filtrarAmbito(Builder $query): void
    {
        app(AmbitoPedagogico::class)->filtrarPorClasseEDisciplina($query, request()->user(), 'planificacoes.ver', 'planificacoes.supervisionar');
    }

    /**
     * O documento está no âmbito de quem o pede (consultar, pré-visualizar, descarregar, enviar).
     */
    private function exigirDocumento(DocumentoPlanificacao $documento): void
    {
        abort_unless(DocumentoPlanificacao::query()->whereKey($documento->id)->tap(fn (Builder $q) => $this->filtrarAmbito($q))->exists(), Response::HTTP_FORBIDDEN, __('Este documento não está no seu âmbito.'));
    }

    private function exigirArquivo(TipoPlanificacao $tipo): void
    {
        abort_unless($tipo->emArquivo(), Response::HTTP_NOT_FOUND);
    }

    /**
     * Documentos do tipo com a disciplina, o ano, o documento de que dependem e quantos
     * dependem deles.
     *
     * @return Builder<DocumentoPlanificacao>
     */
    private function consulta(TipoPlanificacao $tipo): Builder
    {
        return DocumentoPlanificacao::query()
            ->where('tipo', $tipo->value)
            // Com âmbito pedagógico (ex.: Director Adjunto de um ciclo), só os documentos das classes do âmbito.
            ->tap(fn (Builder $query) => $this->filtrarAmbito($query))
            ->with(['autor:id,name', 'disciplina:id,nome', 'anoLectivo:id,ano', 'pai:id,tipo,titulo'])
            ->withCount(['filhos', 'planosAula']);
    }

    /**
     * Gere o arquivo e, para um documento, a sua classe e disciplina.
     */
    private function exigirGestao(Request $request, TipoPlanificacao $tipo, ?DocumentoPlanificacao $documento = null): void
    {
        $this->exigirArquivo($tipo);
        $user = $request->user();
        $permitido = $documento?->classe
            ? $this->ambito->gereArquivoDe($user, $documento->classe, $documento->disciplina_id)
            : $this->ambito->gereArquivo($user);

        abort_unless($permitido, Response::HTTP_FORBIDDEN, __('Só quem gere a planificação carrega e organiza estes documentos; os professores consultam-nos.'));
    }
}
