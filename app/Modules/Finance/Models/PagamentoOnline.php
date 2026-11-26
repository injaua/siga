<?php

namespace App\Modules\Finance\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pagamento electrónico de uma cobrança (M-Pesa, e-Mola): pedido ao provedor, confirmação e o pagamento registado.
 */
#[Table('pagamentos_online')]
#[Fillable(['cobranca_id', 'user_id', 'metodo', 'telefone', 'valor', 'referencia', 'id_externo', 'estado', 'mensagem', 'pagamento_id', 'confirmado_em'])]
class PagamentoOnline extends Model
{
    use PertenceAEscola;

    public const METODOS = ['mpesa', 'emola'];

    public const ESTADOS = ['pendente', 'confirmado', 'falhado'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'confirmado_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Cobranca, $this>
     */
    public function cobranca(): BelongsTo
    {
        return $this->belongsTo(Cobranca::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Pagamento, $this>
     */
    public function pagamento(): BelongsTo
    {
        return $this->belongsTo(Pagamento::class);
    }
}
