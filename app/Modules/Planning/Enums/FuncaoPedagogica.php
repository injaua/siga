<?php

namespace App\Modules\Planning\Enums;

/**
 * Funções atribuídas a um professor, cada uma com o perfil do sistema correspondente e, quando
 * aplicável, o seu âmbito: o coordenador de ciclo (um ciclo de um nível de ensino), o coordenador
 * de classe (uma classe), o delegado de disciplina (uma disciplina, opcionalmente num só nível),
 * o director de turma (uma turma) e o membro do conselho da escola (sem âmbito).
 */
enum FuncaoPedagogica: string
{
    case DelegadoDisciplina = 'delegado_disciplina';
    case CoordenadorCiclo = 'coordenador_ciclo';
    case CoordenadorClasse = 'coordenador_classe';
    case DirectorTurma = 'director_turma';
    case MembroConselhoEscola = 'membro_conselho_escola';

    public function label(): string
    {
        return match ($this) {
            self::DelegadoDisciplina => __('Delegado de Disciplina'),
            self::CoordenadorCiclo => __('Coordenador de Ciclo'),
            self::CoordenadorClasse => __('Coordenador de Classe'),
            self::DirectorTurma => __('Director de Turma'),
            self::MembroConselhoEscola => __('Membro do Conselho da Escola'),
        };
    }

    /**
     * Perfil do sistema que a função concede (as suas permissões).
     */
    public function perfil(): string
    {
        return match ($this) {
            self::DelegadoDisciplina => 'delegado_disciplina',
            self::CoordenadorCiclo => 'coordenador_ciclo',
            self::CoordenadorClasse => 'coordenador_classe',
            self::DirectorTurma => 'director_classe',
            self::MembroConselhoEscola => 'membro_conselho_escola',
        };
    }

    /**
     * Campos do âmbito que a função exige.
     *
     * @return list<string>
     */
    public function ambitoObrigatorio(): array
    {
        return match ($this) {
            self::DelegadoDisciplina => ['disciplina_id'],
            self::CoordenadorCiclo => ['nivel', 'ciclo'],
            self::CoordenadorClasse => ['classe'],
            self::DirectorTurma => ['turma_id'],
            self::MembroConselhoEscola => [],
        };
    }
}
