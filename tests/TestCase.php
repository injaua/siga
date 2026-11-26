<?php

namespace Tests;

use Database\Seeders\DadosReferenciaSeeder;
use Illuminate\Foundation\Testing\Attributes\Seed;
use Illuminate\Foundation\Testing\Attributes\Seeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * O catálogo de permissões e perfis e a estrutura nacional (Ministério e províncias) são
 * dados de referência necessários em todos os testes (semeados uma vez com RefreshDatabase).
 */
#[Seed]
#[Seeder(DadosReferenciaSeeder::class)]
abstract class TestCase extends BaseTestCase
{
    //
}
