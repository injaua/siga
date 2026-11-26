<?php

namespace App\Modules\Movements\Stock\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\ArtigoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Artigo de consumo do armazém (material de escritório, limpeza, cantina, laboratório…), com o stock actual.
 */
#[Table('artigos')]
#[Fillable(['codigo', 'nome', 'categoria', 'unidade', 'stock_minimo'])]
#[UseFactory(ArtigoFactory::class)]
class Artigo extends Model
{
    /** @use HasFactory<ArtigoFactory> */
    use HasFactory, PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock_minimo' => 'decimal:2',
            'quantidade' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<MovimentoStock, $this>
     */
    public function movimentos(): HasMany
    {
        return $this->hasMany(MovimentoStock::class)->latest('data')->latest('id');
    }

    /**
     * Stock igual ou abaixo do mínimo definido.
     */
    public function abaixoDoMinimo(): bool
    {
        return (float) $this->quantidade <= (float) $this->stock_minimo;
    }
}
