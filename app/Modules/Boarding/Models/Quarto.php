<?php

namespace App\Modules\Boarding\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Quarto (ou dormitório) do internato, com a capacidade e o sexo dos alunos que o ocupam.
 */
#[Table('quartos_internato')]
#[Fillable(['nome', 'bloco', 'capacidade', 'sexo', 'activo', 'observacoes'])]
class Quarto extends Model
{
    use PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Alojamento, $this>
     */
    public function alojamentos(): HasMany
    {
        return $this->hasMany(Alojamento::class);
    }
}
