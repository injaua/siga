<?php

namespace App\Modules\DistanceLearning\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscolaAtraves;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Entrega de um módulo a um aluno do ensino à distância.
 */
#[Table('entregas_modulo_caa')]
#[Fillable(['modulo_id', 'aluno_id', 'entregue_em'])]
class EntregaModuloCaa extends Model
{
    use PertenceAEscolaAtraves;

    public const RELACAO_ESCOLA = 'modulo';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entregue_em' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<ModuloCaa, $this>
     */
    public function modulo(): BelongsTo
    {
        return $this->belongsTo(ModuloCaa::class, 'modulo_id');
    }

    /**
     * @return BelongsTo<Aluno, $this>
     */
    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }
}
