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
 * Pedido de um documento à secretaria feito pelo aluno ou pelo encarregado, com o seu estado de tratamento.
 */
#[Table('pedidos_documento')]
#[Fillable(['aluno_id', 'user_id', 'tipo', 'finalidade', 'observacoes', 'estado', 'resposta', 'tratado_por', 'documento_oficial_id'])]
class PedidoDocumento extends Model
{
    use PertenceAEscola;

    public const ESTADOS = ['pendente', 'em_tratamento', 'pronto', 'rejeitado', 'entregue'];

    /**
     * @return BelongsTo<Aluno, $this>
     */
    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<DocumentoOficial, $this>
     */
    public function documento(): BelongsTo
    {
        return $this->belongsTo(DocumentoOficial::class, 'documento_oficial_id');
    }
}
