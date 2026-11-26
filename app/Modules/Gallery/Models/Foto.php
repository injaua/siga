<?php

namespace App\Modules\Gallery\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscolaAtraves;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fotografia de um álbum (guardada em disco privado e servida apenas a quem pode ver o álbum).
 */
#[Table('fotos')]
#[Fillable(['album_id', 'caminho', 'legenda', 'ordem', 'tamanho'])]
#[Hidden(['caminho'])]
class Foto extends Model
{
    use PertenceAEscolaAtraves;

    public const RELACAO_ESCOLA = 'album';

    /**
     * @return BelongsTo<Album, $this>
     */
    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }
}
