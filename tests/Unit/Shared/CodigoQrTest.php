<?php

namespace Tests\Unit\Shared;

use App\Shared\Support\CodigoQr;
use PHPUnit\Framework\TestCase;

/**
 * O gerador de QR segue a norma: correcção de Reed-Solomon, campos de formato e versão.
 */
class CodigoQrTest extends TestCase
{
    public function test_reed_solomon_matches_the_reference_vector(): void
    {
        $this->assertSame([196, 35, 39, 119, 235, 215, 231, 226, 93, 23], CodigoQr::reedSolomon([32, 91, 11, 120, 209, 114, 220, 77, 67, 64, 236, 17, 236, 17, 236, 17], 10));
    }

    public function test_format_and_version_bits_match_the_standard_tables(): void
    {
        $this->assertSame('101010000010010', decbin(CodigoQr::bitsFormato(0)));
        $this->assertSame('100101010100000', decbin(CodigoQr::bitsFormato(7)));
        $this->assertSame('111110010010100', decbin(CodigoQr::bitsVersao(7)));
    }

    public function test_the_matrix_size_follows_the_text_length(): void
    {
        $this->assertCount(29, CodigoQr::matriz('https://siga.test/verificar/ABCD2345EFGH'));
        $this->assertCount(49, CodigoQr::matriz(str_repeat('x', 150)));
        $this->assertStringStartsWith('<svg', CodigoQr::svg('teste'));
    }
}
