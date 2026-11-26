<?php

namespace App\Modules\Gallery\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Álbum da galeria da escola (eventos, actividades, cerimónias), visível para o público indicado.
 */
#[Table('albuns')]
#[Fillable(['titulo', 'descricao', 'data', 'publico', 'publicado', 'user_id'])]
class Album extends Model
{
    use PertenceAEscola;

    public const PUBLICOS = ['todos', 'funcionarios', 'professores', 'alunos', 'encarregados'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'date:Y-m-d',
            'publicado' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Foto, $this>
     */
    public function fotos(): HasMany
    {
        return $this->hasMany(Foto::class)->orderBy('ordem')->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
