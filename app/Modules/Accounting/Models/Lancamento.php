<?php

namespace App\Modules\Accounting\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Lançamento contabilístico (partidas dobradas): a soma dos débitos é igual à dos créditos.
 */
#[Table('lancamentos')]
#[Fillable(['numero', 'data', 'descricao', 'user_id', 'origem_type', 'origem_id'])]
class Lancamento extends Model
{
    use PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'date:Y-m-d',
        ];
    }

    /**
     * @return HasMany<LancamentoLinha, $this>
     */
    public function linhas(): HasMany
    {
        return $this->hasMany(LancamentoLinha::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function origem(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
