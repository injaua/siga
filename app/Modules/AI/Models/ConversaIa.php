<?php

namespace App\Modules\AI\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Conversa com o assistente de IA. Cada utilizador vê apenas as suas.
 */
#[Table('conversas_ia')]
#[Fillable(['user_id', 'tipo', 'titulo', 'referencia_type', 'referencia_id'])]
class ConversaIa extends Model
{
    use PertenceAEscola;

    public const TIPOS = ['redaccao', 'planificacao', 'analise', 'insights', 'aprendizagem', 'assistente'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<MensagemIa, $this>
     */
    public function mensagens(): HasMany
    {
        return $this->hasMany(MensagemIa::class)->orderBy('id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function referencia(): MorphTo
    {
        return $this->morphTo();
    }
}
