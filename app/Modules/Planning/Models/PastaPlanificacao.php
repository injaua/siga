<?php

namespace App\Modules\Planning\Models;

use App\Modules\Planning\Enums\TipoPlanificacao;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Subpasta do arquivo da planificação. A raiz de cada tipo (programas de ensino, planos
 * analíticos, planos quinzenais) é a pasta do próprio tipo, sem registo (pasta_pai_id nulo).
 */
#[Table('pastas_planificacao')]
#[Fillable(['tipo', 'pasta_pai_id', 'nome', 'user_id'])]
class PastaPlanificacao extends Model
{
    use PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tipo' => TipoPlanificacao::class];
    }

    /**
     * @return HasMany<PastaPlanificacao, $this>
     */
    public function subpastas(): HasMany
    {
        return $this->hasMany(self::class, 'pasta_pai_id');
    }

    /**
     * @return HasMany<DocumentoPlanificacao, $this>
     */
    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoPlanificacao::class, 'pasta_id');
    }

    /**
     * Caminho desde a pasta do tipo (ex.: 2026 › 12.ª classe), para a navegação.
     *
     * @return list<array{id: int, nome: string}>
     */
    public function caminho(): array
    {
        $caminho = [];
        $pasta = $this;

        for ($nivel = 0; $pasta !== null && $nivel < 20; $nivel++) {
            array_unshift($caminho, ['id' => $pasta->id, 'nome' => $pasta->nome]);
            $pasta = $pasta->pasta_pai_id ? self::query()->find($pasta->pasta_pai_id) : null;
        }

        return $caminho;
    }
}
