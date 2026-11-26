<?php

namespace App\Modules\Planning\Services;

use App\Modules\Academic\Models\Disciplina;
use App\Modules\Planning\Enums\TipoPlanificacao;
use Illuminate\Support\Str;

/**
 * Transforma o conteúdo lido de um ficheiro (ExtractorDocumento) num documento de planificação:
 * o cabeçalho institucional (as linhas antes do título), o título (de onde se sugerem a
 * disciplina, a classe, o trimestre e o ano), o texto e as linhas da tabela, com as colunas
 * reconhecidas pelos seus títulos (ex.: "Objectivos específicos", "Sugestões metodológicas").
 * O resultado é uma proposta: o utilizador revê-a no formulário antes de guardar.
 */
class InterpretadorPlanificacao
{
    /**
     * Coluna que marca o início de uma nova linha da tabela nos PDF (as outras colunas podem
     * ocupar várias linhas do texto).
     */
    private const COLUNA_ANCORA = [
        'programa' => 'objectivos',
        'analitico' => 'semana',
        'quinzenal' => 'data',
        'aula' => 'funcao_didactica',
    ];

    /**
     * Rótulos dos campos do plano de aula escritos no texto (ex.: "Tema: Fotossíntese").
     *
     * @var array<string, list<string>>
     */
    private const ROTULOS_AULA = [
        'tema' => ['tema'],
        'sumario' => ['sumario'],
        'objectivos' => ['objectivos', 'objectivo', 'objetivos', 'objectivos gerais', 'objectivos especificos'],
        'tipo_aula' => ['tipo de aula'],
        'bibliografia' => ['bibliografia'],
    ];

    /**
     * @param  list<array<string, mixed>>  $blocos
     * @return array{cabecalho: list<string>, titulo: list<string>, texto: string, linhas: list<array<string, string>>, campos: array<string, string>, sugestoes: array<string, mixed>}
     */
    public function interpretar(TipoPlanificacao $tipo, array $blocos): array
    {
        $tabelas = $this->tabelas($tipo, $blocos);
        $paragrafos = $this->paragrafos($blocos, $tabelas['linhas_usadas']);
        [$cabecalho, $titulo, $corpo] = $this->separarCabecalho($paragrafos);
        [$campos, $corpo] = $tipo === TipoPlanificacao::Aula ? $this->camposAula($corpo) : [[], $corpo];

        return [
            'cabecalho' => $cabecalho,
            'titulo' => $titulo,
            'texto' => trim(implode("\n\n", $corpo)),
            'linhas' => $tabelas['linhas'],
            'campos' => $campos,
            'sugestoes' => $this->sugestoes(implode(' ', [...$titulo, ...$cabecalho]), implode("\n", $corpo)),
        ];
    }

    public static function normalizar(string $texto): string
    {
        $texto = str_replace(['º', 'ª', '°'], ['o', 'a', 'o'], mb_strtolower($texto));

        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9 ]/', ' ', Str::ascii($texto))));
    }

    /**
     * Linhas da tabela, a partir das tabelas do Word ou da disposição do texto do PDF.
     *
     * @param  list<array<string, mixed>>  $blocos
     * @return array{linhas: list<array<string, string>>, linhas_usadas: array<int, array<int, true>>}
     */
    private function tabelas(TipoPlanificacao $tipo, array $blocos): array
    {
        $linhas = [];
        $usadas = [];
        $mapa = null;
        $tituloAnterior = null;

        foreach ($blocos as $indice => $bloco) {
            if ($bloco['tipo'] === 'paragrafo' && $bloco['texto'] !== '') {
                $tituloAnterior = $bloco['texto'];
            }

            if ($bloco['tipo'] === 'tabela') {
                [$mapaTabela, $inicio] = $this->mapaDaTabela($tipo, $bloco['linhas']);
                // Tabela sem cabeçalho com o mesmo número de colunas: continuação da anterior.
                $mapa = $mapaTabela ?? ($mapa !== null && count($bloco['linhas'][0] ?? []) >= max(array_keys($mapa)) + 1 ? $mapa : null);
                $inicio = $mapaTabela !== null ? $inicio : 0;

                if ($mapa === null) {
                    continue;
                }

                foreach (array_slice($bloco['linhas'], $inicio) as $celulas) {
                    $linha = $this->linhaDe($tipo, $mapa, array_map(fn (array $celula) => $celula['repetida'] ? '' : $celula['texto'], $celulas));

                    if ($linha !== null) {
                        if ($tipo === TipoPlanificacao::Programa && ($linha['unidade'] ?? '') === '' && $tituloAnterior) {
                            $linha['unidade'] = $tituloAnterior;
                        }
                        $linhas[] = $linha;
                    }
                }
            }

            if ($bloco['tipo'] === 'pagina') {
                [$daPagina, $usadasPagina] = $this->tabelaDaPagina($tipo, $bloco['linhas'], $mapa);
                array_push($linhas, ...$daPagina['linhas']);
                $mapa = $daPagina['mapa'] ?? $mapa;
                $usadas[$indice] = $usadasPagina;
            }
        }

        return ['linhas' => $linhas, 'linhas_usadas' => $usadas];
    }

    /**
     * Procura o cabeçalho nas primeiras linhas da tabela (pode ocupar duas linhas, ex.:
     * "Unidade temática" sobre "Designação" e "N.º de aulas"). Devolve o índice da coluna para
     * cada campo e a primeira linha de dados.
     *
     * @param  list<list<array{texto: string, repetida: bool}>>  $linhas
     * @return array{0: array<int, string>|null, 1: int}
     */
    private function mapaDaTabela(TipoPlanificacao $tipo, array $linhas): array
    {
        $titulos = [];
        $fim = 0;

        foreach (array_slice($linhas, 0, 3) as $i => $celulas) {
            $reconhecidas = collect($celulas)->filter(fn (array $celula) => $this->campoDe($tipo, $celula['texto']) !== null || str_contains(self::normalizar($celula['texto']), 'designa'))->count();

            if ($reconhecidas < 2 && ! ($i > 0 && $reconhecidas >= 1 && $titulos !== [])) {
                break;
            }

            foreach ($celulas as $coluna => $celula) {
                $titulos[$coluna] = trim(($titulos[$coluna] ?? '').' '.$celula['texto']);
            }

            $fim = $i + 1;
        }

        if ($titulos === []) {
            return [null, 0];
        }

        $mapa = [];

        foreach ($titulos as $coluna => $titulo) {
            if ($campo = $this->campoDe($tipo, $titulo)) {
                $mapa[$coluna] = $campo;
            }
        }

        return [count($mapa) >= 2 ? $mapa : null, $fim];
    }

    private function campoDe(TipoPlanificacao $tipo, string $titulo): ?string
    {
        $normalizado = self::normalizar($titulo);

        if ($normalizado === '' || mb_strlen($normalizado) > 80) {
            return null;
        }

        foreach ($tipo->sinonimos() as $campo => $palavras) {
            foreach ($palavras as $palavra) {
                if (str_contains($normalizado, $palavra)) {
                    return $campo;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $mapa
     * @param  list<string>  $celulas
     * @return array<string, string>|null
     */
    private function linhaDe(TipoPlanificacao $tipo, array $mapa, array $celulas): ?array
    {
        $linha = array_fill_keys(array_keys($tipo->colunas()), '');

        foreach ($mapa as $coluna => $campo) {
            $valor = trim($celulas[$coluna] ?? '');

            if ($valor !== '') {
                $linha[$campo] = trim($linha[$campo] === '' ? $valor : "{$linha[$campo]}\n{$valor}");
            }
        }

        return implode('', $linha) === '' ? null : $linha;
    }

    /**
     * Tabela de uma página de PDF: as colunas são as posições dos títulos na linha de cabeçalho
     * (texto separado por dois ou mais espaços). Uma nova linha começa quando a coluna âncora
     * (ex.: a semana) volta a ter texto; as restantes linhas do texto juntam-se à linha corrente.
     *
     * @param  list<string>  $linhasTexto
     * @param  array<int, string>|null  $mapaAnterior
     * @return array{0: array{linhas: list<array<string, string>>, mapa: array<int, string>|null}, 1: array<int, true>}
     */
    private function tabelaDaPagina(TipoPlanificacao $tipo, array $linhasTexto, ?array $mapaAnterior): array
    {
        $titulos = null;
        $inicioDados = null;

        foreach ($linhasTexto as $n => $linhaTexto) {
            $segmentos = $this->segmentos($linhaTexto);
            $reconhecidos = collect($segmentos)->map(fn (array $segmento) => $this->campoDe($tipo, $segmento['texto']))->filter()->unique();

            if ($reconhecidos->count() < 3) {
                continue;
            }

            // Cada pedaço da linha de títulos é uma coluna; os títulos partidos em várias linhas
            // (ex.: "Sugestões" / "metodológicas") juntam-se pela posição.
            $titulos = [];

            foreach ($segmentos as $segmento) {
                $titulos[$segmento['inicio']] = $segmento['texto'];
            }

            $linhaTitulos = $n;
            $inicioDados = $n + 1;

            while (isset($linhasTexto[$inicioDados]) && $this->continuaTitulos($tipo, $linhasTexto[$inicioDados])) {
                foreach ($this->segmentos($linhasTexto[$inicioDados]) as $segmento) {
                    $posicao = $this->colunaNaPosicao(array_keys($titulos), $segmento['inicio']);
                    $titulos[$posicao] .= ' '.$segmento['texto'];
                }
                $inicioDados++;
            }
            break;
        }

        if ($titulos === null) {
            return [['linhas' => [], 'mapa' => null], []];
        }

        ksort($titulos);
        $colunas = [];

        foreach ($titulos as $posicao => $titulo) {
            $colunas[$posicao] = $this->campoDe($tipo, $titulo);
        }

        $posicoes = array_keys($colunas);
        $ancora = self::COLUNA_ANCORA[$tipo->value];
        $ancora = in_array($ancora, $colunas, true) ? $ancora : collect($colunas)->filter()->first();
        $linhas = [];
        $actual = null;
        $usadas = array_fill_keys(range($linhaTitulos, $inicioDados - 1), true);

        foreach (array_slice($linhasTexto, $inicioDados, null, true) as $n => $linhaTexto) {
            $palavras = $this->palavras($linhaTexto);

            if ($palavras === []) {
                continue;
            }

            $usadas[$n] = true;
            $valores = [];

            // Cada palavra pertence à coluna cujo título começa antes dela (o pdftotext pode
            // separar colunas vizinhas com um só espaço).
            foreach ($palavras as $palavra) {
                $campo = $colunas[$this->colunaNaPosicao($posicoes, $palavra['inicio'])];

                if ($campo !== null) {
                    $valores[$campo] = trim(($valores[$campo] ?? '').' '.$palavra['texto']);
                }
            }

            if ($actual === null || (($valores[$ancora] ?? '') !== '' && ($actual[$ancora] ?? '') !== '')) {
                if ($actual !== null) {
                    $linhas[] = $actual;
                }
                $actual = array_fill_keys(array_keys($tipo->colunas()), '');
            }

            foreach ($valores as $campo => $valor) {
                $actual[$campo] = trim($actual[$campo] === '' ? $valor : "{$actual[$campo]} {$valor}");
            }
        }

        if ($actual !== null && implode('', $actual) !== '') {
            $linhas[] = $actual;
        }

        return [['linhas' => $this->herdarCelulasUnidas($linhas), 'mapa' => $mapaAnterior], $usadas];
    }

    /**
     * No PDF, uma célula unida na vertical (ex.: a unidade temática de várias semanas) só tem
     * texto na primeira linha: as seguintes herdam-no.
     *
     * @param  list<array<string, string>>  $linhas
     * @return list<array<string, string>>
     */
    private function herdarCelulasUnidas(array $linhas): array
    {
        foreach ($linhas as $i => $linha) {
            if ($i === 0) {
                continue;
            }

            foreach (['unidade', 'unidade_tematica'] as $unidade) {
                if (array_key_exists($unidade, $linha) && $linha[$unidade] === '' && $linhas[$i - 1][$unidade] !== '') {
                    $linhas[$i][$unidade] = $linhas[$i - 1][$unidade];

                    if (array_key_exists('numero_aulas', $linha) && $linha['numero_aulas'] === '') {
                        $linhas[$i]['numero_aulas'] = $linhas[$i - 1]['numero_aulas'];
                    }
                }
            }
        }

        return $linhas;
    }

    /**
     * A linha a seguir aos títulos continua-os se só tiver pedaços curtos e nenhum número
     * (os dados da primeira linha da tabela têm normalmente números ou frases longas).
     */
    private function continuaTitulos(TipoPlanificacao $tipo, string $linha): bool
    {
        $segmentos = $this->segmentos($linha);

        return $segmentos !== []
            && collect($segmentos)->every(fn (array $s) => mb_strlen($s['texto']) <= 20 && ! preg_match('/\d/', $s['texto']))
            && (count($segmentos) >= 2 || $this->campoDe($tipo, $segmentos[0]['texto']) !== null);
    }

    /**
     * @param  list<int>  $posicoes
     */
    private function colunaNaPosicao(array $posicoes, int $inicio): int
    {
        return collect($posicoes)->filter(fn (int $p) => $p <= $inicio + 4)->last() ?? $posicoes[0];
    }

    /**
     * @return list<array{inicio: int, texto: string}>
     */
    private function palavras(string $linha): array
    {
        preg_match_all('/\S+/u', $linha, $partes, PREG_OFFSET_CAPTURE);

        return array_map(fn (array $parte) => ['inicio' => mb_strlen(substr($linha, 0, $parte[1])), 'texto' => $parte[0]], $partes[0]);
    }

    /**
     * Pedaços de uma linha de texto separados por dois ou mais espaços, com a posição de início.
     *
     * @return list<array{inicio: int, texto: string}>
     */
    private function segmentos(string $linha): array
    {
        preg_match_all('/\S+(?: \S+)*/u', $linha, $partes, PREG_OFFSET_CAPTURE);

        return array_map(fn (array $parte) => ['inicio' => mb_strlen(substr($linha, 0, $parte[1])), 'texto' => $parte[0]], $partes[0]);
    }

    /**
     * Parágrafos do texto (as linhas do PDF que não pertencem à tabela).
     *
     * @param  list<array<string, mixed>>  $blocos
     * @param  array<int, array<int, true>>  $usadas
     * @return list<string>
     */
    private function paragrafos(array $blocos, array $usadas): array
    {
        $paragrafos = [];

        foreach ($blocos as $indice => $bloco) {
            if ($bloco['tipo'] === 'paragrafo' && $bloco['texto'] !== '') {
                $paragrafos[] = $bloco['texto'];
            }

            if ($bloco['tipo'] === 'pagina') {
                $actual = [];

                foreach ($bloco['linhas'] as $n => $linha) {
                    if (isset($usadas[$indice][$n]) || trim($linha) === '') {
                        if ($actual !== []) {
                            array_push($paragrafos, ...$actual);
                            $actual = [];
                        }

                        continue;
                    }

                    $actual[] = trim(preg_replace('/\s{2,}/', ' ', $linha));
                }

                array_push($paragrafos, ...$actual);
            }
        }

        return $paragrafos;
    }

    /**
     * As primeiras linhas (em maiúsculas ou curtas) até ao título são o cabeçalho institucional;
     * o título é a linha que fala do plano/programa e as que indicam a classe, o trimestre ou o ano.
     *
     * @param  list<string>  $paragrafos
     * @return array{0: list<string>, 1: list<string>, 2: list<string>}
     */
    private function separarCabecalho(array $paragrafos): array
    {
        $cabecalho = [];
        $titulo = [];
        $n = 0;

        foreach (array_slice($paragrafos, 0, 14) as $n => $paragrafo) {
            $normalizado = self::normalizar($paragrafo);

            if (trim($paragrafo, " _-\t") === '') {
                continue;
            }

            if (preg_match('/^(plano|programa)\b/', $normalizado) || preg_match('/\b(classe|trimestre)\b/', $normalizado) && mb_strlen($paragrafo) < 120) {
                $titulo[] = $paragrafo;

                continue;
            }

            if ($titulo !== [] || mb_strlen($paragrafo) > 110 || mb_strtoupper($paragrafo) !== $paragrafo) {
                $n--;
                break;
            }

            $cabecalho[] = $paragrafo;
        }

        if ($titulo === []) {
            return [[], [], $paragrafos];
        }

        return [$cabecalho, $titulo, array_values(array_slice($paragrafos, $n + 1))];
    }

    /**
     * @param  list<string>  $corpo
     * @return array{0: array<string, string>, 1: list<string>}
     */
    private function camposAula(array $corpo): array
    {
        $campos = [];
        $resto = [];

        foreach ($corpo as $paragrafo) {
            [$rotulo, $valor] = array_pad(explode(':', $paragrafo, 2), 2, null);
            $chave = $valor !== null ? collect(self::ROTULOS_AULA)->search(fn (array $rotulos) => in_array(self::normalizar($rotulo), $rotulos, true)) : false;

            if ($chave !== false && ! isset($campos[$chave])) {
                $campos[$chave] = trim($valor);
            } else {
                $resto[] = $paragrafo;
            }
        }

        return [$campos, $resto];
    }

    /**
     * Disciplina, classe, trimestre, ano e datas que o título e o texto indicam.
     *
     * @return array<string, mixed>
     */
    private function sugestoes(string $titulo, string $corpo): array
    {
        $normalizado = self::normalizar($titulo);
        $sugestoes = [];

        if (preg_match('/\b(\d{1,2}) ?a? classe\b/', $normalizado, $m) && (int) $m[1] >= 1 && (int) $m[1] <= 12) {
            $sugestoes['classe'] = (int) $m[1];
        }

        if (preg_match('/\b(iii|ii|i|1|2|3) ?o? trimestre\b/', $normalizado, $m)) {
            $sugestoes['trimestre'] = ['i' => 1, 'ii' => 2, 'iii' => 3][$m[1]] ?? (int) $m[1];
        }

        if (preg_match('/\b(20\d{2})\b/', $normalizado, $m)) {
            $sugestoes['ano'] = (int) $m[1];
        }

        $disciplina = Disciplina::query()->get(['id', 'nome'])
            ->sortByDesc(fn (Disciplina $d) => mb_strlen($d->nome))
            ->first(fn (Disciplina $d) => str_contains($normalizado, self::normalizar($d->nome)));

        if ($disciplina) {
            $sugestoes['disciplina_id'] = $disciplina->id;
        }

        // Plano de aula: data (dd/mm/aaaa), hora (hh:mm) e duração (n min).
        if (preg_match('/\b(\d{1,2})[\/.-](\d{1,2})[\/.-](20\d{2})\b/', $corpo, $m)) {
            $sugestoes['data'] = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        if (preg_match('/\b([01]?\d|2[0-3])[:h]([0-5]\d)\b/', $corpo, $m)) {
            $sugestoes['hora_inicio'] = sprintf('%02d:%02d', $m[1], $m[2]);
        }

        if (preg_match('/\b(\d{2,3}) ?min/i', $corpo, $m)) {
            $sugestoes['duracao'] = (int) $m[1];
        }

        return $sugestoes;
    }
}
