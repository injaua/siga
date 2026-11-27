<?php

namespace App\Modules\Planning\Models;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Identity\Models\User;
use App\Modules\Planning\Enums\TipoPlanificacao;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Ficheiro (Word ou PDF) do arquivo da planificação: programa de ensino, plano analítico ou
 * plano quinzenal, guardado numa pasta do seu tipo (pasta nula = na pasta do tipo).
 *
 * Dependências: o programa é de uma classe; o plano analítico depende de um programa
 * (documento_pai_id, de que herda a classe) e é de uma disciplina, ano lectivo e trimestre; o
 * plano quinzenal depende de um plano analítico (de que herda a classe, a disciplina, o ano e o
 * trimestre) e cobre de data_inicio a data_fim (até 14 dias).
 */
#[Table('documentos_planificacao')]
#[Fillable(['tipo', 'pasta_id', 'documento_pai_id', 'classe', 'disciplina_id', 'ano_lectivo_id', 'trimestre', 'data_inicio', 'data_fim', 'titulo', 'ficheiro_path', 'nome_original', 'mime', 'tamanho', 'pdf_path', 'user_id'])]
#[Hidden(['ficheiro_path', 'pdf_path'])]
class DocumentoPlanificacao extends Model
{
    use PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoPlanificacao::class,
            'classe' => 'integer',
            'trimestre' => 'integer',
            'data_inicio' => 'date:Y-m-d',
            'data_fim' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<PastaPlanificacao, $this>
     */
    public function pasta(): BelongsTo
    {
        return $this->belongsTo(PastaPlanificacao::class, 'pasta_id');
    }

    /**
     * Documento de que este depende (o programa do plano analítico, o analítico do quinzenal).
     *
     * @return BelongsTo<DocumentoPlanificacao, $this>
     */
    public function pai(): BelongsTo
    {
        return $this->belongsTo(self::class, 'documento_pai_id');
    }

    /**
     * @return HasMany<DocumentoPlanificacao, $this>
     */
    public function filhos(): HasMany
    {
        return $this->hasMany(self::class, 'documento_pai_id');
    }

    /**
     * Planos de aula que dependem deste plano quinzenal.
     *
     * @return HasMany<Planificacao, $this>
     */
    public function planosAula(): HasMany
    {
        return $this->hasMany(Planificacao::class, 'documento_quinzenal_id');
    }

    /**
     * @return BelongsTo<Disciplina, $this>
     */
    public function disciplina(): BelongsTo
    {
        return $this->belongsTo(Disciplina::class);
    }

    /**
     * @return BelongsTo<AnoLectivo, $this>
     */
    public function anoLectivo(): BelongsTo
    {
        return $this->belongsTo(AnoLectivo::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isPdf(): bool
    {
        return strtolower(pathinfo($this->nome_original, PATHINFO_EXTENSION)) === 'pdf';
    }
}
