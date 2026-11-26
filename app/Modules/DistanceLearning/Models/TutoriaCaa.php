<?php

namespace App\Modules\DistanceLearning\Models;

use App\Modules\Academic\Models\Disciplina;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sessão de tutoria ou encontro de orientação do CAA, divulgada aos alunos da classe.
 */
#[Table('tutorias_caa')]
#[Fillable(['disciplina_id', 'classe', 'tipo', 'tema', 'data', 'hora_inicio', 'hora_fim', 'local', 'tutor', 'observacoes'])]
class TutoriaCaa extends Model
{
    use PertenceAEscola;

    public const TIPOS = ['orientacao', 'tutoria', 'distribuicao', 'avaliacao'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<Disciplina, $this>
     */
    public function disciplina(): BelongsTo
    {
        return $this->belongsTo(Disciplina::class);
    }
}
