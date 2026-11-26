<?php

namespace App\Modules\Admissions\Models;

use App\Modules\OfficialDocuments\Models\DocumentoOficial;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Transferência de um aluno entre escolas da mesma rede: pedido na escola de origem, guia de transferência e aceitação (com matrícula) na escola de destino.
 */
#[Table('transferencias')]
#[Fillable(['escola_origem_id', 'escola_destino_id', 'aluno_id', 'matricula_id', 'motivo', 'estado', 'documento_oficial_id', 'pedido_por', 'decidido_por', 'decidido_em', 'resposta', 'aluno_destino_id'])]
class Transferencia extends Model
{
    public const ESTADOS = ['pedida', 'aceite', 'recusada', 'cancelada'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'decidido_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Entidade, $this>
     */
    public function escolaOrigem(): BelongsTo
    {
        return $this->belongsTo(Entidade::class, 'escola_origem_id');
    }

    /**
     * @return BelongsTo<Entidade, $this>
     */
    public function escolaDestino(): BelongsTo
    {
        return $this->belongsTo(Entidade::class, 'escola_destino_id');
    }

    /**
     * @return BelongsTo<Aluno, $this>
     */
    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }

    /**
     * @return BelongsTo<DocumentoOficial, $this>
     */
    public function documento(): BelongsTo
    {
        return $this->belongsTo(DocumentoOficial::class, 'documento_oficial_id');
    }
}
