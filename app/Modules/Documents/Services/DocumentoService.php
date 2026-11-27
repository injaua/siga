<?php

namespace App\Modules\Documents\Services;

use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Documents\Models\Documento;
use App\Modules\Documents\Models\EnvioDocumento;
use App\Modules\Documents\Models\PastaDocumento;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Documentos da escola. Cada um vê os seus (arrumados em pastas), os partilhados com toda a
 * escola, com um dos seus perfis ou consigo, e os que lhe foram enviados; quem gere os documentos
 * da escola vê todos.
 */
class DocumentoService
{
    public function __construct(
        private readonly AuditoriaService $auditoria,
        private readonly ContextoEscola $contexto,
    ) {}

    /**
     * @return Builder<Documento>
     */
    public function visiveisPara(User $user): Builder
    {
        $query = Documento::query();

        if ($user->temPermissao('documentos_partilhados.gerir')) {
            return $query;
        }

        $perfis = $user->perfis()->pluck('perfis.id');

        return $query->where(fn (Builder $sub) => $sub
            ->where('user_id', $user->id)
            ->orWhere('visibilidade', 'escola')
            ->orWhere(fn (Builder $seleccionados) => $seleccionados
                ->where('visibilidade', 'seleccionados')
                ->where(fn (Builder $partilha) => $partilha
                    ->whereHas('perfisPartilha', fn (Builder $perfil) => $perfil->whereIn('perfis.id', $perfis))
                    ->orWhereHas('utilizadoresPartilha', fn (Builder $utilizador) => $utilizador->whereKey($user->id))))
            ->orWhereHas('envios', fn (Builder $envio) => $envio->where('destinatario_id', $user->id)));
    }

    public function podeVer(User $user, Documento $documento): bool
    {
        return $this->visiveisPara($user)->whereKey($documento->id)->exists();
    }

    public function podeAlterar(User $user, Documento $documento): bool
    {
        return $documento->user_id === $user->id || $user->temPermissao('documentos_partilhados.gerir');
    }

    /**
     * @param  array{titulo: string, descricao?: string|null, categoria?: string|null, visibilidade: string, perfis?: list<int>, utilizadores?: list<int>}  $dados
     */
    public function guardar(array $dados, ?UploadedFile $ficheiro, User $autor, ?Documento $documento = null): Documento
    {
        return DB::transaction(function () use ($dados, $ficheiro, $autor, $documento) {
            $documento ??= new Documento(['user_id' => $autor->id]);
            $documento->fill(collect($dados)->only(['titulo', 'descricao', 'categoria', 'visibilidade', 'pasta_id'])->all());

            if ($ficheiro !== null) {
                if ($documento->ficheiro_path) {
                    Storage::delete($documento->ficheiro_path);
                }

                $documento->fill([
                    'ficheiro_path' => $ficheiro->store('documentos/'.($documento->escola_id ?? app(ContextoEscola::class)->id())),
                    'nome_original' => $ficheiro->getClientOriginalName(),
                    'mime' => $ficheiro->getClientMimeType(),
                    'tamanho' => $ficheiro->getSize(),
                ]);
            }

            $documento->save();

            $seleccionados = $documento->visibilidade === 'seleccionados';
            $documento->perfisPartilha()->sync($seleccionados ? ($dados['perfis'] ?? []) : []);
            $documento->utilizadoresPartilha()->sync($seleccionados ? ($dados['utilizadores'] ?? []) : []);

            $this->auditoria->registar('documento.guardado', __('Documento guardado: :titulo', ['titulo' => $documento->titulo]), $documento, [
                'visibilidade' => $documento->visibilidade,
            ]);

            return $documento;
        });
    }

    public function eliminar(Documento $documento): void
    {
        Storage::delete($documento->ficheiro_path);

        $this->auditoria->registar('documento.eliminado', __('Documento eliminado: :titulo', ['titulo' => $documento->titulo]), $documento);

        $documento->delete();
    }

    /**
     * Arruma o documento numa pasta do autor (null = na raiz).
     */
    public function mover(Documento $documento, ?PastaDocumento $pasta): void
    {
        $documento->update(['pasta_id' => $pasta?->id]);
    }

    /**
     * Envia o documento a pessoas e aos utilizadores dos perfis indicados (da escola). Cada um
     * recebe-o na sua caixa de recebidos, com a mensagem; o remetente vê-o nos enviados.
     *
     * @param  list<int>  $utilizadores
     * @param  list<int>  $perfis
     * @return int número de pessoas a quem foi enviado
     *
     * @throws ValidationException
     */
    public function enviar(Documento $documento, User $remetente, array $utilizadores, array $perfis, ?string $mensagem): int
    {
        $destinatarios = User::query()
            ->where('entidade_id', $this->contexto->id())
            ->where('ativo', true)
            ->whereKeyNot($remetente->id)
            // Com âmbito pedagógico, os envios (também a perfis inteiros) chegam só às pessoas do âmbito.
            ->tap(fn (Builder $query) => app(AmbitoPedagogico::class)->filtrarUtilizadores($query, $remetente))
            ->where(fn (Builder $query) => $query
                ->whereIn('id', $utilizadores ?: [0])
                ->orWhereHas('perfis', fn (Builder $perfil) => $perfil->whereIn('perfis.id', $perfis ?: [0])))
            ->pluck('id');

        if ($destinatarios->isEmpty()) {
            throw ValidationException::withMessages(['utilizadores' => __('Escolha pelo menos uma pessoa (além de si) a quem enviar.')]);
        }

        DB::transaction(function () use ($documento, $remetente, $destinatarios, $mensagem) {
            foreach ($destinatarios as $destinatarioId) {
                $documento->envios()->create(['remetente_id' => $remetente->id, 'destinatario_id' => $destinatarioId, 'mensagem' => $mensagem]);
            }

            $this->auditoria->registar('documento.enviado', __('Documento enviado a :n pessoa(s): :titulo', [
                'n' => $destinatarios->count(),
                'titulo' => $documento->titulo,
            ]), $documento, ['destinatarios' => $destinatarios->all()]);
        });

        return $destinatarios->count();
    }

    /**
     * Ao abrir ou descarregar um documento recebido, os envios ficam lidos.
     */
    public function marcarLido(Documento $documento, User $user): void
    {
        $documento->envios()->where('destinatario_id', $user->id)->whereNull('lido_em')->update(['lido_em' => now()]);
    }

    public function naoLidos(User $user): int
    {
        return EnvioDocumento::query()->where('destinatario_id', $user->id)->whereNull('lido_em')->count();
    }

    /**
     * @param  array{nome: string, pasta_pai_id?: int|null}  $dados
     *
     * @throws ValidationException
     */
    public function guardarPasta(array $dados, User $dono, ?PastaDocumento $pasta = null): PastaDocumento
    {
        $pai = $dados['pasta_pai_id'] ?? null;

        if ($pasta !== null && $pasta->contem($pai)) {
            throw ValidationException::withMessages(['pasta_pai_id' => __('Não pode mover uma pasta para dentro de si mesma.')]);
        }

        $repetida = PastaDocumento::query()
            ->where('user_id', $dono->id)
            ->where('pasta_pai_id', $pai)
            ->where('nome', $dados['nome'])
            ->when($pasta, fn (Builder $query) => $query->whereKeyNot($pasta->id))
            ->exists();

        if ($repetida) {
            throw ValidationException::withMessages(['nome' => __('Já existe uma pasta com este nome aqui.')]);
        }

        $pasta ??= new PastaDocumento(['user_id' => $dono->id]);
        $pasta->fill(['nome' => $dados['nome'], 'pasta_pai_id' => $pai])->save();

        return $pasta;
    }

    /**
     * @throws ValidationException
     */
    public function eliminarPasta(PastaDocumento $pasta): void
    {
        if ($pasta->documentos()->exists() || $pasta->subpastas()->exists()) {
            throw ValidationException::withMessages(['pasta' => __('A pasta não está vazia. Mova ou elimine primeiro o que tem dentro.')]);
        }

        $pasta->delete();
    }
}
