<?php

namespace App\Modules\Teachers\Models;

use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\ProfessorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(ProfessorFactory::class)]
#[Table('professores')]
#[Fillable(['user_id', 'especialidade', 'contacto'])]
class Professor extends Model
{
    /** @use HasFactory<ProfessorFactory> */
    use HasFactory, PertenceAEscola;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Disciplinas que o professor lecciona (a especialidade guarda os nomes, para apresentação).
     *
     * @return BelongsToMany<Disciplina, $this>
     */
    public function disciplinas(): BelongsToMany
    {
        return $this->belongsToMany(Disciplina::class, 'disciplina_professor');
    }

    /**
     * @return HasMany<TurmaDisciplina, $this>
     */
    public function turmaDisciplinas(): HasMany
    {
        return $this->hasMany(TurmaDisciplina::class);
    }
}
