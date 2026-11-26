<?php

namespace App\Modules\Accounting\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\ContaContabilisticaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Conta do plano de contas simplificado da escola (inspirado no PGC-NIRF de Moçambique).
 */
#[Table('contas_contabilisticas')]
#[Fillable(['codigo', 'nome', 'tipo'])]
#[UseFactory(ContaContabilisticaFactory::class)]
class ContaContabilistica extends Model
{
    /** @use HasFactory<ContaContabilisticaFactory> */
    use HasFactory, PertenceAEscola;

    /**
     * Tipos de conta: activo e gastos têm saldo devedor; passivo, capital e rendimentos, credor.
     */
    public const TIPOS = ['activo', 'passivo', 'capital', 'rendimento', 'gasto'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sistema' => 'boolean',
        ];
    }

    /**
     * @return HasMany<LancamentoLinha, $this>
     */
    public function linhas(): HasMany
    {
        return $this->hasMany(LancamentoLinha::class, 'conta_id');
    }

    public function isDevedora(): bool
    {
        return in_array($this->tipo, ['activo', 'gasto'], true);
    }
}
