<?php

namespace App\Modules\IndividualRecords\Enums;

use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\Students\Models\Aluno;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Database\Eloquent\Model;

/**
 * As três pastas dos processos individuais (uma por tipo de pessoa). O valor é a pasta no
 * armazenamento e no endereço da página.
 */
enum TipoProcesso: string
{
    case Alunos = 'alunos';
    case Professores = 'professores';
    case Funcionarios = 'funcionarios';

    public function label(): string
    {
        return match ($this) {
            self::Alunos => __('Processo individual dos alunos'),
            self::Professores => __('Processos individuais dos professores'),
            self::Funcionarios => __('Processo individual dos funcionários'),
        };
    }

    /**
     * @return class-string<Model>
     */
    public function modelo(): string
    {
        return match ($this) {
            self::Alunos => Aluno::class,
            self::Professores => Professor::class,
            self::Funcionarios => Funcionario::class,
        };
    }

    public static function deModelo(Model $pessoa): self
    {
        return match (true) {
            $pessoa instanceof Aluno => self::Alunos,
            $pessoa instanceof Professor => self::Professores,
            default => self::Funcionarios,
        };
    }
}
