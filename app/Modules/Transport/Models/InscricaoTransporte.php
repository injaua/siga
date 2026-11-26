<?php

namespace App\Modules\Transport\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Inscrição de um aluno numa rota de transporte, com a paragem.
 */
#[Table('inscricoes_transporte')]
#[Fillable(['rota_id', 'aluno_id', 'paragem', 'estado'])]
class InscricaoTransporte extends Model
{
    use PertenceAEscola;

    public const ESTADOS = ['activa', 'suspensa', 'cancelada'];

    /**
     * @return BelongsTo<Rota, $this>
     */
    public function rota(): BelongsTo
    {
        return $this->belongsTo(Rota::class);
    }

    /**
     * @return BelongsTo<Aluno, $this>
     */
    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }
}
