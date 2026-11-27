<?php

namespace App\Modules\Grades\Services;

use App\Modules\Academic\Models\TurmaDisciplina;
use App\Shared\Support\FolhaCalculo;
use Illuminate\Support\Str;

/**
 * Leitura de um DEC em Excel ou CSV (o exportado pelo sistema, ou uma folha com as mesmas
 * colunas) para o trimestre actual. Não grava: devolve as notas encontradas para o professor as
 * rever na folha e guardar.
 *
 * Colunas reconhecidas: "Código" e "Nome do aluno" (para encontrar o aluno da turma) e, para as
 * notas, "I Trim. ACS 1" … "III Trim. AT" (só as do trimestre actual) ou "ACS 1" … "AT" (sem
 * trimestre = o actual). As células vazias não alteram as notas; as linhas depois de "Mapa
 * Estatístico" ignoram-se.
 */
class ImportacaoDecService
{
    private const ROMANOS = ['I' => 1, 'II' => 2, 'III' => 3];

    public function __construct(private readonly AvaliacaoService $avaliacao) {}

    /**
     * @return array{trimestre: int, notas: list<array{aluno_id: int, trimestre: int, tipo: string, numero: int, valor: float}>, alunos: int, avisos: list<string>}
     */
    public function ler(TurmaDisciplina $turmaDisciplina, string $caminho, string $extensao): array
    {
        $trimestre = $this->avaliacao->trimestreActual();
        $linhas = FolhaCalculo::ler($caminho, $extensao);
        $avisos = [];

        $indiceCabecalho = collect($linhas)->search(fn (array $linha) => collect($linha)->contains(fn ($celula) => $this->normalizar($celula) === 'nome do aluno'));

        if ($indiceCabecalho === false) {
            return ['trimestre' => $trimestre, 'notas' => [], 'alunos' => 0, 'avisos' => [__('O ficheiro não tem a coluna "Nome do aluno". Exporte o DEC e use esse ficheiro como modelo.')]];
        }

        [$colunaCodigo, $colunaNome, $colunasNotas, $colunasFechadas] = $this->colunas($linhas[$indiceCabecalho], $trimestre);

        if ($colunasNotas === []) {
            $avisos[] = __('O ficheiro não tem colunas de notas do :n.º trimestre (o único aberto).', ['n' => $trimestre]);
        }

        $ignoradas = false;

        $alunos = collect($this->avaliacao->dec($turmaDisciplina));
        $porCodigo = $alunos->filter(fn (array $aluno) => filled($aluno['numero_matricula']))->keyBy(fn (array $aluno) => (string) $aluno['numero_matricula']);
        $porNome = $alunos->keyBy(fn (array $aluno) => $this->normalizar($aluno['nome']));

        $notas = [];
        $encontrados = [];

        foreach (array_slice($linhas, $indiceCabecalho + 1, null, true) as $indice => $linha) {
            $primeira = $this->normalizar(collect($linha)->first(fn ($celula) => filled($celula)));

            if ($primeira === 'mapa estatistico') {
                break;
            }

            $codigo = trim((string) ($colunaCodigo !== null ? ($linha[$colunaCodigo] ?? '') : ''));
            $nome = trim((string) ($linha[$colunaNome] ?? ''));

            if ($codigo === '' && $nome === '') {
                continue;
            }

            $aluno = ($codigo !== '' ? $porCodigo->get($codigo) : null) ?? $porNome->get($this->normalizar($nome));

            if ($aluno === null) {
                $avisos[] = __('Linha :n: aluno não encontrado na turma (:aluno).', ['n' => $indice + 1, 'aluno' => $nome ?: $codigo]);

                continue;
            }

            $encontrados[$aluno['aluno_id']] = true;
            $ignoradas = $ignoradas || collect($colunasFechadas)->contains(fn (int $coluna) => trim((string) ($linha[$coluna] ?? '')) !== '');

            foreach ($colunasNotas as $coluna => [$tipo, $numero]) {
                $celula = trim(str_replace(',', '.', (string) ($linha[$coluna] ?? '')));

                if ($celula === '') {
                    continue;
                }

                if (! is_numeric($celula) || (float) $celula < 0 || (float) $celula > 20) {
                    $avisos[] = __('Linha :n: nota inválida em :coluna (:valor), ignorada.', ['n' => $indice + 1, 'coluna' => $tipo === 'AT' ? 'AT' : "ACS {$numero}", 'valor' => $celula]);

                    continue;
                }

                $notas[] = ['aluno_id' => $aluno['aluno_id'], 'trimestre' => $trimestre, 'tipo' => $tipo, 'numero' => $numero, 'valor' => round((float) $celula, 1)];
            }
        }

        if ($ignoradas) {
            $avisos[] = __('As notas dos outros trimestres foram ignoradas: só o :n.º trimestre está aberto.', ['n' => $trimestre]);
        }

        return ['trimestre' => $trimestre, 'notas' => $notas, 'alunos' => count($encontrados), 'avisos' => $avisos];
    }

    /**
     * Índices das colunas do código, do nome, das notas do trimestre (tipo e número) e das notas
     * dos trimestres fechados.
     *
     * @param  list<string|null>  $cabecalho
     * @return array{0: int|null, 1: int, 2: array<int, array{0: string, 1: int}>, 3: list<int>}
     */
    private function colunas(array $cabecalho, int $trimestre): array
    {
        $codigo = null;
        $nome = 0;
        $notas = [];
        $fechadas = [];

        foreach ($cabecalho as $indice => $titulo) {
            $texto = $this->normalizar($titulo);

            if (in_array($texto, ['codigo', 'n.o de matricula', 'numero de matricula'], true)) {
                $codigo = $indice;
            } elseif ($texto === 'nome do aluno') {
                $nome = $indice;
            } elseif (preg_match('/^(?:(iii|ii|i)\s*trim\.?\s*)?(acs\s*(\d)|at)$/', $texto, $partes)) {
                $doTrimestre = $partes[1] === '' ? $trimestre : self::ROMANOS[Str::upper($partes[1])];

                if ($doTrimestre !== $trimestre) {
                    $fechadas[] = $indice;

                    continue;
                }

                $notas[$indice] = ($partes[3] ?? '') !== '' ? ['ACS', min(5, max(1, (int) $partes[3]))] : ['AT', 1];
            }
        }

        return [$codigo, $nome, $notas, $fechadas];
    }

    private function normalizar(mixed $texto): string
    {
        return Str::of((string) $texto)->ascii()->lower()->squish()->toString();
    }
}
