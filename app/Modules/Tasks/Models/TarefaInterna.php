<?php

namespace App\Modules\Tasks\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tarefa atribuída a um membro da equipa da escola (não confundir com os trabalhos dos alunos).
 */
#[Table('tarefas_internas')]
#[Fillable(['titulo', 'descricao', 'responsavel_id', 'criado_por', 'prioridade', 'prazo', 'estado', 'concluida_em', 'notas'])]
class TarefaInterna extends Model
{
    use PertenceAEscola;

    public const PRIORIDADES = ['baixa', 'normal', 'alta', 'urgente'];

    public const ESTADOS = ['pendente', 'em_curso', 'concluida', 'cancelada'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'prazo' => 'date:Y-m-d',
            'concluida_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsavel_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'criado_por');
    }
}
