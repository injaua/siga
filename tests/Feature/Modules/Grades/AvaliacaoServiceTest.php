<?php

namespace Tests\Feature\Modules\Grades;

use App\Modules\Grades\Enums\TipoNota;
use App\Modules\Grades\Models\Nota;
use App\Modules\Grades\Services\AvaliacaoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AvaliacaoServiceTest extends TestCase
{
    use RefreshDatabase;

    private AvaliacaoService $servico;

    protected function setUp(): void
    {
        parent::setUp();

        $this->servico = new AvaliacaoService;
    }

    public function test_media_trimestral_is_twice_macs_plus_at_over_three(): void
    {
        $notas = collect([
            new Nota(['tipo' => TipoNota::Acs, 'valor' => 12]),
            new Nota(['tipo' => TipoNota::Acs, 'valor' => 14]),
            new Nota(['tipo' => TipoNota::At, 'valor' => 10]),
        ]);

        $media = $this->servico->mediaTrimestral($notas);

        $this->assertSame(13.0, $media['macs']);
        $this->assertSame(12.0, $media['mt']);
        $this->assertSame(12, $media['mt_arredondada']);
    }

    public function test_acp_counts_towards_the_continuous_average(): void
    {
        $notas = collect([
            new Nota(['tipo' => TipoNota::Acs, 'valor' => 10]),
            new Nota(['tipo' => TipoNota::Acp, 'valor' => 16]),
            new Nota(['tipo' => TipoNota::At, 'valor' => 13]),
        ]);

        $this->assertSame(13.0, $this->servico->mediaTrimestral($notas)['macs']);
    }

    public function test_media_trimestral_is_null_without_avaliacao_trimestral(): void
    {
        $notas = collect([new Nota(['tipo' => TipoNota::Acs, 'valor' => 15])]);

        $this->assertNull($this->servico->mediaTrimestral($notas)['mt']);
    }

    public function test_rounds_half_up_to_units(): void
    {
        $this->assertSame(10, $this->servico->arredondar(9.5));
        $this->assertSame(9, $this->servico->arredondar(9.4));
    }

    #[DataProvider('escalaProvider')]
    public function test_classificacao_qualitativa_follows_the_scale(float $nota, string $sigla): void
    {
        $this->assertSame($sigla, $this->servico->classificacaoQualitativa($nota)['sigla']);
    }

    /**
     * @return array<string, array{float, string}>
     */
    public static function escalaProvider(): array
    {
        return [
            'excelente' => [19.0, 'E'],
            'muito bom' => [17.0, 'MB'],
            'bom' => [14.0, 'B'],
            'satisfatório arredondado' => [9.5, 'S'],
            'não satisfatório' => [9.4, 'NS'],
        ];
    }

    public function test_media_frequencia_ignores_missing_trimesters(): void
    {
        $this->assertSame(13.0, $this->servico->mediaFrequencia([12.0, 14.0, null]));
        $this->assertNull($this->servico->mediaFrequencia([null, null, null]));
    }

    /**
     * @param  list<array{string, int}>  $notas
     */
    #[DataProvider('transicaoProvider')]
    public function test_situacao_transicao_applies_regulation(int $classe, array $notas, string $esperado): void
    {
        $disciplinas = array_map(fn (array $d) => ['disciplina' => $d[0], 'mfd_arredondada' => $d[1]], $notas);
        $media = array_sum(array_column($notas, 1)) / count($notas);

        $this->assertSame($esperado, $this->servico->situacaoTransicao($classe, $disciplinas, $media));
    }

    /**
     * @return array<string, array{int, list<array{string, int}>, string}>
     */
    public static function transicaoProvider(): array
    {
        return [
            '1.º ciclo, todas positivas' => [9, [['Português', 12], ['Matemática', 11], ['Biologia', 10]], 'Transita'],
            '1.º ciclo, uma negativa tolerada' => [9, [['Português', 14], ['Matemática', 12], ['Biologia', 8]], 'Transita'],
            '1.º ciclo, negativa a Matemática' => [9, [['Português', 14], ['Matemática', 9], ['Biologia', 13]], 'Não Transita'],
            '2.º ciclo, 10.ª classe com negativa' => [10, [['Português', 14], ['Biologia', 9], ['Física', 13]], 'Não Transita'],
            '2.º ciclo, 11.ª classe com duas negativas toleradas' => [11, [['Português', 14], ['Biologia', 9], ['Física', 8], ['Química', 15]], 'Transita'],
        ];
    }

    public function test_situacao_transicao_is_undetermined_while_a_discipline_has_no_grade(): void
    {
        $disciplinas = [
            ['disciplina' => 'Português', 'mfd_arredondada' => 14],
            ['disciplina' => 'Matemática', 'mfd_arredondada' => null],
        ];

        $this->assertNull($this->servico->situacaoTransicao(10, $disciplinas, 14.0));
    }
}
