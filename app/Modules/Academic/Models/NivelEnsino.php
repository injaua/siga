<?php

namespace App\Modules\Academic\Models;

use App\Modules\Academic\Enums\NivelEnsino as Nivel;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\NivelEnsinoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Nível de ensino oferecido pela escola (primário ou secundário), dividido em dois ciclos.
 */
#[UseFactory(NivelEnsinoFactory::class)]
#[Table('niveis_ensino')]
#[Fillable(['nivel'])]
class NivelEnsino extends Model
{
    /** @use HasFactory<NivelEnsinoFactory> */
    use HasFactory, PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nivel' => Nivel::class,
        ];
    }

    /**
     * @return HasMany<CicloEnsino, $this>
     */
    public function ciclos(): HasMany
    {
        return $this->hasMany(CicloEnsino::class)->orderBy('ciclo');
    }
}
