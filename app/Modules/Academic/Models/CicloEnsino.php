<?php

namespace App\Modules\Academic\Models;

use App\Modules\Academic\Enums\Ciclo;
use App\Modules\Schools\Models\Concerns\PertenceAEscolaAtraves;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ciclo de um nível de ensino e as classes que abrange (ex.: I Ciclo do Ensino Secundário, 7.ª a 9.ª).
 */
#[Table('ciclos_ensino')]
#[Fillable(['ciclo', 'classe_inicial', 'classe_final'])]
class CicloEnsino extends Model
{
    use PertenceAEscolaAtraves;

    public const RELACAO_ESCOLA = 'nivelEnsino';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ciclo' => Ciclo::class,
            'classe_inicial' => 'integer',
            'classe_final' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<NivelEnsino, $this>
     */
    public function nivelEnsino(): BelongsTo
    {
        return $this->belongsTo(NivelEnsino::class);
    }

    /**
     * @return list<int>
     */
    public function classes(): array
    {
        return range($this->classe_inicial, $this->classe_final);
    }
}
