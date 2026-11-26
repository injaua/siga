<?php

namespace App\Modules\OfficialDocuments\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Documento oficial emitido: numerado, com o conteúdo congelado na emissão, aprovação e código de verificação pública.
 */
#[Table('documentos_oficiais')]
#[Fillable(['numero', 'tipo', 'titulo', 'aluno_id', 'matricula_id', 'pedido_id', 'conteudo', 'dados', 'codigo', 'estado', 'emitido_por', 'aprovado_por', 'aprovado_em', 'anulado_em', 'motivo_anulacao'])]
class DocumentoOficial extends Model
{
    use PertenceAEscola;

    public const ESTADOS = ['por_aprovar', 'emitido', 'anulado'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dados' => 'array',
            'aprovado_em' => 'datetime',
            'anulado_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Aluno, $this>
     */
    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }

    /**
     * @return BelongsTo<PedidoDocumento, $this>
     */
    public function pedido(): BelongsTo
    {
        return $this->belongsTo(PedidoDocumento::class, 'pedido_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function emissor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emitido_por');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function aprovador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aprovado_por');
    }
}
