<?php

namespace App\Modules\Assessments\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscolaAtraves;
use App\Modules\Students\Models\Aluno;
use Database\Factories\SubmissaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(SubmissaoFactory::class)]
#[Table('submissoes')]
#[Fillable(['tarefa_id', 'aluno_id', 'resposta', 'ficheiro', 'nome_original', 'nota', 'feedback', 'avaliado_em'])]
#[Hidden(['ficheiro'])]
class Submissao extends Model
{
    /** @use HasFactory<SubmissaoFactory> */
    use HasFactory, PertenceAEscolaAtraves;

    public const RELACAO_ESCOLA = 'tarefa';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nota' => 'float',
            'avaliado_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Tarefa, $this>
     */
    public function tarefa(): BelongsTo
    {
        return $this->belongsTo(Tarefa::class);
    }

    /**
     * @return BelongsTo<Aluno, $this>
     */
    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }

    public function isAvaliada(): bool
    {
        return $this->avaliado_em !== null;
    }
}
