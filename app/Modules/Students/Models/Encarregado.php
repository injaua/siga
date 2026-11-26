<?php

namespace App\Modules\Students\Models;

use App\Modules\Identity\Models\User;
use Database\Factories\EncarregadoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Encarregado de educação: consulta os dados escolares dos seus educandos.
 */
#[UseFactory(EncarregadoFactory::class)]
#[Table('encarregados')]
#[Fillable(['user_id', 'contacto', 'profissao'])]
class Encarregado extends Model
{
    /** @use HasFactory<EncarregadoFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<Aluno, $this>
     */
    public function educandos(): BelongsToMany
    {
        return $this->belongsToMany(Aluno::class, 'aluno_encarregado')
            ->withPivot('parentesco')
            ->withTimestamps();
    }
}
