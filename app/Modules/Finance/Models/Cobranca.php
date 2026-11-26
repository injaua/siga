<?php

namespace App\Modules\Finance\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Students\Models\Aluno;
use Database\Factories\CobrancaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Valor a pagar por um aluno (propina de um mês, taxa…), com o estado do pagamento.
 */
#[Table('cobrancas')]
#[Fillable(['aluno_id', 'rubrica_id', 'descricao', 'referencia', 'valor', 'valor_pago', 'vencimento', 'estado', 'lembrete_em'])]
#[UseFactory(CobrancaFactory::class)]
class Cobranca extends Model
{
    /** @use HasFactory<CobrancaFactory> */
    use HasFactory, PertenceAEscola;

    public const ESTADOS = ['pendente', 'parcial', 'paga', 'anulada'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'valor_pago' => 'decimal:2',
            'vencimento' => 'date:Y-m-d',
            'lembrete_em' => 'datetime',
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
     * @return BelongsTo<Rubrica, $this>
     */
    public function rubrica(): BelongsTo
    {
        return $this->belongsTo(Rubrica::class);
    }

    /**
     * @return HasMany<Pagamento, $this>
     */
    public function pagamentos(): HasMany
    {
        return $this->hasMany(Pagamento::class);
    }

    public function emDivida(): float
    {
        return max(0, round((float) $this->valor - (float) $this->valor_pago, 2));
    }

    public function isVencida(): bool
    {
        return in_array($this->estado, ['pendente', 'parcial'], true) && $this->vencimento->isPast();
    }
}
