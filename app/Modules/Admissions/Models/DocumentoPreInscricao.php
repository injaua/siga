<?php

namespace App\Modules\Admissions\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscolaAtraves;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Documento submetido com a pré-inscrição (cédula, certificado, fotografia), guardado em disco privado.
 */
#[Table('documentos_pre_inscricao')]
#[Fillable(['pre_inscricao_id', 'nome', 'caminho', 'tamanho'])]
#[Hidden(['caminho'])]
class DocumentoPreInscricao extends Model
{
    use PertenceAEscolaAtraves;

    public const RELACAO_ESCOLA = 'preInscricao';

    /**
     * @return BelongsTo<PreInscricao, $this>
     */
    public function preInscricao(): BelongsTo
    {
        return $this->belongsTo(PreInscricao::class);
    }
}
