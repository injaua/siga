<?php

namespace App\Modules\HumanResources\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Candidatura a uma vaga; ao ser aprovada, o candidato é contratado (passa a funcionário).
 */
#[Table('candidaturas')]
#[Fillable(['vaga_id', 'nome', 'contacto', 'email', 'cv_path', 'nome_original', 'estado', 'observacoes', 'funcionario_id'])]
#[Hidden(['cv_path'])]
class Candidatura extends Model
{
    use PertenceAEscola;

    public const ESTADOS = ['recebida', 'entrevista', 'aprovada', 'rejeitada', 'contratada'];

    /**
     * @return BelongsTo<Vaga, $this>
     */
    public function vaga(): BelongsTo
    {
        return $this->belongsTo(Vaga::class);
    }

    /**
     * @return BelongsTo<Funcionario, $this>
     */
    public function funcionario(): BelongsTo
    {
        return $this->belongsTo(Funcionario::class);
    }
}
