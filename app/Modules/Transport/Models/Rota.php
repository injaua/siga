<?php

namespace App\Modules\Transport\Models;

use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\RotaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Rota do transporte escolar: viatura, motorista, turno, horário, paragens e valor mensal.
 */
#[Table('rotas_transporte')]
#[Fillable(['nome', 'viatura_id', 'motorista_id', 'turno', 'hora_partida', 'hora_regresso', 'paragens', 'valor_mensal', 'activo'])]
#[UseFactory(RotaFactory::class)]
class Rota extends Model
{
    /** @use HasFactory<RotaFactory> */
    use HasFactory, PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor_mensal' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Viatura, $this>
     */
    public function viatura(): BelongsTo
    {
        return $this->belongsTo(Viatura::class);
    }

    /**
     * @return BelongsTo<Funcionario, $this>
     */
    public function motorista(): BelongsTo
    {
        return $this->belongsTo(Funcionario::class, 'motorista_id');
    }

    /**
     * @return HasMany<InscricaoTransporte, $this>
     */
    public function inscricoes(): HasMany
    {
        return $this->hasMany(InscricaoTransporte::class, 'rota_id');
    }
}
