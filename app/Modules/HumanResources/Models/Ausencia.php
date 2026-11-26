<?php

namespace App\Modules\HumanResources\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Férias, dispensa ou licença de um funcionário: pedida pelo próprio ou registada pelos RH, e
 * aprovada ou rejeitada.
 */
#[Table('ausencias')]
#[Fillable(['funcionario_id', 'tipo', 'inicio', 'fim', 'dias', 'motivo', 'estado', 'decidido_por', 'decidido_em', 'observacao_decisao', 'user_id'])]
class Ausencia extends Model
{
    use PertenceAEscola;

    public const TIPOS = ['ferias', 'dispensa', 'licenca_doenca', 'licenca_maternidade', 'licenca_paternidade', 'luto', 'outra'];

    public const ESTADOS = ['pedida', 'aprovada', 'rejeitada', 'cancelada'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inicio' => 'date:Y-m-d',
            'fim' => 'date:Y-m-d',
            'decidido_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Funcionario, $this>
     */
    public function funcionario(): BelongsTo
    {
        return $this->belongsTo(Funcionario::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decidido_por');
    }
}
