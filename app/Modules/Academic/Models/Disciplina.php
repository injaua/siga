<?php

namespace App\Modules\Academic\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\DisciplinaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(DisciplinaFactory::class)]
#[Table('disciplinas')]
#[Fillable(['nome', 'codigo'])]
class Disciplina extends Model
{
    /** @use HasFactory<DisciplinaFactory> */
    use HasFactory, PertenceAEscola;

    /**
     * @return HasMany<TurmaDisciplina, $this>
     */
    public function turmaDisciplinas(): HasMany
    {
        return $this->hasMany(TurmaDisciplina::class);
    }
}
