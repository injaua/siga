<?php

namespace App\Modules\Academic\Models;

use App\Modules\Academic\Policies\TurmaPolicy;
use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Timetables\Models\Horario;
use Database\Factories\TurmaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(TurmaFactory::class)]
#[UsePolicy(TurmaPolicy::class)]
#[Table('turmas')]
#[Fillable(['ano_lectivo_id', 'nome', 'classe', 'turno', 'sala'])]
class Turma extends Model
{
    /** @use HasFactory<TurmaFactory> */
    use HasFactory, PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'classe' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<AnoLectivo, $this>
     */
    public function anoLectivo(): BelongsTo
    {
        return $this->belongsTo(AnoLectivo::class);
    }

    /**
     * @return HasMany<TurmaDisciplina, $this>
     */
    public function turmaDisciplinas(): HasMany
    {
        return $this->hasMany(TurmaDisciplina::class);
    }

    /**
     * @return HasMany<Matricula, $this>
     */
    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class);
    }

    /**
     * @return HasMany<Horario, $this>
     */
    public function horarios(): HasMany
    {
        return $this->hasMany(Horario::class);
    }

    /**
     * Matrículas activas, isto é, os alunos que frequentam a turma.
     *
     * @return HasMany<Matricula, $this>
     */
    public function matriculasActivas(): HasMany
    {
        return $this->matriculas()->where('estado', EstadoMatricula::Activa->value);
    }
}
