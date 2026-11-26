<?php

namespace App\Modules\Academic\Models;

use App\Modules\Assessments\Models\Tarefa;
use App\Modules\Attendance\Models\Presenca;
use App\Modules\Schools\Models\Concerns\PertenceAEscolaAtraves;
use Database\Factories\AulaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(AulaFactory::class)]
#[Table('aulas')]
#[Fillable(['turma_disciplina_id', 'titulo', 'descricao', 'data'])]
class Aula extends Model
{
    /** @use HasFactory<AulaFactory> */
    use HasFactory, PertenceAEscolaAtraves;

    public const RELACAO_ESCOLA = 'turmaDisciplina';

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
     * @return BelongsTo<TurmaDisciplina, $this>
     */
    public function turmaDisciplina(): BelongsTo
    {
        return $this->belongsTo(TurmaDisciplina::class);
    }

    /**
     * @return HasMany<ConteudoAula, $this>
     */
    public function conteudos(): HasMany
    {
        return $this->hasMany(ConteudoAula::class);
    }

    /**
     * @return HasMany<Material, $this>
     */
    public function materiais(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    /**
     * @return HasMany<Tarefa, $this>
     */
    public function tarefas(): HasMany
    {
        return $this->hasMany(Tarefa::class);
    }

    /**
     * @return HasMany<Presenca, $this>
     */
    public function presencas(): HasMany
    {
        return $this->hasMany(Presenca::class);
    }
}
