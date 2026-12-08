<?php

declare(strict_types=1);

/** Arquivos de tabela sem dependências: CSV UTF-8 e XLSX (OOXML em ZIP sem compressão). */
final class Planilha
{
    public const RESSALVA = 'Valores em reais. Só anexo de crédito verificado entra nas somas. Campo vazio é não lido; zero é zero. Texto extraído de PDF sem valor legal; confira na edição oficial.';

    public static function csv(array $tabela, DateTimeImmutable $agora): string
    {
        $fp = fopen('php://temp', 'w+');
        foreach (self::linhas($tabela, $agora) as $linha) {
            fputcsv($fp, array_map(static function (mixed $v): string {
                if (is_float($v)) {
                    return number_format($v, 2, ',', '');
                }
                return Credito::celula($v);
            }, $linha), ';', '"', '');
        }
        rewind($fp);
        $csv = stream_get_contents($fp);
        fclose($fp);
        return "\xEF\xBB\xBF" . $csv;
    }

    public static function xlsx(array $tabela, DateTimeImmutable $agora): string
    {
        $linhas = self::linhas($tabela, $agora);
        $ultima = self::coluna(count($tabela['cabecalho']) - 1);
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $sheet = $xml . '<worksheet xmlns="' . $ns . '"><sheetViews><sheetView workbookViewId="0">'
            . '<pane ySplit="5" topLeftCell="A6" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols><col min="1" max="' . count($tabela['cabecalho']) . '" width="23" customWidth="1"/></cols><sheetData>';
        foreach ($linhas as $i => $linha) {
            $n = $i + 1;
            $sheet .= '<row r="' . $n . '"' . ($n === 2 ? ' ht="44" customHeight="1"' : '') . '>';
            foreach ($linha as $j => $v) {
                $ref = self::coluna($j) . $n;
                $estilo = $n === 1 ? 3 : ($n === 5 ? 1 : ($n > 5 && in_array($j, $tabela['moeda'], true) ? 2 : 0));
                $sheet .= '<c r="' . $ref . '" s="' . $estilo . '"';
                if ($v === null) {
                    $sheet .= '/>';
                } elseif (is_int($v) || is_float($v)) {
                    $sheet .= '><v>' . json_encode($v, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION) . '</v></c>';
                } else {
                    // inlineStr mantém códigos, datas e texto começando com "=" como texto, nunca fórmula.
                    $sheet .= ' t="inlineStr"><is><t xml:space="preserve">' . self::xml((string) $v) . '</t></is></c>';
                }
            }
            $sheet .= '</row>';
        }
        $sheet .= '</sheetData><autoFilter ref="A5:' . $ultima . count($linhas) . '"/>';
        if ($ultima !== 'A') {
            $sheet .= '<mergeCells count="3"><mergeCell ref="A1:' . $ultima . '1"/><mergeCell ref="A2:' . $ultima . '2"/>'
                . '<mergeCell ref="A3:' . $ultima . '3"/></mergeCells>';
        }
        $sheet .= '</worksheet>';
        $styles = $xml . '<styleSheet xmlns="' . $ns . '">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="&quot;R$&quot; #,##0.00;[Red]-&quot;R$&quot; #,##0.00"/></numFmts>'
            . '<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF183B56"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFill="1" applyFont="1"><alignment wrapText="1"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
        return self::zip([
            '[Content_Types].xml' => $xml . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => $xml . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => $xml . '<workbook xmlns="' . $ns . '" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="Dados" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => $xml . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => $styles,
            'xl/worksheets/sheet1.xml' => $sheet,
        ]);
    }

    private static function linhas(array $tabela, DateTimeImmutable $agora): array
    {
        return [[$tabela['titulo']], [self::RESSALVA],
            [$tabela['contexto'] . ' · Gerado em ' . $agora->format('Y-m-d H:i:sP')], [], $tabela['cabecalho'], ...$tabela['linhas']];
    }

    private static function coluna(int $indice): string
    {
        $s = '';
        do {
            $s = chr(65 + $indice % 26) . $s;
            $indice = intdiv($indice, 26) - 1;
        } while ($indice >= 0);
        return $s;
    }

    private static function xml(string $s): string
    {
        return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $s) ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** ZIP armazenado: evita exigir ext-zip ou arquivos temporários na hospedagem. */
    private static function zip(array $arquivos): string
    {
        $dados = ''; $diretorio = '';
        foreach ($arquivos as $nome => $conteudo) {
            $offset = strlen($dados); $tamanho = strlen($conteudo); $crc = crc32($conteudo); $n = strlen($nome);
            $dados .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, 0, 33, $crc, $tamanho, $tamanho, $n, 0) . $nome . $conteudo;
            $diretorio .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, 0, 33, $crc, $tamanho, $tamanho, $n, 0, 0, 0, 0, 0, $offset) . $nome;
        }
        return $dados . $diretorio . pack('VvvvvVVv', 0x06054b50, 0, 0, count($arquivos), count($arquivos), strlen($diretorio), strlen($dados), 0);
    }
}
