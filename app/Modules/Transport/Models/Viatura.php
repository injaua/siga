<?php

namespace App\Modules\Transport\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\ViaturaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Viatura do transporte escolar, com a lotação e a validade do seguro e da inspecção.
 */
#[Table('viaturas')]
#[Fillable(['matricula', 'marca', 'modelo', 'lotacao', 'estado', 'seguro_valido_ate', 'inspeccao_valida_ate', 'observacoes'])]
#[UseFactory(ViaturaFactory::class)]
class Viatura extends Model
{
    /** @use HasFactory<ViaturaFactory> */
    use HasFactory, PertenceAEscola;

    public const ESTADOS = ['operacional', 'em_manutencao', 'inactiva'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'seguro_valido_ate' => 'date:Y-m-d',
            'inspeccao_valida_ate' => 'date:Y-m-d',
        ];
    }

    /**
     * @return HasMany<Rota, $this>
     */
    public function rotas(): HasMany
    {
        return $this->hasMany(Rota::class);
    }
}
