<?php

namespace App\Modules\Movements\Stock\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Entrada (compra, doação, devolução) ou saída (consumo, requisição, perda) de um artigo do armazém.
 */
#[Table('movimentos_stock')]
#[Fillable(['artigo_id', 'tipo', 'motivo', 'quantidade', 'custo_unitario', 'data', 'documento', 'terceiro', 'observacoes', 'user_id'])]
class MovimentoStock extends Model
{
    use PertenceAEscola;

    /**
     * Motivos aceites por tipo de movimento.
     *
     * @var array<string, list<string>>
     */
    public const MOTIVOS = [
        'entrada' => ['compra', 'doacao', 'devolucao', 'ajuste'],
        'saida' => ['consumo', 'requisicao', 'perda', 'ajuste'],
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'date:Y-m-d',
            'quantidade' => 'decimal:2',
            'custo_unitario' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Artigo, $this>
     */
    public function artigo(): BelongsTo
    {
        return $this->belongsTo(Artigo::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
