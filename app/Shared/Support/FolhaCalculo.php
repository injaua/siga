<?php

namespace App\Shared\Support;

use DateTimeImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Leitura e escrita de folhas de cálculo sem dependências: Excel (.xlsx, através da extensão
 * zip) e CSV (UTF-8 com BOM e ";" como separador, o formato que o Excel abre em português).
 */
final class FolhaCalculo
{
    /**
     * Ficheiro .xlsx com uma folha: cabeçalho a negrito e linhas (números ficam numéricos).
     *
     * @param  list<string>  $cabecalho
     * @param  list<list<mixed>>  $linhas
     */
    public static function xlsx(string $titulo, array $cabecalho, array $linhas): string
    {
        $caminho = tempnam(sys_get_temp_dir(), 'siga-xlsx');
        $zip = new ZipArchive;

        if ($zip->open($caminho, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Não foi possível criar o ficheiro Excel.');
        }

        $folha = Str::limit(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $titulo) ?: 'Dados', 31, '');
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.self::xml($folha).'" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            .'</styleSheet>');

        $xml = '';
        foreach ([$cabecalho, ...$linhas] as $indice => $linha) {
            $numero = $indice + 1;
            $xml .= '<row r="'.$numero.'">';
            foreach (array_values($linha) as $coluna => $valor) {
                $referencia = self::letraColuna($coluna).$numero;
                $estilo = $indice === 0 ? ' s="1"' : '';
                if ((is_int($valor) || is_float($valor)) && $indice > 0) {
                    $xml .= '<c r="'.$referencia.'"'.$estilo.'><v>'.$valor.'</v></c>';
                } elseif ($valor !== null && $valor !== '') {
                    $xml .= '<c r="'.$referencia.'" t="inlineStr"'.$estilo.'><is><t xml:space="preserve">'.self::xml((string) $valor).'</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$xml.'</sheetData></worksheet>');
        $zip->close();

        $conteudo = (string) file_get_contents($caminho);
        @unlink($caminho);

        return $conteudo;
    }

    /**
     * @param  list<string>  $cabecalho
     * @param  list<list<mixed>>  $linhas
     */
    public static function csv(array $cabecalho, array $linhas): string
    {
        $saida = fopen('php://temp', 'r+');
        fwrite($saida, "\xEF\xBB\xBF");
        foreach ([$cabecalho, ...$linhas] as $linha) {
            fputcsv($saida, array_map(fn ($valor) => is_float($valor) ? str_replace('.', ',', (string) $valor) : $valor, array_values($linha)), ';', '"', '');
        }
        rewind($saida);

        return (string) stream_get_contents($saida);
    }

    /**
     * Linhas de um ficheiro .xlsx ou .csv (a primeira folha), sem as linhas vazias.
     *
     * @return list<list<string|null>>
     */
    public static function ler(string $caminho, string $extensao): array
    {
        $linhas = match (strtolower($extensao)) {
            'xlsx' => self::lerXlsx($caminho),
            'csv', 'txt' => self::lerCsv($caminho),
            default => throw new InvalidArgumentException(__('Formato não suportado. Use um ficheiro Excel (.xlsx) ou CSV.')),
        };

        return array_values(array_filter($linhas, fn (array $linha) => implode('', array_map(fn ($valor) => trim((string) $valor), $linha)) !== ''));
    }

    /**
     * Converte um número de série de data do Excel (ou um texto com data) para Y-m-d.
     */
    public static function data(?string $valor): ?string
    {
        $valor = trim((string) $valor);

        if ($valor === '') {
            return null;
        }

        if (is_numeric($valor) && (float) $valor > 59 && (float) $valor < 80000) {
            return Carbon::create(1899, 12, 30)->addDays((int) $valor)->toDateString();
        }

        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd.m.Y'] as $formato) {
            $data = DateTimeImmutable::createFromFormat('!'.$formato, $valor);
            if ($data !== false && $data->format($formato) === $valor) {
                return $data->format('Y-m-d');
            }
        }

        return $valor;
    }

    /**
     * @return list<list<string|null>>
     */
    private static function lerXlsx(string $caminho): array
    {
        $zip = new ZipArchive;
        if ($zip->open($caminho) !== true) {
            throw new InvalidArgumentException(__('O ficheiro Excel não é válido.'));
        }

        $partilhadas = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            foreach (self::xmlSeguro($xml)->si as $item) {
                $partilhadas[] = isset($item->t) ? (string) $item->t : implode('', array_map(fn ($r) => (string) $r->t, iterator_to_array($item->r, false)));
            }
        }

        $folha = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($folha === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $nome = (string) $zip->getNameIndex($i);
                if (str_starts_with($nome, 'xl/worksheets/') && str_ends_with($nome, '.xml')) {
                    $folha = $zip->getFromIndex($i);
                    break;
                }
            }
        }
        $zip->close();

        if ($folha === false) {
            throw new InvalidArgumentException(__('O ficheiro Excel não tem folhas.'));
        }

        $linhas = [];
        foreach (self::xmlSeguro($folha)->sheetData->row as $row) {
            $linha = [];
            foreach ($row->c as $celula) {
                $coluna = self::indiceColuna(preg_replace('/\d+/', '', (string) $celula['r']));
                $tipo = (string) $celula['t'];
                $valor = match ($tipo) {
                    's' => $partilhadas[(int) $celula->v] ?? null,
                    'inlineStr' => (string) $celula->is->t,
                    'b' => ((string) $celula->v) === '1' ? '1' : '0',
                    default => isset($celula->v) ? (string) $celula->v : null,
                };
                $linha[$coluna] = $valor;
            }
            if ($linha !== []) {
                $completa = array_fill(0, max(array_keys($linha)) + 1, null);
                $linhas[] = array_replace($completa, $linha);
            }
        }

        return $linhas;
    }

    /**
     * @return list<list<string|null>>
     */
    private static function lerCsv(string $caminho): array
    {
        $conteudo = (string) file_get_contents($caminho);
        $conteudo = preg_replace('/^\xEF\xBB\xBF/', '', $conteudo);
        if (! mb_check_encoding($conteudo, 'UTF-8')) {
            $conteudo = mb_convert_encoding($conteudo, 'UTF-8', 'Windows-1252');
        }

        $primeira = strtok($conteudo, "\n") ?: '';
        $separador = collect([';', ',', "\t"])->sortByDesc(fn (string $s) => substr_count($primeira, $s))->first();

        $entrada = fopen('php://temp', 'r+');
        fwrite($entrada, $conteudo);
        rewind($entrada);

        $linhas = [];
        while (($linha = fgetcsv($entrada, null, $separador, '"', '')) !== false) {
            $linhas[] = array_map(fn ($valor) => $valor === null ? null : trim($valor), $linha);
        }

        return $linhas;
    }

    private static function xmlSeguro(string $xml): SimpleXMLElement
    {
        if (preg_match('/<!DOCTYPE/i', $xml)) {
            throw new InvalidArgumentException(__('O ficheiro Excel não é válido.'));
        }

        return new SimpleXMLElement($xml, LIBXML_NONET);
    }

    private static function letraColuna(int $indice): string
    {
        $letras = '';
        for ($indice++; $indice > 0; $indice = intdiv($indice - 1, 26)) {
            $letras = chr(65 + ($indice - 1) % 26).$letras;
        }

        return $letras;
    }

    private static function indiceColuna(string $letras): int
    {
        $indice = 0;
        foreach (str_split(strtoupper($letras)) as $letra) {
            $indice = $indice * 26 + (ord($letra) - 64);
        }

        return $indice - 1;
    }

    private static function xml(string $texto): string
    {
        return htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $texto), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
