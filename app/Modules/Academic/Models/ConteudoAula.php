<?php

namespace App\Modules\Academic\Models;

use App\Modules\Academic\Enums\TipoConteudo;
use App\Modules\Schools\Models\Concerns\PertenceAEscolaAtraves;
use Database\Factories\ConteudoAulaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(ConteudoAulaFactory::class)]
#[Table('conteudos_aula')]
#[Fillable(['aula_id', 'tipo', 'titulo', 'conteudo'])]
class ConteudoAula extends Model
{
    /** @use HasFactory<ConteudoAulaFactory> */
    use HasFactory, PertenceAEscolaAtraves;

    public const RELACAO_ESCOLA = 'aula';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoConteudo::class,
        ];
    }

    /**
     * @return BelongsTo<Aula, $this>
     */
    public function aula(): BelongsTo
    {
        return $this->belongsTo(Aula::class);
    }
}
