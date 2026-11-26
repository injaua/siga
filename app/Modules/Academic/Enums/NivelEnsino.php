<?php

namespace App\Modules\Academic\Enums;

/**
 * Níveis de ensino do Sistema Nacional de Educação (Lei n.º 18/2018): cada um divide-se em dois ciclos.
 */
enum NivelEnsino: string
{
    case Primario = 'primario';
    case Secundario = 'secundario';

    public function label(): string
    {
        return match ($this) {
            self::Primario => __('Ensino Primário'),
            self::Secundario => __('Ensino Secundário'),
        };
    }

    /**
     * Classes de cada ciclo sugeridas ao registar o nível de ensino.
     *
     * @return array<int, array{0: int, 1: int}>
     */
    public function classesPadrao(): array
    {
        return match ($this) {
            self::Primario => [Ciclo::Primeiro->value => [1, 3], Ciclo::Segundo->value => [4, 6]],
            self::Secundario => [Ciclo::Primeiro->value => [7, 9], Ciclo::Segundo->value => [10, 12]],
        };
    }
}
