<?php

namespace App\Modules\Boarding\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Supervisão diária de uma área do internato (dormitórios, balneários, refeitório), com o estado encontrado.
 */
#[Table('supervisoes_internato')]
#[Fillable(['data', 'area', 'estado', 'observacoes', 'user_id'])]
class SupervisaoInternato extends Model
{
    use PertenceAEscola;

    public const ESTADOS = ['conforme', 'a_melhorar', 'problema'];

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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
