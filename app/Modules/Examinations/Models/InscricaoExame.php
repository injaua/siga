<?php

namespace App\Modules\Examinations\Models;

use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Inscrição de um aluno num exame, com a presença, a nota e as ocorrências.
 */
#[Table('inscricoes_exames')]
#[Fillable(['exame_id', 'aluno_id', 'presente', 'nota', 'ocorrencia'])]
class InscricaoExame extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'presente' => 'boolean',
            'nota' => 'decimal:1',
        ];
    }

    /**
     * @return BelongsTo<Exame, $this>
     */
    public function exame(): BelongsTo
    {
        return $this->belongsTo(Exame::class);
    }

    /**
     * @return BelongsTo<Aluno, $this>
     */
    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }
}
