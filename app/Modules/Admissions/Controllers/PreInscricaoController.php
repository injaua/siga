<?php

namespace App\Modules\Admissions\Controllers;

use App\Modules\Academic\Models\Turma;
use App\Modules\Admissions\Models\DocumentoPreInscricao;
use App\Modules\Admissions\Models\PreInscricao;
use App\Modules\Admissions\Services\PreInscricaoService;
use App\Modules\Branding\Services\IdentidadeVisualService;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Support\ContextoEscola;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use App\Shared\Support\NaEscola;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pré-inscrições: a página pública da escola (sem sessão) e a gestão pela secretaria.
 */
class PreInscricaoController extends Controller
{
    public function __construct(
        private readonly PreInscricaoService $inscricoes,
        private readonly ContextoEscola $contexto,
    ) {}

    /**
     * Dados públicos da escola para o formulário (código ou número da escola).
     */
    public function escola(string $escola, IdentidadeVisualService $identidade): JsonResponse
    {
        $entidade = $this->escolaPublica($escola);

        return $this->contexto->executarEm($entidade, fn () => response()->json(['data' => [
            'nome' => $entidade->nome,
            'logo_url' => $identidade->efectiva($entidade)['logo_url'] ?? null,
            'abertas' => $this->inscricoes->abertas(),
            'classes' => $this->inscricoes->classes(),
        ]]));
    }

    public function submeter(Request $request, string $escola): JsonResponse
    {
        $entidade = $this->escolaPublica($escola);
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'data_nascimento' => ['required', 'date', 'before:today', 'after:1990-01-01'],
            'sexo' => ['required', Rule::in(['M', 'F'])],
            'bi' => ['nullable', 'string', 'max:30'],
            'naturalidade' => ['nullable', 'string', 'max:255'],
            'morada' => ['nullable', 'string', 'max:255'],
            'classe' => ['required', 'integer', 'between:1,12'],
            'turno' => ['nullable', 'string', 'max:20'],
            'escola_anterior' => ['nullable', 'string', 'max:255'],
            'encarregado_nome' => ['required', 'string', 'max:255'],
            'encarregado_contacto' => ['required', 'string', 'max:30'],
            'encarregado_email' => ['nullable', 'email', 'max:255'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
            'documentos' => ['nullable', 'array', 'max:5'],
            'documentos.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $inscricao = $this->contexto->executarEm($entidade, fn () => $this->inscricoes->submeter(collect($dados)->except('documentos')->all(), $request->file('documentos', [])));

        return response()->json(['data' => ['numero' => $inscricao->numero, 'codigo' => $inscricao->codigo, 'estado' => $inscricao->estado]], 201);
    }

    /**
     * Acompanhamento público pelo código entregue na submissão.
     */
    public function acompanhar(string $codigo): JsonResponse
    {
        $inscricao = PreInscricao::query()->withoutGlobalScopes()->where('codigo', strtoupper($codigo))->with('escola:id,nome')->first();

        abort_if($inscricao === null, 404, __('Não existe nenhuma pré-inscrição com este código.'));

        return response()->json(['data' => [
            'numero' => $inscricao->numero,
            'nome' => $inscricao->nome,
            'classe' => $inscricao->classe,
            'escola' => $inscricao->escola?->nome,
            'estado' => $inscricao->estado,
            'posicao_lista_espera' => $this->contexto->executarEm($inscricao->escola, fn () => $this->inscricoes->posicaoNaLista($inscricao)),
            'submetida_em' => $inscricao->created_at?->toDateString(),
        ]]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection($this->paginar(PreInscricao::query()
            ->withCount('documentos')
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')))
            ->when($request->filled('classe'), fn ($query) => $query->where('classe', $request->integer('classe')))
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($sub) => $sub->where('nome', 'like', '%'.$request->string('q').'%')->orWhere('numero', 'like', '%'.$request->string('q').'%')))
            ->orderBy('created_at'), $request));
    }

    public function show(PreInscricao $preInscricao): RegistoResource
    {
        return new RegistoResource($preInscricao->load('documentos')->setAttribute('posicao_lista_espera', $this->inscricoes->posicaoNaLista($preInscricao)));
    }

    public function update(Request $request, PreInscricao $preInscricao): RegistoResource
    {
        $dados = $request->validate([
            'estado' => ['required', Rule::in(['em_analise', 'admitida', 'lista_espera', 'rejeitada'])],
            'notas_internas' => ['nullable', 'string', 'max:3000'],
        ]);

        return new RegistoResource($this->inscricoes->decidir($preInscricao, $dados['estado'], $dados['notas_internas'] ?? null, $request->user()));
    }

    public function matricular(Request $request, PreInscricao $preInscricao): RegistoResource
    {
        $dados = $request->validate([
            'turma_id' => ['required', 'integer', NaEscola::existe('turmas')],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $aluno = $this->inscricoes->matricular($preInscricao, Turma::query()->findOrFail($dados['turma_id']), $dados['email'] ?? null);

        return new RegistoResource($preInscricao->refresh()->setAttribute('aluno', $aluno->load('user:id,name,email')));
    }

    public function documento(PreInscricao $preInscricao, DocumentoPreInscricao $documento): StreamedResponse
    {
        abort_unless($documento->pre_inscricao_id === $preInscricao->id, 404);

        return Storage::download($documento->caminho, $documento->nome);
    }

    private function escolaPublica(string $escola): Entidade
    {
        return Entidade::query()->escolas()->where('activo', true)
            ->where(fn ($query) => $query->where('codigo', $escola)->when(ctype_digit($escola), fn ($sub) => $sub->orWhere('id', (int) $escola)))
            ->firstOrFail();
    }
}
