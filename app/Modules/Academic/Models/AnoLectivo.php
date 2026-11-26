<?php

namespace App\Modules\Academic\Models;

use App\Modules\Admissions\Models\Matricula;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\AnoLectivoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(AnoLectivoFactory::class)]
#[Table('anos_lectivos')]
#[Fillable(['ano', 'data_inicio', 'data_fim', 'activo'])]
class AnoLectivo extends Model
{
    /** @use HasFactory<AnoLectivoFactory> */
    use HasFactory, PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ano' => 'integer',
            'data_inicio' => 'date:Y-m-d',
            'data_fim' => 'date:Y-m-d',
            'activo' => 'boolean',
        ];
    }

    public static function corrente(): ?self
    {
        return static::query()->where('activo', true)->orderByDesc('ano')->first();
    }

    /**
     * @return HasMany<Turma, $this>
     */
    public function turmas(): HasMany
    {
        return $this->hasMany(Turma::class);
    }

    /**
     * @return HasMany<Matricula, $this>
     */
    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class);
    }
}
