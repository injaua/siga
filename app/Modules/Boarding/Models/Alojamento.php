<?php

namespace App\Modules\Boarding\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Alojamento de um aluno interno num quarto, com a data de entrada e de saída do internato.
 */
#[Table('alojamentos_internato')]
#[Fillable(['quarto_id', 'aluno_id', 'cama', 'data_entrada', 'data_saida', 'estado', 'observacoes'])]
class Alojamento extends Model
{
    use PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_entrada' => 'date:Y-m-d',
            'data_saida' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<Quarto, $this>
     */
    public function quarto(): BelongsTo
    {
        return $this->belongsTo(Quarto::class);
    }

    /**
     * @return BelongsTo<Aluno, $this>
     */
    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }
}
