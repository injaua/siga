<?php

namespace App\Modules\Cafeteria\Models;

use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Refeição servida a um aluno ou funcionário (controlo de senhas).
 */
#[Table('refeicoes_servidas')]
#[Fillable(['ementa_id', 'user_id', 'pago', 'registado_por'])]
class RefeicaoServida extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pago' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Ementa, $this>
     */
    public function ementa(): BelongsTo
    {
        return $this->belongsTo(Ementa::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
