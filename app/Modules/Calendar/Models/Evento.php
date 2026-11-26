<?php

namespace App\Modules\Calendar\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\EventoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Evento da agenda escolar (reunião, actividade, avaliação, exame, feriado…), com o público a que
 * se destina e, nas reuniões, a acta.
 */
#[Table('eventos')]
#[Fillable(['titulo', 'tipo', 'inicio', 'fim', 'local', 'descricao', 'publico', 'acta', 'user_id'])]
#[UseFactory(EventoFactory::class)]
class Evento extends Model
{
    /** @use HasFactory<EventoFactory> */
    use HasFactory, PertenceAEscola;

    public const TIPOS = ['reuniao', 'actividade', 'avaliacao', 'exame', 'feriado', 'ferias', 'outro'];

    public const PUBLICOS = ['todos', 'funcionarios', 'professores', 'alunos', 'encarregados'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inicio' => 'datetime',
            'fim' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
