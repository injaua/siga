<?php

namespace App\Modules\Students\Models;

use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Assessments\Models\Submissao;
use App\Modules\Attendance\Models\Presenca;
use App\Modules\Grades\Models\Nota;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\AlunoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table('alunos')]
#[Fillable([
    'user_id', 'numero_matricula', 'data_nascimento', 'sexo', 'bi', 'naturalidade',
    'morada', 'encarregado_nome', 'encarregado_contacto',
])]
#[UseFactory(AlunoFactory::class)]
class Aluno extends Model
{
    /** @use HasFactory<AlunoFactory> */
    use HasFactory, PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_nascimento' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Matricula, $this>
     */
    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class);
    }

    /**
     * Matrícula activa no ano lectivo corrente.
     *
     * @return HasOne<Matricula, $this>
     */
    public function matriculaActual(): HasOne
    {
        return $this->hasOne(Matricula::class)
            ->where('estado', EstadoMatricula::Activa->value)
            ->whereHas('anoLectivo', fn ($query) => $query->where('activo', true))
            ->latestOfMany();
    }

    /**
     * @return BelongsToMany<Encarregado, $this>
     */
    public function encarregados(): BelongsToMany
    {
        return $this->belongsToMany(Encarregado::class, 'aluno_encarregado')
            ->withPivot('parentesco')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Nota, $this>
     */
    public function notas(): HasMany
    {
        return $this->hasMany(Nota::class);
    }

    /**
     * @return HasMany<Presenca, $this>
     */
    public function presencas(): HasMany
    {
        return $this->hasMany(Presenca::class);
    }

    /**
     * @return HasMany<Submissao, $this>
     */
    public function submissoes(): HasMany
    {
        return $this->hasMany(Submissao::class);
    }

    /**
     * Gera o próximo número de matrícula no formato AAAA0001.
     */
    public static function gerarNumeroMatricula(int $ano): string
    {
        $ultimo = static::query()
            ->where('numero_matricula', 'like', $ano.'%')
            ->orderByDesc('numero_matricula')
            ->value('numero_matricula');

        $sequencia = $ultimo ? ((int) substr($ultimo, 4)) + 1 : 1;

        return $ano.str_pad((string) $sequencia, 4, '0', STR_PAD_LEFT);
    }
}
