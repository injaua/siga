<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\BemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bem do património da escola (mobiliário, equipamento, viaturas…).
 */
#[Table('bens')]
#[Fillable(['codigo', 'nome', 'categoria', 'localizacao', 'estado', 'data_aquisicao', 'valor_aquisicao', 'fornecedor', 'numero_serie', 'responsavel', 'observacoes'])]
#[UseFactory(BemFactory::class)]
class Bem extends Model
{
    /** @use HasFactory<BemFactory> */
    use HasFactory, PertenceAEscola;

    public const ESTADOS = ['bom', 'razoavel', 'avariado', 'em_reparacao', 'abatido'];

    public const CATEGORIAS = ['Mobiliário', 'Equipamento informático', 'Equipamento de laboratório', 'Material didáctico', 'Viatura', 'Imóvel', 'Outro'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_aquisicao' => 'date:Y-m-d',
            'valor_aquisicao' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<OcorrenciaBem, $this>
     */
    public function ocorrencias(): HasMany
    {
        return $this->hasMany(OcorrenciaBem::class)->latest('data');
    }
}
