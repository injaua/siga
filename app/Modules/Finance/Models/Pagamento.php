<?php

namespace App\Modules\Finance\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pagamento (total ou parcial) de uma cobrança, com recibo numerado.
 */
#[Table('pagamentos')]
#[Fillable(['cobranca_id', 'recibo', 'valor', 'data', 'metodo', 'referencia', 'user_id'])]
class Pagamento extends Model
{
    use PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'data' => 'date:Y-m-d',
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
}
