<?php

namespace App\Modules\Assessments\Models;

use App\Modules\Academic\Models\Aula;
use App\Modules\Schools\Models\Concerns\PertenceAEscolaAtraves;
use Database\Factories\TarefaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(TarefaFactory::class)]
#[Table('tarefas')]
#[Fillable(['aula_id', 'titulo', 'descricao', 'data_limite'])]
class Tarefa extends Model
{
    /** @use HasFactory<TarefaFactory> */
    use HasFactory, PertenceAEscolaAtraves;

    public const RELACAO_ESCOLA = 'aula';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_limite' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Aula, $this>
     */
    public function aula(): BelongsTo
    {
        return $this->belongsTo(Aula::class);
    }

    /**
     * @return HasMany<Submissao, $this>
     */
    public function submissoes(): HasMany
    {
        return $this->hasMany(Submissao::class);
    }

    public function prazoExpirado(): bool
    {
        return $this->data_limite->isPast();
    }
}
