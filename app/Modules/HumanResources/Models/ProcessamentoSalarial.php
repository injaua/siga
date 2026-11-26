<?php

namespace App\Modules\HumanResources\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Processamento dos salários de um mês: recibos de cada funcionário; ao fechar, gera a saída de
 * caixa correspondente e deixa de poder ser alterado.
 */
#[Table('processamentos_salariais')]
#[Fillable(['referencia', 'estado', 'total_bruto', 'total_descontos', 'total_liquido', 'fechado_em', 'user_id'])]
class ProcessamentoSalarial extends Model
{
    use PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_bruto' => 'decimal:2',
            'total_descontos' => 'decimal:2',
            'total_liquido' => 'decimal:2',
            'fechado_em' => 'datetime',
        ];
    }

    /**
     * @return HasMany<ReciboSalario, $this>
     */
    public function recibos(): HasMany
    {
        return $this->hasMany(ReciboSalario::class);
    }
}
