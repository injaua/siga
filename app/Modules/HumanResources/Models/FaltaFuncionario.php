<?php

namespace App\Modules\HumanResources\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\FaltaFuncionarioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Falta de um funcionário; as injustificadas descontam no salário do mês.
 */
#[Table('faltas_funcionarios')]
#[Fillable(['funcionario_id', 'data', 'tipo', 'dias', 'motivo'])]
#[UseFactory(FaltaFuncionarioFactory::class)]
class FaltaFuncionario extends Model
{
    /** @use HasFactory<FaltaFuncionarioFactory> */
    use HasFactory, PertenceAEscola;

    public const TIPOS = ['justificada', 'injustificada'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'date:Y-m-d',
            'dias' => 'decimal:1',
        ];
    }

    /**
     * @return BelongsTo<Funcionario, $this>
     */
    public function funcionario(): BelongsTo
    {
        return $this->belongsTo(Funcionario::class);
    }
}
