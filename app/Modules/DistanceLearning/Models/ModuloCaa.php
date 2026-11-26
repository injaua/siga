<?php

namespace App\Modules\DistanceLearning\Models;

use App\Modules\Academic\Models\Disciplina;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Módulo de estudo do ensino à distância (disciplina e classe), distribuído aos alunos do CAA.
 */
#[Table('modulos_caa')]
#[Fillable(['disciplina_id', 'classe', 'numero', 'titulo', 'descricao', 'documento_id'])]
class ModuloCaa extends Model
{
    use PertenceAEscola;

    /**
     * @return BelongsTo<Disciplina, $this>
     */
    public function disciplina(): BelongsTo
    {
        return $this->belongsTo(Disciplina::class);
    }

    /**
     * @return HasMany<EntregaModuloCaa, $this>
     */
    public function entregas(): HasMany
    {
        return $this->hasMany(EntregaModuloCaa::class, 'modulo_id');
    }

    /**
     * @return HasMany<AvaliacaoCaa, $this>
     */
    public function avaliacoes(): HasMany
    {
        return $this->hasMany(AvaliacaoCaa::class, 'modulo_id');
    }
}
