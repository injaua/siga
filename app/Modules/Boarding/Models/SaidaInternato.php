<?php

namespace App\Modules\Boarding\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Saída de um aluno interno (fim-de-semana, consulta, férias), autorizada pelo encarregado, e o regresso.
 */
#[Table('saidas_internato')]
#[Fillable(['aluno_id', 'saida_em', 'regresso_previsto', 'regresso_em', 'motivo', 'autorizado_por', 'acompanhante', 'user_id'])]
class SaidaInternato extends Model
{
    use PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'saida_em' => 'datetime',
            'regresso_previsto' => 'datetime',
            'regresso_em' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
