<?php

namespace App\Modules\AI\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mensagem de uma conversa com a IA ("user" ou "assistant").
 */
#[Table('mensagens_ia')]
#[Fillable(['conversa_ia_id', 'papel', 'conteudo', 'modelo', 'tokens_entrada', 'tokens_saida'])]
class MensagemIa extends Model
{
    /**
     * @return BelongsTo<ConversaIa, $this>
     */
    public function conversa(): BelongsTo
    {
        return $this->belongsTo(ConversaIa::class, 'conversa_ia_id');
    }
}
