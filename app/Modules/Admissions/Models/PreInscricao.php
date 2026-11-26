<?php

namespace App\Modules\Admissions\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Students\Models\Aluno;
use Database\Factories\PreInscricaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pré-inscrição online de um candidato a aluno, com os documentos submetidos e a decisão da escola.
 */
#[Table('pre_inscricoes')]
#[Fillable(['numero', 'codigo', 'nome', 'data_nascimento', 'sexo', 'bi', 'naturalidade', 'morada', 'classe', 'turno', 'escola_anterior', 'encarregado_nome', 'encarregado_contacto', 'encarregado_email', 'observacoes', 'estado', 'notas_internas', 'aluno_id', 'decidido_por', 'decidido_em'])]
#[UseFactory(PreInscricaoFactory::class)]
class PreInscricao extends Model
{
    /** @use HasFactory<PreInscricaoFactory> */
    use HasFactory, PertenceAEscola;

    public const ESTADOS = ['submetida', 'em_analise', 'admitida', 'lista_espera', 'rejeitada', 'matriculada'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_nascimento' => 'date:Y-m-d',
            'decidido_em' => 'datetime',
        ];
    }

    /**
     * @return HasMany<DocumentoPreInscricao, $this>
     */
    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoPreInscricao::class);
    }

    /**
     * @return BelongsTo<Aluno, $this>
     */
    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }
}
