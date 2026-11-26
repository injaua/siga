<?php

namespace App\Modules\Assessments\Models;

use App\Modules\Academic\Models\Disciplina;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\QuestaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Questão do banco de questões de uma disciplina (escolha, verdadeiro/falso, resposta curta ou aberta).
 */
#[Table('questoes')]
#[Fillable(['disciplina_id', 'classe', 'tipo', 'enunciado', 'opcoes', 'resposta', 'cotacao', 'tema', 'dificuldade', 'partilhada', 'user_id'])]
#[UseFactory(QuestaoFactory::class)]
class Questao extends Model
{
    /** @use HasFactory<QuestaoFactory> */
    use HasFactory, PertenceAEscola;

    public const TIPOS = ['escolha_unica', 'escolha_multipla', 'verdadeiro_falso', 'resposta_curta', 'resposta_aberta'];

    public const DIFICULDADES = ['facil', 'media', 'dificil'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opcoes' => 'array',
            'cotacao' => 'decimal:2',
            'partilhada' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Disciplina, $this>
     */
    public function disciplina(): BelongsTo
    {
        return $this->belongsTo(Disciplina::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
