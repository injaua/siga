<?php

namespace App\Modules\Schools\Models\Concerns;

use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Modelos que pertencem à escola através de outro registo (ex.: a matrícula através da
 * turma). O modelo define a constante RELACAO_ESCOLA com o nome da relação a seguir.
 *
 * @mixin Model
 */
trait PertenceAEscolaAtraves
{
    public static function bootPertenceAEscolaAtraves(): void
    {
        static::addGlobalScope('escola', function (Builder $query) {
            if (app(ContextoEscola::class)->definida()) {
                $query->whereHas(static::RELACAO_ESCOLA);
            }
        });
    }
}
