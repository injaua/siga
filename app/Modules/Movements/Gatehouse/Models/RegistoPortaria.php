<?php

namespace App\Modules\Movements\Gatehouse\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Students\Models\Aluno;
use Database\Factories\RegistoPortariaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Entrada e saída de uma pessoa na portaria (visitante, aluno fora de horas, funcionário, fornecedor).
 */
#[Table('registos_portaria')]
#[Fillable(['tipo_pessoa', 'nome', 'documento', 'aluno_id', 'motivo', 'pessoa_visitada', 'entrada_em', 'saida_em', 'viatura', 'autorizado_por', 'observacoes', 'user_id'])]
#[UseFactory(RegistoPortariaFactory::class)]
class RegistoPortaria extends Model
{
    /** @use HasFactory<RegistoPortariaFactory> */
    use HasFactory, PertenceAEscola;

    public const TIPOS = ['visitante', 'aluno', 'funcionario', 'encarregado', 'fornecedor', 'outro'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entrada_em' => 'datetime',
            'saida_em' => 'datetime',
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
