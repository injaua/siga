<?php

namespace App\Modules\Cafeteria\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\EmentaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Refeição da ementa do refeitório num dia (pequeno-almoço, almoço, lanche ou jantar).
 */
#[Table('ementas')]
#[Fillable(['data', 'refeicao', 'prato', 'descricao', 'preco'])]
#[UseFactory(EmentaFactory::class)]
class Ementa extends Model
{
    /** @use HasFactory<EmentaFactory> */
    use HasFactory, PertenceAEscola;

    public const REFEICOES = ['pequeno_almoco', 'almoco', 'lanche', 'jantar'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'date:Y-m-d',
            'preco' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<RefeicaoServida, $this>
     */
    public function servidas(): HasMany
    {
        return $this->hasMany(RefeicaoServida::class);
    }
}
