<?php

namespace App\Modules\HumanResources\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Avaliação de desempenho de um professor ou funcionário num período, por critérios (1 a 5), com homologação e premiação.
 */
#[Table('avaliacoes_desempenho')]
#[Fillable(['professor_id', 'funcionario_id', 'ano', 'trimestre', 'criterios', 'classificacao', 'mencao', 'pontos_fortes', 'a_melhorar', 'estado', 'avaliador_id', 'homologado_por', 'homologado_em', 'premiado', 'premio', 'comentario_avaliado', 'visto_em'])]
class AvaliacaoDesempenho extends Model
{
    use PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'criterios' => 'array',
            'classificacao' => 'decimal:1',
            'homologado_em' => 'datetime',
            'premiado' => 'boolean',
            'visto_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Professor, $this>
     */
    public function professor(): BelongsTo
    {
        return $this->belongsTo(Professor::class);
    }

    /**
     * @return BelongsTo<Funcionario, $this>
     */
    public function funcionario(): BelongsTo
    {
        return $this->belongsTo(Funcionario::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function avaliador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'avaliador_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function homologador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'homologado_por');
    }
}
