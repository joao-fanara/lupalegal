<?php
declare(strict_types=1);

/**
 * Dossiês do painel (RF-EVT-6): estudos de caso em Markdown, guardados num diretório do servidor FORA do repositório (`dossies_dir` na config; padrão
 * `$HOME/doerj-var/dossies`). Texto escrito com IA a partir dos dados do Lupa, ainda não revisado por pessoa. O slug é o nome do arquivo (`^[a-z0-9-]+$`); nenhum caminho vem do usuário.
 * O Markdown é convertido aqui, em PHP (o conversor do manual do painel é Python e roda na geração, não no servidor): títulos, parágrafos, listas, tabelas,
 * citações, negrito, itálico, código e links. HTML do texto é escapado.
 */
final class Dossies
{
    public const AVISO = 'Texto escrito com IA a partir dos dados do Lupa, ainda não revisado por pessoa. Pode conter erro. Indício para verificação, não acusação; a data abaixo é a dos dados em que o texto se apoia.';

    /** Diretório dos dossiês. */
    public static function dir(): string
    {
        return rtrim((string)config_valor('dossies_dir', (getenv('HOME') ?: '') . '/doerj-var/dossies'), '/\\');
    }

    /** Slugs válidos dos arquivos *.md do diretório (vazio se ele não existe). @return list<string> */
    public static function slugs(?string $dir = null): array
    {
        $dir ??= self::dir();
        $s = [];
        foreach (is_dir($dir) ? (glob($dir . '/*.md') ?: []) : [] as $f) {
            $n = basename($f, '.md');
            if (preg_match('/^[a-z0-9-]+$/D', $n) && is_file($f)) { $s[] = $n; }
        }
        sort($s);
        return $s;
    }

    /** Data do dossiê: a linha "Dados de produção ... em dd/mm/aaaa" do texto, senão a do arquivo. Puro. */
    public static function data(string $texto, int $mtime): string
    {
        return preg_match('/Dados de produção[^\n]*?\bem (\d{2})\/(\d{2})\/(\d{4})/u', $texto, $m) ? $m[3] . '-' . $m[2] . '-' . $m[1] : date('Y-m-d', $mtime);
    }

    /** Data da revisão humana (comentário inicial "<!-- revisado em dd/mm/aaaa -->"), ou null se ninguém revisou. Puro. */
    public static function revisado(string $texto): ?string
    {
        return preg_match('/\A\s*<!--[^>]*?\brevisado em (\d{2})\/(\d{2})\/(\d{4})/u', $texto, $m) ? $m[3] . '-' . $m[2] . '-' . $m[1] : null;
    }

    /** Título (primeiro "# ") do texto, ou o slug. Puro. */
    public static function titulo(string $texto, string $slug): string
    {
        return preg_match('/^#\s+(.+?)\s*$/mu', $texto, $m) ? trim($m[1]) : $slug;
    }

    /** @return list<array{slug:string,titulo:string,data:string,revisado:?string}> do mais recente para o mais antigo */
    public static function listar(?string $dir = null): array
    {
        $dir ??= self::dir();
        $l = [];
        foreach (self::slugs($dir) as $s) {
            $t = str_replace("\r\n", "\n", (string)file_get_contents($dir . '/' . $s . '.md'));
            $l[] = ['slug' => $s, 'titulo' => self::titulo($t, $s), 'data' => self::data($t, (int)filemtime($dir . '/' . $s . '.md')), 'revisado' => self::revisado($t)];
        }
        usort($l, static fn (array $a, array $b) => [$b['data'], $a['slug']] <=> [$a['data'], $b['slug']]);
        return $l;
    }

    /** Um dossiê pelo slug (só se o arquivo existe na lista; nada de caminho do usuário), ou null. @return array{slug:string,titulo:string,data:string,html:string}|null */
    public static function ler(string $slug, ?string $dir = null): ?array
    {
        $dir ??= self::dir();
        if (!preg_match('/^[a-z0-9-]+$/D', $slug) || !in_array($slug, self::slugs($dir), true)) { return null; }
        $t = str_replace("\r\n", "\n", (string)file_get_contents($dir . '/' . $slug . '.md'));
        $corpo = preg_replace('/\A\s*<!--.*?-->\s*/s', '', $t, 1);
        $corpo = preg_replace('/\A\s*#\s+[^\n]*\n/u', '', (string)$corpo, 1);   // o título vira o h1 da página
        return ['slug' => $slug, 'titulo' => self::titulo($t, $slug), 'data' => self::data($t, (int)filemtime($dir . '/' . $slug . '.md')), 'html' => self::markdown((string)$corpo)];
    }

    private static function inline(string $s): string
    {
        $s = htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $s = (string)preg_replace_callback('/`([^`]+)`/u', static fn (array $m): string => '<code>' . $m[1] . '</code>', $s);
        $s = (string)preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $s);
        $s = (string)preg_replace('/(?<![\w*])\*([^*\s][^*]*?)\*(?![\w*])/u', '<em>$1</em>', $s);
        // Só endereço do painel, do portal ou http(s); o resto fica como texto.
        $s = (string)preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/u', static fn (array $m): string => preg_match('~^(/painel/|/[a-z]|https?://)~', html_entity_decode($m[2])) === 1
            ? '<a href="' . $m[2] . '"' . (str_starts_with($m[2], 'http') ? ' rel="noopener noreferrer"' : '') . '>' . $m[1] . '</a>' : $m[0], $s);
        // "raiz 12345678" vira link para a ficha da empresa.
        return (string)preg_replace('/\b(raiz|raízes) (\d{8})\b(?![^<]*<\/a>)/u', '$1 <a href="/painel/empresa/$2">$2</a>', $s);
    }

    /** Markdown (subconjunto) para HTML, sem style="" e sem script. Puro. */
    public static function markdown(string $texto): string
    {
        $l = explode("\n", str_replace("\r\n", "\n", $texto));
        $h = []; $i = 0; $n = count($l);
        while ($i < $n) {
            $x = $l[$i];
            if (trim($x) === '') { $i++; continue; }
            if (preg_match('/^(#{1,6})\s+(.*?)\s*#*\s*$/u', $x, $m)) { $nv = max(2, strlen($m[1])); $h[] = "<h$nv>" . self::inline($m[2]) . "</h$nv>"; $i++; continue; }
            if (preg_match('/^(-{3,}|\*{3,})\s*$/', $x)) { $h[] = '<hr>'; $i++; continue; }
            if (str_starts_with($x, '|') && isset($l[$i + 1]) && preg_match('/^\|?\s*:?-{2,}/', $l[$i + 1])) {
                $cel = static fn (string $r): array => array_map('trim', explode('|', trim(trim($r), '|')));
                $cab = $cel($x); $i += 2; $lin = [];
                while ($i < $n && str_starts_with(trim($l[$i]), '|')) { $lin[] = $cel($l[$i++]); }
                $t = '<div class="tabela-rolagem" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela"><thead><tr>';
                foreach ($cab as $c) { $t .= '<th scope="col">' . self::inline($c) . '</th>'; }
                $t .= '</tr></thead><tbody>';
                foreach ($lin as $r) { $t .= '<tr>'; foreach ($r as $k => $c) { $t .= ($k === 0 ? '<th scope="row">' : '<td>') . self::inline($c) . ($k === 0 ? '</th>' : '</td>'); } $t .= '</tr>'; }
                $h[] = $t . '</tbody></table></div>';
                continue;
            }
            if (preg_match('/^\s*([-*]|\d+\.)\s+/', $x)) {
                $ord = (bool)preg_match('/^\s*\d+\./', $x); $t = $ord ? '<ol>' : '<ul>';
                while ($i < $n && preg_match('/^\s*(?:[-*]|\d+\.)\s+(.*)$/u', $l[$i], $m)) {
                    $item = [$m[1]]; $i++;
                    // Linha recuada que não abre item novo continua o item de cima (item longo quebrado em várias linhas).
                    while ($i < $n && preg_match('/^\s+\S/', $l[$i]) && !preg_match('/^\s*(?:[-*]|\d+\.)\s+/', $l[$i])) { $item[] = trim($l[$i++]); }
                    $t .= '<li>' . self::inline(implode(' ', $item)) . '</li>';
                }
                $h[] = $t . ($ord ? '</ol>' : '</ul>');
                continue;
            }
            if (str_starts_with($x, '>')) {
                $q = [];
                while ($i < $n && str_starts_with($l[$i], '>')) { $q[] = trim(substr($l[$i++], 1)); }
                $h[] = '<blockquote><p>' . self::inline(implode(' ', $q)) . '</p></blockquote>';
                continue;
            }
            $p = [];
            while ($i < $n && trim($l[$i]) !== '' && !preg_match('/^(#{1,6}\s|>|\s*([-*]|\d+\.)\s+|\|)/', $l[$i])) { $p[] = trim($l[$i++]); }
            if (!$p) { $p[] = trim($l[$i++]); }
            $h[] = '<p>' . self::inline(implode(' ', $p)) . '</p>';
        }
        return implode("\n", $h) . "\n";
    }
}
