<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ocorrência na vida de um bem: transferência, avaria, manutenção, reparação ou abate.
 */
#[Table('ocorrencias_bens')]
#[Fillable(['bem_id', 'tipo', 'data', 'descricao', 'custo', 'localizacao_nova', 'user_id'])]
class OcorrenciaBem extends Model
{
    public const TIPOS = ['transferencia', 'avaria', 'manutencao', 'reparacao', 'abate'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'date:Y-m-d',
            'custo' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Bem, $this>
     */
    public function bem(): BelongsTo
    {
        return $this->belongsTo(Bem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
