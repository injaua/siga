<?php

namespace App\Modules\Library\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\LivroFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Livro do catálogo da biblioteca, com o número de exemplares.
 */
#[Table('livros')]
#[Fillable(['titulo', 'autor', 'isbn', 'editora', 'ano', 'categoria', 'exemplares', 'localizacao'])]
#[UseFactory(LivroFactory::class)]
class Livro extends Model
{
    /** @use HasFactory<LivroFactory> */
    use HasFactory, PertenceAEscola;

    /**
     * @return HasMany<Emprestimo, $this>
     */
    public function emprestimos(): HasMany
    {
        return $this->hasMany(Emprestimo::class);
    }

    /**
     * @return HasMany<ReservaLivro, $this>
     */
    public function reservas(): HasMany
    {
        return $this->hasMany(ReservaLivro::class);
    }

    /**
     * Exemplares disponíveis (não emprestados).
     */
    public function disponiveis(): int
    {
        return max(0, $this->exemplares - $this->emprestimos()->whereNull('devolvido_em')->count());
    }
}
