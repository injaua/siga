<?php

namespace App\Modules\Discipline\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Students\Models\Aluno;
use Database\Factories\OcorrenciaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ocorrência de comportamento de um aluno (observação, comportamento positivo ou infracção) e a medida educativa aplicada.
 */
#[Table('ocorrencias_disciplinares')]
#[Fillable(['aluno_id', 'data', 'tipo', 'gravidade', 'descricao', 'local', 'user_id', 'medida', 'medida_descricao', 'medida_inicio', 'medida_fim', 'estado', 'encarregado_notificado_em'])]
#[UseFactory(OcorrenciaFactory::class)]
class Ocorrencia extends Model
{
    /** @use HasFactory<OcorrenciaFactory> */
    use HasFactory, PertenceAEscola;

    public const TIPOS = ['observacao', 'positiva', 'infraccao'];

    public const GRAVIDADES = ['leve', 'moderada', 'grave'];

    public const MEDIDAS = ['advertencia_verbal', 'repreensao_escrita', 'tarefa_educativa', 'trabalho_comunitario', 'suspensao', 'outra'];

    public const ESTADOS = ['aberta', 'em_processo', 'concluida', 'arquivada'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'date:Y-m-d',
            'medida_inicio' => 'date:Y-m-d',
            'medida_fim' => 'date:Y-m-d',
            'encarregado_notificado_em' => 'datetime',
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
