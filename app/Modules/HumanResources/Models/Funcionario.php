<?php

namespace App\Modules\HumanResources\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Teachers\Models\Professor;
use Database\Factories\FuncionarioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Funcionário da escola (docente ou não docente), com os dados contratuais e salariais.
 */
#[Table('funcionarios')]
#[Fillable(['user_id', 'professor_id', 'nome', 'bi', 'nuit', 'sexo', 'data_nascimento', 'contacto', 'email', 'cargo', 'departamento', 'tipo_vinculo', 'data_admissao', 'data_saida', 'salario_base', 'subsidios', 'banco', 'nib', 'estado'])]
#[UseFactory(FuncionarioFactory::class)]
class Funcionario extends Model
{
    /** @use HasFactory<FuncionarioFactory> */
    use HasFactory, PertenceAEscola;

    public const VINCULOS = ['efectivo', 'contratado', 'eventual', 'estagiario'];

    public const ESTADOS = ['activo', 'suspenso', 'desligado'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_nascimento' => 'date:Y-m-d',
            'data_admissao' => 'date:Y-m-d',
            'data_saida' => 'date:Y-m-d',
            'salario_base' => 'decimal:2',
            'subsidios' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Professor, $this>
     */
    public function professor(): BelongsTo
    {
        return $this->belongsTo(Professor::class);
    }

    /**
     * @return HasMany<ReciboSalario, $this>
     */
    public function recibos(): HasMany
    {
        return $this->hasMany(ReciboSalario::class);
    }

    /**
     * @return HasMany<FaltaFuncionario, $this>
     */
    public function faltas(): HasMany
    {
        return $this->hasMany(FaltaFuncionario::class);
    }

    /**
     * @return HasMany<Ausencia, $this>
     */
    public function ausencias(): HasMany
    {
        return $this->hasMany(Ausencia::class);
    }
}
