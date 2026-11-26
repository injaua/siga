<?php

namespace App\Modules\Assessments\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Realização de um teste online por um aluno: respostas, correcção automática e manual e nota (0 a 20).
 */
#[Table('tentativas_questionario')]
#[Fillable(['questionario_id', 'aluno_id', 'iniciada_em', 'limite_em', 'submetida_em', 'ordem', 'respostas', 'correccoes', 'pontos', 'total', 'nota', 'pendente_correcao'])]
class TentativaQuestionario extends Model
{
    use PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'iniciada_em' => 'datetime',
            'limite_em' => 'datetime',
            'submetida_em' => 'datetime',
            'ordem' => 'array',
            'respostas' => 'array',
            'correccoes' => 'array',
            'pontos' => 'decimal:2',
            'total' => 'decimal:2',
            'nota' => 'decimal:1',
            'pendente_correcao' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Questionario, $this>
     */
    public function questionario(): BelongsTo
    {
        return $this->belongsTo(Questionario::class);
    }

    /**
     * @return BelongsTo<Aluno, $this>
     */
    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }
}
