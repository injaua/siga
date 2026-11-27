<?php

namespace App\Modules\IndividualRecords\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Documento do processo individual de um aluno, professor ou funcionário, guardado na pasta
 * dessa pessoa.
 */
#[Table('documentos_processo_individual')]
#[Fillable(['pessoa_type', 'pessoa_id', 'user_id', 'titulo', 'categoria', 'ficheiro_path', 'nome_original', 'mime', 'tamanho'])]
#[Hidden(['ficheiro_path'])]
class DocumentoProcessoIndividual extends Model
{
    use PertenceAEscola;

    /**
     * Aluno, professor ou funcionário a quem o documento pertence.
     *
     * @return MorphTo<Model, $this>
     */
    public function pessoa(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Quem carregou o documento.
     *
     * @return BelongsTo<User, $this>
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
