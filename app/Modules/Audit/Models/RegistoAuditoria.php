<?php

namespace App\Modules\Audit\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Entidade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Registo imutável de uma operação de administração (histórico de auditoria).
 */
#[Table('registos_auditoria')]
#[Fillable(['user_id', 'entidade_id', 'accao', 'descricao', 'alvo_type', 'alvo_id', 'dados', 'ip'])]
class RegistoAuditoria extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dados' => 'array',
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
     * @return BelongsTo<Entidade, $this>
     */
    public function entidade(): BelongsTo
    {
        return $this->belongsTo(Entidade::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function alvo(): MorphTo
    {
        return $this->morphTo();
    }
}
