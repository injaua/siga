<?php

namespace App\Modules\Examinations\Models;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Exame de uma disciplina para uma classe (época normal, recorrência ou especial), com a sala,
 * os vigilantes e as inscrições dos alunos.
 */
#[Table('exames')]
#[Fillable(['ano_lectivo_id', 'disciplina_id', 'classe', 'epoca', 'data', 'hora_inicio', 'duracao', 'sala', 'estado', 'observacoes'])]
class Exame extends Model
{
    use PertenceAEscola;

    public const EPOCAS = ['normal', 'recorrencia', 'especial'];

    public const ESTADOS = ['agendado', 'realizado', 'cancelado'];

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
     * @return BelongsTo<AnoLectivo, $this>
     */
    public function anoLectivo(): BelongsTo
    {
        return $this->belongsTo(AnoLectivo::class);
    }

    /**
     * @return BelongsTo<Disciplina, $this>
     */
    public function disciplina(): BelongsTo
    {
        return $this->belongsTo(Disciplina::class);
    }

    /**
     * @return BelongsToMany<Professor, $this>
     */
    public function vigilantes(): BelongsToMany
    {
        return $this->belongsToMany(Professor::class, 'exame_vigilantes');
    }

    /**
     * @return HasMany<InscricaoExame, $this>
     */
    public function inscricoes(): HasMany
    {
        return $this->hasMany(InscricaoExame::class);
    }

    /**
     * Intervalo do exame em minutos desde a meia-noite (para detectar sobreposições).
     *
     * @return array{0: int, 1: int}
     */
    public function intervalo(): array
    {
        [$horas, $minutos] = array_map('intval', explode(':', substr((string) $this->hora_inicio, 0, 5)));
        $inicio = $horas * 60 + $minutos;

        return [$inicio, $inicio + $this->duracao];
    }
}
