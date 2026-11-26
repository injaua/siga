<?php

namespace App\Modules\Academic\Models;

use App\Modules\Academic\Policies\TurmaDisciplinaPolicy;
use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Grades\Models\Nota;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscolaAtraves;
use App\Modules\Students\Models\Aluno;
use App\Modules\Teachers\Models\Professor;
use App\Modules\Timetables\Models\Horario;
use Database\Factories\TurmaDisciplinaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Ligação pedagógica: quem (professor) ensina o quê (disciplina) para quem (turma).
 */
#[UseFactory(TurmaDisciplinaFactory::class)]
#[UsePolicy(TurmaDisciplinaPolicy::class)]
#[Table('turma_disciplinas')]
#[Fillable(['turma_id', 'disciplina_id', 'professor_id', 'carga_horaria'])]
class TurmaDisciplina extends Model
{
    /** @use HasFactory<TurmaDisciplinaFactory> */
    use HasFactory, PertenceAEscolaAtraves;

    public const RELACAO_ESCOLA = 'turma';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'carga_horaria' => 'integer',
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
     * @return BelongsTo<Disciplina, $this>
     */
    public function disciplina(): BelongsTo
    {
        return $this->belongsTo(Disciplina::class);
    }

    /**
     * @return BelongsTo<Professor, $this>
     */
    public function professor(): BelongsTo
    {
        return $this->belongsTo(Professor::class);
    }

    /**
     * @return HasMany<Aula, $this>
     */
    public function aulas(): HasMany
    {
        return $this->hasMany(Aula::class);
    }

    /**
     * Tempos lectivos atribuídos na grelha horária da turma.
     *
     * @return HasMany<Horario, $this>
     */
    public function horarios(): HasMany
    {
        return $this->hasMany(Horario::class);
    }

    /**
     * @return HasMany<Nota, $this>
     */
    public function notas(): HasMany
    {
        return $this->hasMany(Nota::class);
    }

    /**
     * Restringe às ligações que o utilizador pode consultar: todas (supervisão pedagógica), as
     * que lecciona, e as turmas dos alunos que representa. Para alunos e encarregados de
     * educação, $foco limita a um único aluno (o educando escolhido).
     *
     * @param  Builder<TurmaDisciplina>  $query
     */
    #[Scope]
    protected function visivelPara(Builder $query, User $user, ?Aluno $foco = null): void
    {
        if ($user->supervisionaPedagogia()) {
            return;
        }

        $matriculasActivas = fn (array $alunoIds) => Matricula::query()
            ->select('turma_id')
            ->whereIn('aluno_id', $alunoIds)
            ->where('estado', EstadoMatricula::Activa->value);

        if ($foco !== null) {
            $query->whereIn('turma_id', $matriculasActivas([$foco->id]));

            return;
        }

        $query->where(fn (Builder $sub) => $sub
            ->where('professor_id', $user->professor?->id ?? 0)
            ->when($user->isAreaAluno(), fn (Builder $aluno) => $aluno
                ->orWhereIn('turma_id', $matriculasActivas($user->alunosRepresentados()->pluck('id')->all()))));
    }

    public function isLeccionadaPor(User $user): bool
    {
        return $user->professor !== null && $this->professor_id === $user->professor->id;
    }

    /**
     * O encarregado tem pelo menos um educando matriculado na turma.
     */
    public function temEducandoMatriculado(User $user): bool
    {
        return $user->temPermissao('portal.encarregado') && Matricula::query()
            ->whereIn('aluno_id', $user->alunosRepresentados()->pluck('id'))
            ->where('turma_id', $this->turma_id)
            ->where('estado', EstadoMatricula::Activa->value)
            ->exists();
    }

    public function temAlunoMatriculado(User $user): bool
    {
        return $user->aluno !== null && Matricula::query()
            ->where('aluno_id', $user->aluno->id)
            ->where('turma_id', $this->turma_id)
            ->where('estado', EstadoMatricula::Activa->value)
            ->exists();
    }
}
