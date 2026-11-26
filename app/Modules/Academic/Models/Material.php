<?php

namespace App\Modules\Academic\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscolaAtraves;
use Database\Factories\MaterialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(MaterialFactory::class)]
#[Table('materiais')]
#[Fillable(['aula_id', 'titulo', 'ficheiro', 'nome_original', 'tamanho'])]
#[Hidden(['ficheiro'])]
class Material extends Model
{
    /** @use HasFactory<MaterialFactory> */
    use HasFactory, PertenceAEscolaAtraves;

    public const RELACAO_ESCOLA = 'aula';

    /**
     * @return BelongsTo<Aula, $this>
     */
    public function aula(): BelongsTo
    {
        return $this->belongsTo(Aula::class);
    }
}
