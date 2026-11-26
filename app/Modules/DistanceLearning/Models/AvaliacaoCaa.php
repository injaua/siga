<?php

namespace App\Modules\DistanceLearning\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Avaliação de um módulo do CAA realizada por um aluno, com a nota e a entrega do resultado.
 */
#[Table('avaliacoes_caa')]
#[Fillable(['modulo_id', 'aluno_id', 'data', 'nota', 'observacoes', 'resultado_entregue_em'])]
class AvaliacaoCaa extends Model
{
    use PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'date:Y-m-d',
            'nota' => 'decimal:1',
            'resultado_entregue_em' => 'datetime',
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
