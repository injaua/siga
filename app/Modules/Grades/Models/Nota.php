<?php

namespace App\Modules\Grades\Models;

use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Grades\Enums\TipoNota;
use App\Modules\Schools\Models\Concerns\PertenceAEscolaAtraves;
use App\Modules\Students\Models\Aluno;
use Database\Factories\NotaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(NotaFactory::class)]
#[Table('notas')]
#[Fillable(['aluno_id', 'turma_disciplina_id', 'trimestre', 'tipo', 'numero', 'valor'])]
class Nota extends Model
{
    /** @use HasFactory<NotaFactory> */
    use HasFactory, PertenceAEscolaAtraves;

    public const RELACAO_ESCOLA = 'turmaDisciplina';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoNota::class,
            'valor' => 'float',
            'trimestre' => 'integer',
            'numero' => 'integer',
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
     * @return BelongsTo<TurmaDisciplina, $this>
     */
    public function turmaDisciplina(): BelongsTo
    {
        return $this->belongsTo(TurmaDisciplina::class);
    }
}
