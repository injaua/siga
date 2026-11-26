<?php

namespace App\Modules\Communication\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Comunicação enviada por email, SMS, WhatsApp ou na plataforma a um conjunto de destinatários.
 */
#[Table('comunicacoes')]
#[Fillable(['user_id', 'canal', 'assunto', 'mensagem', 'criterios', 'estado', 'total', 'enviados', 'falhados', 'enviado_em'])]
class Comunicacao extends Model
{
    use PertenceAEscola;

    public const CANAIS = ['plataforma', 'email', 'sms', 'whatsapp'];

    public const ESTADOS = ['pendente', 'enviando', 'concluida', 'falhada'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'criterios' => 'array',
            'enviado_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<DestinatarioComunicacao, $this>
     */
    public function destinatarios(): HasMany
    {
        return $this->hasMany(DestinatarioComunicacao::class);
    }
}
