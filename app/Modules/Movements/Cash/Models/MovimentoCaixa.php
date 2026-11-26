<?php

namespace App\Modules\Movements\Cash\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\MovimentoCaixaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Entrada ou saída de dinheiro na caixa ou no banco da escola. Os pagamentos de propinas e o
 * fecho dos salários geram movimentos automaticamente (origem).
 */
#[Table('movimentos_caixa')]
#[Fillable(['tipo', 'categoria', 'descricao', 'valor', 'data', 'metodo', 'conta', 'documento', 'user_id', 'origem_type', 'origem_id'])]
#[UseFactory(MovimentoCaixaFactory::class)]
class MovimentoCaixa extends Model
{
    /** @use HasFactory<MovimentoCaixaFactory> */
    use HasFactory, PertenceAEscola;

    /**
     * Categorias por tipo de movimento.
     *
     * @var array<string, list<string>>
     */
    public const CATEGORIAS = [
        'entrada' => ['propinas', 'matriculas', 'taxas', 'doacoes', 'subsidios', 'outras_receitas'],
        'saida' => ['salarios', 'material', 'manutencao', 'servicos', 'alimentacao', 'transporte', 'impostos', 'outras_despesas'],
    ];

    public const METODOS = ['numerario', 'mpesa', 'emola', 'mkesh', 'transferencia', 'deposito', 'cartao', 'cheque'];

    public const CONTAS = ['caixa', 'banco'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'date:Y-m-d',
            'valor' => 'decimal:2',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function origem(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
