<?php

namespace App\Modules\Accounting\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Linha de um lançamento: débito ou crédito numa conta.
 */
#[Table('lancamento_linhas')]
#[Fillable(['lancamento_id', 'conta_id', 'debito', 'credito'])]
class LancamentoLinha extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'debito' => 'decimal:2',
            'credito' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Lancamento, $this>
     */
    public function lancamento(): BelongsTo
    {
        return $this->belongsTo(Lancamento::class);
    }

    /**
     * @return BelongsTo<ContaContabilistica, $this>
     */
    public function conta(): BelongsTo
    {
        return $this->belongsTo(ContaContabilistica::class, 'conta_id');
    }
}
