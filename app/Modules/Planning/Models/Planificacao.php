<?php

namespace App\Modules\Planning\Models;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\Turma;
use App\Modules\Identity\Models\User;
use App\Modules\Planning\Enums\TipoPlanificacao;
use App\Modules\Planning\Policies\PlanificacaoPolicy;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Teachers\Models\Professor;
use Database\Factories\PlanificacaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Documento da planificação pedagógica (programa de ensino, plano analítico, plano quinzenal ou
 * plano de aula) de uma classe e disciplina. O nível de ensino e o ciclo vêm da classe.
 */
#[UseFactory(PlanificacaoFactory::class)]
#[UsePolicy(PlanificacaoPolicy::class)]
#[Table('planificacoes')]
#[Fillable([
    'tipo', 'ano_lectivo_id', 'classe', 'disciplina_id', 'trimestre', 'data_inicio', 'data_fim', 'plano_pai_id', 'documento_quinzenal_id',
    'professor_id', 'data', 'hora_inicio', 'duracao', 'titulo', 'cabecalho', 'texto', 'campos', 'linhas', 'origem',
    'ficheiro_path', 'ficheiro_nome', 'user_id',
])]
class Planificacao extends Model
{
    /** @use HasFactory<PlanificacaoFactory> */
    use HasFactory, PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoPlanificacao::class,
            'classe' => 'integer',
            'trimestre' => 'integer',
            'duracao' => 'integer',
            'data_inicio' => 'date:Y-m-d',
            'data_fim' => 'date:Y-m-d',
            'data' => 'date:Y-m-d',
            'cabecalho' => 'array',
            'campos' => 'array',
            'linhas' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Disciplina, $this>
     */
    public function disciplina(): BelongsTo
    {
        return $this->belongsTo(Disciplina::class);
    }

    /**
     * @return BelongsTo<AnoLectivo, $this>
     */
    public function anoLectivo(): BelongsTo
    {
        return $this->belongsTo(AnoLectivo::class);
    }

    /**
     * Documento a que este se subordina (ex.: o plano quinzenal de um plano de aula).
     *
     * @return BelongsTo<Planificacao, $this>
     */
    public function pai(): BelongsTo
    {
        return $this->belongsTo(self::class, 'plano_pai_id');
    }

    /**
     * Plano quinzenal (ficheiro do arquivo) de que o plano de aula depende.
     *
     * @return BelongsTo<DocumentoPlanificacao, $this>
     */
    public function quinzenal(): BelongsTo
    {
        return $this->belongsTo(DocumentoPlanificacao::class, 'documento_quinzenal_id');
    }

    /**
     * @return HasMany<Planificacao, $this>
     */
    public function filhos(): HasMany
    {
        return $this->hasMany(self::class, 'plano_pai_id');
    }

    /**
     * Professor autor do plano de aula.
     *
     * @return BelongsTo<Professor, $this>
     */
    public function professor(): BelongsTo
    {
        return $this->belongsTo(Professor::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Turmas em que o plano de aula é usado.
     *
     * @return BelongsToMany<Turma, $this>
     */
    public function turmas(): BelongsToMany
    {
        return $this->belongsToMany(Turma::class, 'planificacao_turma');
    }
}
