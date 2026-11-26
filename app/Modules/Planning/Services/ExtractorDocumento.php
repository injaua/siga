<?php

namespace App\Modules\Planning\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * Lê o conteúdo de um ficheiro Word ou PDF, sem dependências externas:
 *
 * - .docx: parágrafos e tabelas (as células unidas na horizontal repetem o texto, marcado como
 *   repetido; as unidas na vertical herdam o texto da célula de cima);
 * - .pdf: linhas de texto com a disposição na página (pdftotext, se existir no servidor; senão,
 *   uma leitura simples do texto do PDF);
 * - .doc: convertido para .docx com o LibreOffice, se existir no servidor.
 *
 * Devolve blocos: ['tipo' => 'paragrafo', 'texto'], ['tipo' => 'tabela', 'linhas' => [[['texto', 'repetida']]]]
 * ou ['tipo' => 'pagina', 'linhas' => [texto com espaços]] (PDF).
 */
class ExtractorDocumento
{
    private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    /**
     * @return list<array<string, mixed>>
     *
     * @throws ValidationException
     */
    public function blocos(UploadedFile $ficheiro): array
    {
        $extensao = strtolower($ficheiro->getClientOriginalExtension() ?: $ficheiro->extension());

        return match ($extensao) {
            'docx' => $this->docx($ficheiro->getRealPath()),
            'doc' => $this->doc($ficheiro->getRealPath()),
            'pdf' => $this->pdf($ficheiro->getRealPath()),
            default => throw ValidationException::withMessages(['ficheiro' => __('Envie um ficheiro Word (.docx ou .doc) ou PDF.')]),
        };
    }

    /**
     * Texto corrido dos blocos (as tabelas com as células separadas por " | ").
     *
     * @param  list<array<string, mixed>>  $blocos
     */
    public static function texto(array $blocos): string
    {
        return collect($blocos)->map(fn (array $bloco) => match ($bloco['tipo']) {
            'paragrafo' => $bloco['texto'],
            'tabela' => collect($bloco['linhas'])->map(fn (array $linha) => collect($linha)
                ->reject(fn (array $celula) => $celula['repetida'])
                ->map(fn (array $celula) => str_replace("\n", ' ', $celula['texto']))
                ->join(' | '))->join("\n"),
            'pagina' => implode("\n", $bloco['linhas']),
        })->filter(fn (string $texto) => trim($texto) !== '')->join("\n\n");
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function docx(string $caminho): array
    {
        $zip = new ZipArchive;

        if ($zip->open($caminho) !== true || ($xml = $zip->getFromName('word/document.xml')) === false) {
            throw ValidationException::withMessages(['ficheiro' => __('Não foi possível ler o ficheiro Word.')]);
        }

        $zip->close();

        $documento = new DOMDocument;
        $documento->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE);
        $xpath = new DOMXPath($documento);
        $xpath->registerNamespace('w', self::W);
        $corpo = $xpath->query('/w:document/w:body')->item(0);

        return $corpo ? $this->blocosDe($corpo, $xpath) : [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function blocosDe(DOMNode $pai, DOMXPath $xpath): array
    {
        $blocos = [];

        foreach ($pai->childNodes as $no) {
            if (! $no instanceof DOMElement || $no->namespaceURI !== self::W) {
                continue;
            }

            if ($no->localName === 'p') {
                $blocos[] = ['tipo' => 'paragrafo', 'texto' => $this->textoDe($no, $xpath)];
            } elseif ($no->localName === 'tbl') {
                $blocos[] = ['tipo' => 'tabela', 'linhas' => $this->tabela($no, $xpath)];
            } elseif ($no->localName === 'sdt') {
                foreach ($xpath->query('w:sdtContent', $no) as $conteudo) {
                    array_push($blocos, ...$this->blocosDe($conteudo, $xpath));
                }
            }
        }

        return $blocos;
    }

    private function textoDe(DOMNode $no, DOMXPath $xpath): string
    {
        $texto = '';

        foreach ($xpath->query('.//w:t | .//w:tab | .//w:br | .//w:cr', $no) as $parte) {
            $texto .= match ($parte->localName) {
                't' => $parte->textContent,
                'tab' => "\t",
                default => "\n",
            };
        }

        return trim(preg_replace('/[ \x{00A0}]+/u', ' ', $texto));
    }

    /**
     * @return list<list<array{texto: string, repetida: bool}>>
     */
    private function tabela(DOMElement $tabela, DOMXPath $xpath): array
    {
        $linhas = [];
        $anterior = [];

        foreach ($xpath->query('w:tr', $tabela) as $linha) {
            $celulas = [];

            foreach ($xpath->query('w:tc', $linha) as $celula) {
                $paragrafos = [];

                foreach ($xpath->query('.//w:p', $celula) as $paragrafo) {
                    $paragrafos[] = $this->textoDe($paragrafo, $xpath);
                }

                $texto = trim(implode("\n", array_filter($paragrafos, fn (string $p) => $p !== '')));
                $span = (int) ($xpath->query('w:tcPr/w:gridSpan/@w:val', $celula)->item(0)?->nodeValue ?? 1);
                $vMerge = $xpath->query('w:tcPr/w:vMerge', $celula)->item(0);
                $indice = count($celulas);

                // Continuação de uma célula unida na vertical: herda o texto da célula de cima.
                if ($vMerge instanceof DOMElement && $vMerge->getAttributeNS(self::W, 'val') !== 'restart') {
                    $texto = $anterior[$indice]['texto'] ?? $texto;
                }

                for ($i = 0; $i < max(1, $span); $i++) {
                    $celulas[] = ['texto' => $texto, 'repetida' => $i > 0];
                }
            }

            $linhas[] = $celulas;
            $anterior = $celulas;
        }

        return $linhas;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function doc(string $caminho): array
    {
        $soffice = $this->executavel(['soffice', 'libreoffice']);

        if ($soffice === null) {
            throw ValidationException::withMessages(['ficheiro' => __('O servidor não converte ficheiros .doc. Guarde o documento como .docx ou PDF e envie de novo.')]);
        }

        $pasta = storage_path('app/private/tmp/'.Str::uuid());
        File::ensureDirectoryExists($pasta);
        $origem = "{$pasta}/documento.doc";
        File::copy($caminho, $origem);

        try {
            Process::timeout(90)->run([$soffice, '--headless', '--convert-to', 'docx', '--outdir', $pasta, $origem]);

            if (! File::exists("{$pasta}/documento.docx")) {
                throw ValidationException::withMessages(['ficheiro' => __('Não foi possível converter o ficheiro .doc. Guarde-o como .docx e envie de novo.')]);
            }

            return $this->docx("{$pasta}/documento.docx");
        } finally {
            File::deleteDirectory($pasta);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function pdf(string $caminho): array
    {
        $pdftotext = $this->executavel(['pdftotext']);
        $texto = null;

        if ($pdftotext !== null) {
            $resultado = Process::timeout(60)->run([$pdftotext, '-layout', '-enc', 'UTF-8', $caminho, '-']);
            $texto = $resultado->successful() ? $resultado->output() : null;
        }

        $texto ??= $this->textoPdfSimples((string) file_get_contents($caminho));

        if (trim($texto) === '') {
            throw ValidationException::withMessages(['ficheiro' => __('O PDF não tem texto que se possa ler (pode ser uma digitalização). Use um PDF com texto ou um ficheiro Word.')]);
        }

        return collect(explode("\f", $texto))
            ->map(fn (string $pagina) => ['tipo' => 'pagina', 'linhas' => array_map('rtrim', explode("\n", str_replace("\r", '', $pagina)))])
            ->filter(fn (array $pagina) => trim(implode('', $pagina['linhas'])) !== '')
            ->values()
            ->all();
    }

    /**
     * Leitura simples do texto de um PDF (fluxos comprimidos com Flate e os operadores Tj/TJ),
     * usada quando o servidor não tem o pdftotext. Não conserva as colunas.
     */
    private function textoPdfSimples(string $conteudo): string
    {
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $conteudo, $fluxos);
        $texto = '';

        foreach ($fluxos[1] as $fluxo) {
            $dados = @gzuncompress($fluxo) ?: (@gzinflate($fluxo) ?: $fluxo);

            if (! str_contains($dados, 'BT')) {
                continue;
            }

            preg_match_all('/BT(.*?)ET/s', $dados, $blocos);

            foreach ($blocos[1] as $bloco) {
                preg_match_all('/\[(.*?)\]\s*TJ|\((.*?)(?<!\\\\)\)\s*Tj|(T\*|Td|TD|\')/s', $bloco, $partes, PREG_SET_ORDER);

                foreach ($partes as $parte) {
                    if (! empty($parte[3])) {
                        $texto .= "\n";
                    } elseif (! empty($parte[2])) {
                        $texto .= $this->literalPdf($parte[2]);
                    } elseif (! empty($parte[1])) {
                        preg_match_all('/\((.*?)(?<!\\\\)\)/s', $parte[1], $literais);
                        $texto .= implode('', array_map(fn (string $literal) => $this->literalPdf($literal), $literais[1]));
                    }
                }

                $texto .= "\n";
            }
        }

        return mb_convert_encoding($texto, 'UTF-8', 'UTF-8, ISO-8859-1');
    }

    private function literalPdf(string $literal): string
    {
        return stripcslashes(str_replace(['\\(', '\\)'], ['(', ')'], $literal));
    }

    /**
     * @param  list<string>  $nomes
     */
    private function executavel(array $nomes): ?string
    {
        foreach ($nomes as $nome) {
            $resultado = Process::run(['which', $nome]);

            if ($resultado->successful() && trim($resultado->output()) !== '') {
                return trim($resultado->output());
            }
        }

        return null;
    }
}
