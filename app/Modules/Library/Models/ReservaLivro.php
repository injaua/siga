<?php

namespace App\Modules\Library\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Reserva de um livro sem exemplares disponíveis, por ordem de chegada.
 */
#[Table('reservas_livros')]
#[Fillable(['livro_id', 'user_id', 'estado'])]
class ReservaLivro extends Model
{
    use PertenceAEscola;

    public const ESTADOS = ['activa', 'atendida', 'cancelada'];

    /**
     * @return BelongsTo<Livro, $this>
     */
    public function livro(): BelongsTo
    {
        return $this->belongsTo(Livro::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function leitor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
