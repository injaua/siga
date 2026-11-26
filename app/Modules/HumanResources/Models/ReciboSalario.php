<?php

namespace App\Modules\HumanResources\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Recibo de vencimento de um funcionário num processamento salarial.
 */
#[Table('recibos_salario')]
#[Fillable(['processamento_salarial_id', 'funcionario_id', 'salario_base', 'subsidios', 'dias_falta', 'desconto_faltas', 'inss', 'irps', 'outros_descontos', 'liquido'])]
class ReciboSalario extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'salario_base' => 'decimal:2',
            'subsidios' => 'decimal:2',
            'desconto_faltas' => 'decimal:2',
            'inss' => 'decimal:2',
            'irps' => 'decimal:2',
            'outros_descontos' => 'decimal:2',
            'liquido' => 'decimal:2',
            'dias_falta' => 'decimal:1',
        ];
    }

    /**
     * @return BelongsTo<ProcessamentoSalarial, $this>
     */
    public function processamento(): BelongsTo
    {
        return $this->belongsTo(ProcessamentoSalarial::class, 'processamento_salarial_id');
    }

    /**
     * @return BelongsTo<Funcionario, $this>
     */
    public function funcionario(): BelongsTo
    {
        return $this->belongsTo(Funcionario::class);
    }
}
