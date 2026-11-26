<?php

namespace App\Modules\Planning\Models;

use App\Modules\Academic\Enums\Ciclo;
use App\Modules\Academic\Enums\NivelEnsino;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\Turma;
use App\Modules\Identity\Models\User;
use App\Modules\Planning\Enums\FuncaoPedagogica as Funcao;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\FuncaoPedagogicaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Função atribuída a um utilizador, com o seu âmbito: o ciclo (coordenador de ciclo), a classe
 * (coordenador de classe), a disciplina (delegado de disciplina) ou a turma (director de turma).
 */
#[UseFactory(FuncaoPedagogicaFactory::class)]
#[Table('funcoes_pedagogicas')]
#[Fillable(['user_id', 'funcao', 'nivel', 'ciclo', 'classe', 'disciplina_id', 'turma_id'])]
class FuncaoPedagogica extends Model
{
    /** @use HasFactory<FuncaoPedagogicaFactory> */
    use HasFactory, PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'funcao' => Funcao::class,
            'nivel' => NivelEnsino::class,
            'ciclo' => Ciclo::class,
            'classe' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Disciplina, $this>
     */
    public function disciplina(): BelongsTo
    {
        return $this->belongsTo(Disciplina::class);
    }

    /**
     * @return BelongsTo<Turma, $this>
     */
    public function turma(): BelongsTo
    {
        return $this->belongsTo(Turma::class);
    }
}
