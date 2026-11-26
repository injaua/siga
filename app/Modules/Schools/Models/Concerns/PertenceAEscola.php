<?php

namespace App\Modules\Schools\Models\Concerns;

use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelos com dados próprios de cada escola (coluna escola_id). Com uma escola em contexto,
 * as consultas ficam restritas a ela e os novos registos são-lhe atribuídos automaticamente.
 *
 * @mixin Model
 */
trait PertenceAEscola
{
    public static function bootPertenceAEscola(): void
    {
        static::addGlobalScope('escola', function (Builder $query) {
            $escolaId = app(ContextoEscola::class)->id();

            if ($escolaId !== null) {
                $query->where($query->qualifyColumn('escola_id'), $escolaId);
            }
        });

        static::creating(function (Model $model) {
            $model->escola_id ??= app(ContextoEscola::class)->id();
        });
    }

    /**
     * @return BelongsTo<Entidade, $this>
     */
    public function escola(): BelongsTo
    {
        return $this->belongsTo(Entidade::class, 'escola_id');
    }
}
