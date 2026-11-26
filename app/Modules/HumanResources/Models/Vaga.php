<?php

namespace App\Modules\HumanResources\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\VagaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Vaga de recrutamento (processo de contratação).
 */
#[Table('vagas')]
#[Fillable(['titulo', 'cargo', 'descricao', 'requisitos', 'quantidade', 'data_limite', 'estado'])]
#[UseFactory(VagaFactory::class)]
class Vaga extends Model
{
    /** @use HasFactory<VagaFactory> */
    use HasFactory, PertenceAEscola;

    public const ESTADOS = ['aberta', 'em_seleccao', 'fechada'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_limite' => 'date:Y-m-d',
        ];
    }

    /**
     * @return HasMany<Candidatura, $this>
     */
    public function candidaturas(): HasMany
    {
        return $this->hasMany(Candidatura::class);
    }
}
