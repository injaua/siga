<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Dados de referência necessários em qualquer instalação (e nos testes): o catálogo de
 * permissões e de perfis (tipos de utilizador).
 */
class DadosReferenciaSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AcessosSeeder::class);
    }
}
