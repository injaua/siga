<?php

namespace App\Modules\Organizations\Enums;

/**
 * Níveis de administração do sistema: Plataforma → Rede de escolas → Escola.
 *
 * A Plataforma não é uma entidade registada: é o nível das contas de administração geral
 * (utilizadores sem entidade), que registam e configuram as escolas e as redes. A Rede de
 * escolas administra várias escolas; cada escola tem os seus dados e configurações próprios.
 * A localização administrativa (província, distrito, ZIP) é um dado da própria escola.
 */
enum NivelOrganizacional: string
{
    case Plataforma = 'plataforma';
    case Rede = 'rede';
    case Escola = 'escola';

    public function label(): string
    {
        return match ($this) {
            self::Plataforma => __('Plataforma'),
            self::Rede => __('Rede de escolas'),
            self::Escola => __('Escola'),
        };
    }

    /**
     * Perfil do sistema atribuído ao administrador do nível.
     */
    public function perfilAdministrador(): string
    {
        return match ($this) {
            self::Plataforma => 'admin',
            self::Rede => 'rede_admin',
            self::Escola => 'escola_admin',
        };
    }

    /**
     * Níveis imediatamente abaixo deste.
     *
     * @return list<self>
     */
    public function subordinados(): array
    {
        return match ($this) {
            self::Plataforma => [self::Rede, self::Escola],
            self::Rede => [self::Escola],
            self::Escola => [],
        };
    }

    /**
     * O próprio nível e todos os que lhe estão abaixo.
     *
     * @return list<self>
     */
    public function abrangidos(): array
    {
        return [$this, ...array_filter($this->subordinados(), fn (self $nivel) => $nivel !== $this)];
    }

    /**
     * Níveis que correspondem a entidades registadas (redes e escolas).
     *
     * @return list<self>
     */
    public static function entidades(): array
    {
        return [self::Rede, self::Escola];
    }

    /**
     * Entidades que um administrador deste nível pode registar.
     *
     * @return list<self>
     */
    public function criaveis(): array
    {
        return $this->subordinados();
    }
}
