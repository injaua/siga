<?php

namespace App\Modules\Calendar\Models;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Período do calendário escolar oficial: trimestres, interrupções lectivas, feriados, épocas de exames e de matrículas.
 */
#[Table('periodos_calendario')]
#[Fillable(['ano_lectivo_id', 'tipo', 'nome', 'inicio', 'fim', 'descricao'])]
class PeriodoCalendario extends Model
{
    use PertenceAEscola;

    public const TIPOS = ['trimestre', 'interrupcao', 'feriado', 'exames', 'matriculas', 'avaliacoes', 'outro'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inicio' => 'date:Y-m-d',
            'fim' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<AnoLectivo, $this>
     */
    public function anoLectivo(): BelongsTo
    {
        return $this->belongsTo(AnoLectivo::class);
    }
}
