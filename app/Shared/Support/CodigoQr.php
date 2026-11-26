<?php

namespace App\Shared\Support;

use InvalidArgumentException;

/**
 * Gerador de códigos QR (ISO/IEC 18004) sem dependências: modo byte, correcção de erros de
 * nível M e versões 1 a 10 (até 213 bytes, suficiente para um endereço de verificação).
 * Devolve a matriz de módulos ou um SVG pronto a incluir num documento.
 */
final class CodigoQr
{
    /**
     * Por versão (nível M): codewords de correcção por bloco e blocos [quantidade, codewords de dados].
     *
     * @var array<int, array{0: int, 1: list<array{0: int, 1: int}>}>
     */
    private const BLOCOS = [
        1 => [10, [[1, 16]]],
        2 => [16, [[1, 28]]],
        3 => [26, [[1, 44]]],
        4 => [18, [[2, 32]]],
        5 => [24, [[2, 43]]],
        6 => [16, [[4, 27]]],
        7 => [18, [[4, 31]]],
        8 => [22, [[2, 38], [2, 39]]],
        9 => [22, [[3, 36], [2, 37]]],
        10 => [26, [[4, 43], [1, 44]]],
    ];

    /**
     * @var array<int, list<int>>
     */
    private const ALINHAMENTO = [
        1 => [], 2 => [6, 18], 3 => [6, 22], 4 => [6, 26], 5 => [6, 30],
        6 => [6, 34], 7 => [6, 22, 38], 8 => [6, 24, 42], 9 => [6, 26, 46], 10 => [6, 28, 50],
    ];

    /**
     * Bits do nível de correcção M no campo de formato.
     */
    private const NIVEL_M = 0;

    /** @var list<list<bool>> */
    private array $modulos = [];

    /** @var list<list<bool>> */
    private array $funcao = [];

    private int $tamanho;

    private function __construct(private readonly int $versao)
    {
        $this->tamanho = $versao * 4 + 17;
        $this->modulos = array_fill(0, $this->tamanho, array_fill(0, $this->tamanho, false));
        $this->funcao = $this->modulos;
    }

    /**
     * Matriz do código (true = módulo escuro), indexada por [linha][coluna].
     *
     * @return list<list<bool>>
     */
    public static function matriz(string $texto): array
    {
        $versao = self::versaoPara(strlen($texto));
        $melhor = null;
        $menorPenalizacao = PHP_INT_MAX;
        $codewords = self::codewords($texto, $versao);

        foreach (range(0, 7) as $mascara) {
            $qr = new self($versao);
            $qr->desenharPadroes();
            $qr->colocarDados($codewords);
            $qr->aplicarMascara($mascara);
            $qr->desenharFormato($mascara);
            $penalizacao = $qr->penalizacao();

            if ($penalizacao < $menorPenalizacao) {
                $menorPenalizacao = $penalizacao;
                $melhor = $qr;
            }
        }

        return $melhor->modulos;
    }

    /**
     * SVG do código com a margem obrigatória de 4 módulos.
     */
    public static function svg(string $texto, int $pixeis = 132): string
    {
        $matriz = self::matriz($texto);
        $lado = count($matriz) + 8;
        $caminho = '';

        foreach ($matriz as $linha => $colunas) {
            foreach ($colunas as $coluna => $escuro) {
                if ($escuro) {
                    $caminho .= 'M'.($coluna + 4).','.($linha + 4).'h1v1h-1z';
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$pixeis.'" height="'.$pixeis.'" viewBox="0 0 '.$lado.' '.$lado.'" shape-rendering="crispEdges" role="img" aria-label="QR">'
            .'<rect width="100%" height="100%" fill="#fff"/><path d="'.$caminho.'" fill="#000"/></svg>';
    }

    private static function versaoPara(int $bytes): int
    {
        foreach (self::BLOCOS as $versao => [, $grupos]) {
            $capacidade = array_sum(array_map(fn (array $grupo) => $grupo[0] * $grupo[1], $grupos));
            $cabecalho = 4 + ($versao < 10 ? 8 : 16);

            if ($cabecalho + $bytes * 8 <= $capacidade * 8) {
                return $versao;
            }
        }

        throw new InvalidArgumentException('Texto demasiado longo para o código QR.');
    }

    /**
     * Codewords finais (dados e correcção, intercalados por bloco).
     *
     * @return list<int>
     */
    public static function codewords(string $texto, int $versao): array
    {
        [$correccao, $grupos] = self::BLOCOS[$versao];
        $capacidade = array_sum(array_map(fn (array $grupo) => $grupo[0] * $grupo[1], $grupos));

        $bits = '0100'.str_pad(decbin(strlen($texto)), $versao < 10 ? 8 : 16, '0', STR_PAD_LEFT);
        foreach (str_split($texto) as $caracter) {
            $bits .= str_pad(decbin(ord($caracter)), 8, '0', STR_PAD_LEFT);
        }
        $bits .= str_repeat('0', min(4, $capacidade * 8 - strlen($bits)));
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);

        $dados = array_map('bindec', str_split($bits, 8));
        for ($enchimento = 0; count($dados) < $capacidade; $enchimento++) {
            $dados[] = $enchimento % 2 === 0 ? 0xEC : 0x11;
        }

        return self::intercalar($dados, $grupos, $correccao);
    }

    /**
     * @param  list<int>  $dados
     * @param  list<array{0: int, 1: int}>  $grupos
     * @return list<int>
     */
    private static function intercalar(array $dados, array $grupos, int $correccao): array
    {
        $blocos = [];
        $posicao = 0;
        foreach ($grupos as [$quantidade, $tamanho]) {
            for ($i = 0; $i < $quantidade; $i++) {
                $bloco = array_slice($dados, $posicao, $tamanho);
                $posicao += $tamanho;
                $blocos[] = ['dados' => $bloco, 'correccao' => self::reedSolomon($bloco, $correccao)];
            }
        }

        $resultado = [];
        $maior = max(array_map(fn (array $bloco) => count($bloco['dados']), $blocos));
        for ($i = 0; $i < $maior; $i++) {
            foreach ($blocos as $bloco) {
                if (isset($bloco['dados'][$i])) {
                    $resultado[] = $bloco['dados'][$i];
                }
            }
        }
        for ($i = 0; $i < $correccao; $i++) {
            foreach ($blocos as $bloco) {
                $resultado[] = $bloco['correccao'][$i];
            }
        }

        return $resultado;
    }

    /**
     * Codewords de correcção de Reed-Solomon (GF(256), polinómio 0x11D).
     *
     * @param  list<int>  $dados
     * @return list<int>
     */
    public static function reedSolomon(array $dados, int $grau): array
    {
        $divisor = array_fill(0, $grau, 0);
        $divisor[$grau - 1] = 1;
        $raiz = 1;
        for ($i = 0; $i < $grau; $i++) {
            for ($j = 0; $j < $grau; $j++) {
                $divisor[$j] = self::multiplicar($divisor[$j], $raiz);
                if ($j + 1 < $grau) {
                    $divisor[$j] ^= $divisor[$j + 1];
                }
            }
            $raiz = self::multiplicar($raiz, 0x02);
        }

        $resto = array_fill(0, $grau, 0);
        foreach ($dados as $byte) {
            $factor = $byte ^ array_shift($resto);
            $resto[] = 0;
            for ($i = 0; $i < $grau; $i++) {
                $resto[$i] ^= self::multiplicar($divisor[$i], $factor);
            }
        }

        return $resto;
    }

    private static function multiplicar(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }

        return $z;
    }

    /**
     * Bits do campo de formato (nível M e máscara), com BCH e a máscara 0x5412.
     */
    public static function bitsFormato(int $mascara): int
    {
        $dados = (self::NIVEL_M << 3) | $mascara;
        $resto = $dados;
        for ($i = 0; $i < 10; $i++) {
            $resto = ($resto << 1) ^ (($resto >> 9) * 0x537);
        }

        return (($dados << 10) | ($resto & 0x3FF)) ^ 0x5412;
    }

    public static function bitsVersao(int $versao): int
    {
        $resto = $versao;
        for ($i = 0; $i < 12; $i++) {
            $resto = ($resto << 1) ^ (($resto >> 11) * 0x1F25);
        }

        return ($versao << 12) | ($resto & 0xFFF);
    }

    private function definir(int $x, int $y, bool $escuro): void
    {
        $this->modulos[$y][$x] = $escuro;
        $this->funcao[$y][$x] = true;
    }

    private function desenharPadroes(): void
    {
        for ($i = 0; $i < $this->tamanho; $i++) {
            $this->definir(6, $i, $i % 2 === 0);
            $this->definir($i, 6, $i % 2 === 0);
        }

        foreach ([[3, 3], [$this->tamanho - 4, 3], [3, $this->tamanho - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $x = $cx + $dx;
                    $y = $cy + $dy;
                    if ($x >= 0 && $x < $this->tamanho && $y >= 0 && $y < $this->tamanho) {
                        $distancia = max(abs($dx), abs($dy));
                        $this->definir($x, $y, $distancia !== 2 && $distancia !== 4);
                    }
                }
            }
        }

        $posicoes = self::ALINHAMENTO[$this->versao];
        $ultima = count($posicoes) - 1;
        foreach ($posicoes as $i => $cy) {
            foreach ($posicoes as $j => $cx) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $ultima) || ($i === $ultima && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->definir($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }

        // Reserva as áreas do formato (preenchidas depois de escolher a máscara).
        $this->desenharFormato(0);

        if ($this->versao >= 7) {
            $bits = self::bitsVersao($this->versao);
            for ($i = 0; $i < 18; $i++) {
                $escuro = (($bits >> $i) & 1) === 1;
                $a = $this->tamanho - 11 + $i % 3;
                $b = intdiv($i, 3);
                $this->definir($a, $b, $escuro);
                $this->definir($b, $a, $escuro);
            }
        }
    }

    private function desenharFormato(int $mascara): void
    {
        $bits = self::bitsFormato($mascara);
        $bit = fn (int $i) => (($bits >> $i) & 1) === 1;

        for ($i = 0; $i <= 5; $i++) {
            $this->definir(8, $i, $bit($i));
        }
        $this->definir(8, 7, $bit(6));
        $this->definir(8, 8, $bit(7));
        $this->definir(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $this->definir(14 - $i, 8, $bit($i));
        }

        for ($i = 0; $i < 8; $i++) {
            $this->definir($this->tamanho - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->definir(8, $this->tamanho - 15 + $i, $bit($i));
        }
        $this->definir(8, $this->tamanho - 8, true);
    }

    /**
     * @param  list<int>  $codewords
     */
    private function colocarDados(array $codewords): void
    {
        $total = count($codewords) * 8;
        $i = 0;
        for ($direita = $this->tamanho - 1; $direita >= 1; $direita -= 2) {
            if ($direita === 6) {
                $direita = 5;
            }
            for ($vertical = 0; $vertical < $this->tamanho; $vertical++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $direita - $j;
                    $subir = (($direita + 1) & 2) === 0;
                    $y = $subir ? $this->tamanho - 1 - $vertical : $vertical;
                    if (! $this->funcao[$y][$x] && $i < $total) {
                        $this->modulos[$y][$x] = (($codewords[$i >> 3] >> (7 - ($i & 7))) & 1) === 1;
                        $i++;
                    }
                }
            }
        }
    }

    private function aplicarMascara(int $mascara): void
    {
        for ($y = 0; $y < $this->tamanho; $y++) {
            for ($x = 0; $x < $this->tamanho; $x++) {
                if ($this->funcao[$y][$x]) {
                    continue;
                }
                $inverter = match ($mascara) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => ($x * $y) % 2 + ($x * $y) % 3 === 0,
                    6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
                    default => ((($x + $y) % 2) + ($x * $y) % 3) % 2 === 0,
                };
                if ($inverter) {
                    $this->modulos[$y][$x] = ! $this->modulos[$y][$x];
                }
            }
        }
    }

    /**
     * Penalização usada para escolher a máscara (regras 1, 2 e 4 da norma).
     */
    private function penalizacao(): int
    {
        $pontos = 0;
        $escuros = 0;

        for ($a = 0; $a < $this->tamanho; $a++) {
            foreach ([true, false] as $porLinha) {
                $sequencia = 0;
                $anterior = null;
                for ($b = 0; $b < $this->tamanho; $b++) {
                    $modulo = $porLinha ? $this->modulos[$a][$b] : $this->modulos[$b][$a];
                    if ($modulo === $anterior) {
                        $sequencia++;
                        if ($sequencia === 5) {
                            $pontos += 3;
                        } elseif ($sequencia > 5) {
                            $pontos++;
                        }
                    } else {
                        $sequencia = 1;
                        $anterior = $modulo;
                    }
                }
            }
        }

        for ($y = 0; $y < $this->tamanho; $y++) {
            for ($x = 0; $x < $this->tamanho; $x++) {
                $escuros += $this->modulos[$y][$x] ? 1 : 0;
                if ($x + 1 < $this->tamanho && $y + 1 < $this->tamanho) {
                    $cor = $this->modulos[$y][$x];
                    if ($cor === $this->modulos[$y][$x + 1] && $cor === $this->modulos[$y + 1][$x] && $cor === $this->modulos[$y + 1][$x + 1]) {
                        $pontos += 3;
                    }
                }
            }
        }

        $percentagem = $escuros * 100 / ($this->tamanho ** 2);

        return $pontos + (int) (floor(abs($percentagem - 50) / 5) * 10);
    }
}
