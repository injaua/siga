<?php

namespace App\Modules\Health\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ficha de saúde do aluno (confidencial: os dados clínicos ficam cifrados na base de dados).
 */
#[Table('fichas_saude')]
#[Fillable(['aluno_id', 'grupo_sanguineo', 'alergias', 'doencas_cronicas', 'medicacao', 'necessidades_especiais', 'contacto_emergencia_nome', 'contacto_emergencia_telefone', 'observacoes'])]
class FichaSaude extends Model
{
    use PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'alergias' => 'encrypted',
            'doencas_cronicas' => 'encrypted',
            'medicacao' => 'encrypted',
            'necessidades_especiais' => 'encrypted',
            'observacoes' => 'encrypted',
        ];
    }

    /**
     * @return BelongsTo<Aluno, $this>
     */
    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }
}
