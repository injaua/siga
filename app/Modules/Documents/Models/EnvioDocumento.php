<?php

namespace App\Modules\Documents\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscolaAtraves;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Envio de um documento a uma pessoa, com mensagem e estado de leitura.
 */
#[Table('documento_envios')]
#[Fillable(['documento_id', 'remetente_id', 'destinatario_id', 'mensagem', 'lido_em'])]
class EnvioDocumento extends Model
{
    use PertenceAEscolaAtraves;

    public const RELACAO_ESCOLA = 'documento';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lido_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Documento, $this>
     */
    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function remetente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'remetente_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function destinatario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'destinatario_id');
    }
}
