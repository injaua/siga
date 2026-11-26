<?php

namespace App\Modules\Finance\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\RubricaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Rubrica de cobrança da escola (propina mensal, taxa de matrícula, exame, uniforme, multa…).
 */
#[Table('rubricas')]
#[Fillable(['nome', 'tipo', 'valor', 'periodicidade', 'classe', 'activo'])]
#[UseFactory(RubricaFactory::class)]
class Rubrica extends Model
{
    /** @use HasFactory<RubricaFactory> */
    use HasFactory, PertenceAEscola;

    public const TIPOS = ['propina', 'matricula', 'taxa', 'exame', 'material', 'multa', 'outro'];

    public const PERIODICIDADES = ['unica', 'mensal', 'trimestral', 'anual'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Cobranca, $this>
     */
    public function cobrancas(): HasMany
    {
        return $this->hasMany(Cobranca::class);
    }
}
