<?php

namespace App\Modules\Activities\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Actividade escolar (cultural, desportiva, científica, visita de estudo, comunitária), com
 * responsável, orçamento, participantes e relatório.
 */
#[Table('actividades')]
#[Fillable(['titulo', 'tipo', 'descricao', 'responsavel_id', 'inicio', 'fim', 'local', 'orcamento', 'estado', 'relatorio'])]
class Actividade extends Model
{
    use PertenceAEscola;

    public const TIPOS = ['cultural', 'desportiva', 'cientifica', 'visita_estudo', 'comunitaria', 'religiosa', 'outra'];

    public const ESTADOS = ['planeada', 'aprovada', 'realizada', 'cancelada'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inicio' => 'datetime',
            'fim' => 'datetime',
            'orcamento' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsavel_id');
    }

    /**
     * @return BelongsToMany<Aluno, $this>
     */
    public function participantes(): BelongsToMany
    {
        return $this->belongsToMany(Aluno::class, 'actividade_participantes');
    }
}
