<?php

namespace App\Modules\OfficialDocuments\Controllers;

use App\Modules\Communication\Services\NotificacaoService;
use App\Modules\OfficialDocuments\Models\PedidoDocumento;
use App\Modules\OfficialDocuments\Services\DocumentoOficialService;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pedidos de documentos à secretaria: o aluno ou o encarregado pede, a secretaria trata e emite,
 * a direcção aprova e o documento fica disponível para imprimir.
 */
class PedidoDocumentoController extends Controller
{
    public function __construct(private readonly DocumentoOficialService $documentos) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $secretaria = $request->user()->temPermissao('documentos.emitir', 'documentos.aprovar');

        return RegistoResource::collection($this->paginar(PedidoDocumento::query()
            ->with(['aluno.user:id,name', 'aluno.matriculaActual.turma:id,nome', 'user:id,name', 'documento:id,numero,estado,codigo'])
            ->when(! $secretaria, fn ($query) => $query->where('aluno_id', AlunoRepresentado::doPedido($request)?->id ?? 0))
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')))
            ->latest('id'), $request));
    }

    public function store(Request $request): RegistoResource
    {
        $aluno = AlunoRepresentado::doPedido($request);

        abort_if($aluno === null, 403, __('Apenas o aluno ou o encarregado podem pedir documentos.'));

        $dados = $request->validate([
            'tipo' => ['required', Rule::in(array_keys(DocumentoOficialService::MODELOS_PADRAO))],
            'finalidade' => ['nullable', 'string', 'max:255'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ]);

        $aberto = PedidoDocumento::query()->where('aluno_id', $aluno->id)->where('tipo', $dados['tipo'])->whereIn('estado', ['pendente', 'em_tratamento'])->exists();

        if ($aberto) {
            throw ValidationException::withMessages(['tipo' => __('Já existe um pedido deste documento em tratamento.')]);
        }

        return new RegistoResource(PedidoDocumento::query()->create([...$dados, 'aluno_id' => $aluno->id, 'user_id' => $request->user()->id])->refresh());
    }

    public function update(Request $request, PedidoDocumento $pedido, NotificacaoService $notificacoes): RegistoResource
    {
        $pedido->update([...$request->validate([
            'estado' => ['required', Rule::in(['em_tratamento', 'rejeitado', 'entregue'])],
            'resposta' => ['nullable', 'string', 'max:2000'],
        ]), 'tratado_por' => $request->user()->id]);

        if ($pedido->estado === 'rejeitado') {
            $notificacoes->aoAluno($pedido->aluno, __('Pedido de documento recusado'), __('O seu pedido de documento não foi aceite: :motivo', ['motivo' => $pedido->resposta ?? '—']));
        }

        return new RegistoResource($pedido);
    }

    /**
     * Emite o documento pedido (fica pronto, ou a aguardar aprovação).
     */
    public function emitir(Request $request, PedidoDocumento $pedido): RegistoResource
    {
        if (! in_array($pedido->estado, ['pendente', 'em_tratamento'], true) || $pedido->documento_oficial_id) {
            throw ValidationException::withMessages(['estado' => __('O pedido já foi tratado.')]);
        }

        $dados = $request->validate(['escola_destino' => ['nullable', 'string', 'max:255']]);

        $this->documentos->emitir($pedido->aluno, $pedido->tipo, ['finalidade' => $pedido->finalidade, ...$dados], $request->user(), $pedido);

        return new RegistoResource($pedido->refresh()->load(['documento:id,numero,estado,codigo']));
    }
}
