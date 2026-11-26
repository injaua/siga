<?php

namespace App\Modules\Communication\Models;

use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Destinatário de uma comunicação, com o estado do envio.
 */
#[Table('destinatarios_comunicacoes')]
#[Fillable(['comunicacao_id', 'user_id', 'nome', 'contacto', 'estado', 'erro', 'enviado_em', 'lido_em'])]
class DestinatarioComunicacao extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enviado_em' => 'datetime',
            'lido_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Comunicacao, $this>
     */
    public function comunicacao(): BelongsTo
    {
        return $this->belongsTo(Comunicacao::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
