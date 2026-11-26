<?php

namespace App\Modules\Admissions\Models;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Turma;
use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Schools\Models\Concerns\PertenceAEscolaAtraves;
use App\Modules\Students\Models\Aluno;
use Database\Factories\MatriculaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(MatriculaFactory::class)]
#[Table('matriculas')]
#[Fillable(['aluno_id', 'turma_id', 'ano_lectivo_id', 'data_matricula', 'estado'])]
class Matricula extends Model
{
    /** @use HasFactory<MatriculaFactory> */
    use HasFactory, PertenceAEscolaAtraves;

    public const RELACAO_ESCOLA = 'turma';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_matricula' => 'date:Y-m-d',
            'estado' => EstadoMatricula::class,
        ];
    }

    /**
     * @return BelongsTo<Aluno, $this>
     */
    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }

    /**
     * @return BelongsTo<Turma, $this>
     */
    public function turma(): BelongsTo
    {
        return $this->belongsTo(Turma::class);
    }

    /**
     * @return BelongsTo<AnoLectivo, $this>
     */
    public function anoLectivo(): BelongsTo
    {
        return $this->belongsTo(AnoLectivo::class);
    }
}
