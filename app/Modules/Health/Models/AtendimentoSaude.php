<?php

namespace App\Modules\Health\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Atendimento de saúde de um aluno na escola (motivo e acção cifrados).
 */
#[Table('atendimentos_saude')]
#[Fillable(['aluno_id', 'data_hora', 'motivo', 'accao', 'encaminhado_para', 'encarregado_contactado', 'user_id'])]
class AtendimentoSaude extends Model
{
    use PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_hora' => 'datetime',
            'motivo' => 'encrypted',
            'accao' => 'encrypted',
            'encarregado_contactado' => 'boolean',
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
