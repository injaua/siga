<?php

namespace App\Modules\Attendance\Models;

use App\Modules\Academic\Models\Aula;
use App\Modules\Attendance\Enums\EstadoPresenca;
use App\Modules\Schools\Models\Concerns\PertenceAEscolaAtraves;
use App\Modules\Students\Models\Aluno;
use Database\Factories\PresencaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(PresencaFactory::class)]
#[Table('presencas')]
#[Fillable(['aluno_id', 'aula_id', 'status', 'observacao'])]
class Presenca extends Model
{
    /** @use HasFactory<PresencaFactory> */
    use HasFactory, PertenceAEscolaAtraves;

    public const RELACAO_ESCOLA = 'aula';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EstadoPresenca::class,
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
     * @return BelongsTo<Aula, $this>
     */
    public function aula(): BelongsTo
    {
        return $this->belongsTo(Aula::class);
    }
}
