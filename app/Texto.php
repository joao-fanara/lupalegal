<?php
/**
 * Texto que vem de fora em CAIXA ALTA, arrumado só para a tela.
 *
 * Os dados são importados como foram publicados; aqui nada é gravado nem
 * exportado. `legivel` serve ao objeto de contrato e ao nome de órgão;
 * `classeCaixa` serve ao nome de empresa, que não muda de letra (só de peso).
 */
declare(strict_types=1);

final class Texto
{
    /** Siglas que ficam em maiúsculas na caixa de frase. */
    private const SIGLAS = [
        'LTDA', 'SA', 'ME', 'EPP', 'EIRELI', 'MEI', 'RJ', 'SEI', 'CNPJ', 'CPF', 'SIGA', 'PNCP', 'CEIS', 'CNEP',
        'TCE', 'CGE', 'ALERJ', 'SEFAZ', 'CODIN', 'PGE', 'UERJ', 'UENF', 'DETRAN', 'CEDAE', 'FAPERJ', 'SES',
        'SEEDUC', 'SECTI', 'CECIERJ', 'FAETEC', 'FATEC', 'FUNCIERJ', 'UFF', 'UFRJ', 'SEAP', 'SEPOL', 'PMERJ',
        'CBMERJ', 'PCERJ', 'DEGASE', 'INEA', 'IPERJ', 'SEINFRA', 'SEPLAG', 'CEPERJ', 'FES', 'SUS', 'UPA',
        'TCERJ', 'MPRJ', 'DPRJ', 'TJRJ', 'SEC', 'SEJUDH', 'SEDEC', 'SEOP', 'SEA', 'SEDS',
    ];

    private static function letras(string $s): array
    {
        $total = (int) preg_match_all('/\p{L}/u', $s);
        $maius = (int) preg_match_all('/\p{Lu}/u', $s);
        return [$total, $maius];
    }

    /** Mais de 4 letras e pelo menos 80% delas em maiúsculas. */
    private static function ehCaixaAlta(string $s): bool
    {
        [$total, $maius] = self::letras($s);
        return $total > 4 && $maius / $total >= 0.8;
    }

    /** Caixa de frase para texto todo em maiúsculas; qualquer outro texto volta intacto. */
    public static function legivel(string $s): string
    {
        if (!self::ehCaixaAlta($s)) {
            return $s;
        }
        $partes = preg_split('/(\s+)/u', $s, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$s];
        $inicio = true;   // a próxima palavra abre frase
        foreach ($partes as $i => $tok) {
            if ($tok === '' || preg_match('/^\s+$/u', $tok)) {
                continue;
            }
            preg_match('/^([^\p{L}\p{N}\/]*)(.*?)([^\p{L}\p{N}\/]*)$/us', $tok, $m);
            [$pre, $nucleo, $pos] = [$m[1] ?? '', $m[2] ?? $tok, $m[3] ?? ''];
            $sem = str_replace('.', '', $nucleo);
            $maiusculo = mb_strtoupper($nucleo);
            $guarda = in_array(str_replace(['.', '/'], '', $maiusculo), self::SIGLAS, true)   // LTDA, S/A, S.A.
                || preg_match('/[\d\/]/u', $nucleo) === 1                                      // com algarismo ou barra
                || preg_match('/^(?=[IVX]{2,}$)X{0,3}(IX|IV|V?I{0,3})$/', $maiusculo) === 1      // romano
                || ($sem !== '' && preg_match('/^\p{L}+$/u', $sem) === 1 && preg_match('/[AEIOUÁÀÂÃÉÊÍÓÔÕÚ]/u', $maiusculo) !== 1);   // sem vogal
            $novo = $guarda ? $nucleo : mb_strtolower($nucleo);
            if ($inicio && $novo !== '') {
                $novo = mb_strtoupper(mb_substr($novo, 0, 1)) . mb_substr($novo, 1);
            }
            $partes[$i] = $pre . $novo . $pos;
            $inicio = str_ends_with($tok, '.') && !$guarda;   // depois de ponto final abre outra frase
        }
        return implode('', $partes);
    }

    /** ` caixa-alta` (com o espaço) quando o texto é todo maiúsculo pela mesma regra; senão vazio. */
    public static function classeCaixa(string $s): string
    {
        return self::ehCaixaAlta($s) ? ' caixa-alta' : '';
    }

    /** HTML escapado do texto legível, com o original em title quando a tela troca o texto. */
    public static function exibir(string $s): string
    {
        $v = self::legivel($s);
        return $v === $s ? e($s) : '<span title="' . e($s) . '">' . e($v) . '</span>';
    }
}
