<?php

namespace App\Modules\Assessments\Models;

use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Teste online de uma turma e disciplina: questões, período de realização, duração e correcção automática.
 */
#[Table('questionarios')]
#[Fillable(['turma_disciplina_id', 'titulo', 'instrucoes', 'inicio', 'fim', 'duracao_minutos', 'baralhar', 'mostrar_resultado', 'publicado', 'lancamento_pauta', 'user_id'])]
class Questionario extends Model
{
    use PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inicio' => 'datetime',
            'fim' => 'datetime',
            'baralhar' => 'boolean',
            'mostrar_resultado' => 'boolean',
            'publicado' => 'boolean',
            'lancamento_pauta' => 'array',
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
     * @return BelongsToMany<Questao, $this>
     */
    public function questoes(): BelongsToMany
    {
        return $this->belongsToMany(Questao::class, 'questionario_questao')->withPivot(['ordem', 'cotacao'])->orderByPivot('ordem');
    }

    /**
     * @return HasMany<TentativaQuestionario, $this>
     */
    public function tentativas(): HasMany
    {
        return $this->hasMany(TentativaQuestionario::class);
    }
}
