<?php

namespace App\Modules\Timetables\Models;

use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Schools\Models\Concerns\PertenceAEscolaAtraves;
use App\Modules\Timetables\Enums\DiaSemana;
use Database\Factories\HorarioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Uma célula da grelha horária: a disciplina de uma turma num dia e tempo lectivo.
 */
#[UseFactory(HorarioFactory::class)]
#[Table('horarios')]
#[Fillable(['turma_id', 'turma_disciplina_id', 'dia_semana', 'tempo_lectivo_id', 'sala'])]
class Horario extends Model
{
    /** @use HasFactory<HorarioFactory> */
    use HasFactory, PertenceAEscolaAtraves;

    public const RELACAO_ESCOLA = 'turma';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dia_semana' => DiaSemana::class,
        ];
    }

    /**
     * @return BelongsTo<Turma, $this>
     */
    public function turma(): BelongsTo
    {
        return $this->belongsTo(Turma::class);
    }

    /**
     * @return BelongsTo<TurmaDisciplina, $this>
     */
    public function turmaDisciplina(): BelongsTo
    {
        return $this->belongsTo(TurmaDisciplina::class);
    }

    /**
     * @return BelongsTo<TempoLectivo, $this>
     */
    public function tempoLectivo(): BelongsTo
    {
        return $this->belongsTo(TempoLectivo::class);
    }
}
