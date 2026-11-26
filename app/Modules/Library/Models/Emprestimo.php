<?php

namespace App\Modules\Library\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Empréstimo de um exemplar a um leitor (aluno, professor ou funcionário).
 */
#[Table('emprestimos')]
#[Fillable(['livro_id', 'user_id', 'emprestado_em', 'devolver_ate', 'devolvido_em', 'observacoes', 'registado_por'])]
class Emprestimo extends Model
{
    use PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'emprestado_em' => 'date:Y-m-d',
            'devolver_ate' => 'date:Y-m-d',
            'devolvido_em' => 'date:Y-m-d',
        ];
    }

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
