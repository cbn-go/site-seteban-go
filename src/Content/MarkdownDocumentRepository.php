<?php

declare(strict_types=1);

namespace Seteban\Content;

use InvalidArgumentException;
use RuntimeException;

final class MarkdownDocumentRepository
{
    public function __construct(
        private readonly string $projectRoot,
    ) {
    }

    /**
     * @return array{
     *   meta: array<string, string>,
     *   body: string,
     *   html: string,
     *   sections: array<string, array{heading: string, markdown: string, html: string}>
     * }
     */
    public function load(string $relativePath): array
    {
        $normalized = str_replace('\\', '/', trim($relativePath));
        if (
            $normalized === ''
            || str_starts_with($normalized, '/')
            || str_contains($normalized, '..')
            || preg_match('/^[a-zA-Z]:/', $normalized) === 1
        ) {
            throw new InvalidArgumentException("Caminho Markdown inválido: {$relativePath}");
        }

        $contentRoot = rtrim($this->projectRoot, '/\\') . DIRECTORY_SEPARATOR . 'content';
        $fullPath = $contentRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);

        if (!is_file($fullPath)) {
            throw new RuntimeException("Documento Markdown não encontrado: {$fullPath}");
        }

        $raw = file_get_contents($fullPath);
        if ($raw === false) {
            throw new RuntimeException("Não foi possível ler o documento: {$fullPath}");
        }

        $meta = [];
        $body = $raw;
        if (preg_match('/\A---\R(.*?)\R---\R?(.*)\z/s', $raw, $matches)) {
            foreach (preg_split('/\R/', $matches[1]) ?: [] as $line) {
                if (preg_match('/^([a-zA-Z0-9_]+):\s*(.*)$/', trim($line), $kv)) {
                    $meta[$kv[1]] = trim($kv[2], " \t\"'");
                }
            }
            $body = trim($matches[2]);
        }

        $sections = self::extractSections($body);

        return [
            'meta' => $meta,
            'body' => $body,
            'html' => self::toSafeHtml($body),
            'sections' => $sections,
        ];
    }

    public static function toSafeHtml(string $markdown): string
    {
        $lines = preg_split('/\R/', trim($markdown)) ?: [];
        $html = [];
        $count = count($lines);
        $i = 0;

        while ($i < $count) {
            $line = trim($lines[$i]);

            if ($line === '') {
                $i++;
                continue;
            }

            if (preg_match('/^(#{2,4})\s+(.+)$/', $line, $m)) {
                $level = strlen($m[1]);
                $html[] = sprintf('<h%d>%s</h%d>', $level, self::formatInline($m[2]), $level);
                $i++;
                continue;
            }

            if (str_starts_with($line, '>')) {
                $quoteLines = [];
                while ($i < $count && str_starts_with(trim($lines[$i]), '>')) {
                    $quoteLines[] = ltrim(substr(trim($lines[$i]), 1));
                    $i++;
                }
                $html[] = '<blockquote><p>' . self::formatInline(implode(' ', $quoteLines)) . '</p></blockquote>';
                continue;
            }

            if (str_starts_with($line, '- ')) {
                $items = [];
                while ($i < $count && str_starts_with(trim($lines[$i]), '- ')) {
                    $items[] = '<li>' . self::formatInline(substr(trim($lines[$i]), 2)) . '</li>';
                    $i++;
                }
                $html[] = '<ul>' . implode('', $items) . '</ul>';
                continue;
            }

            if (preg_match('/^\d+\.\s+(.+)$/', $line)) {
                $items = [];
                while ($i < $count && preg_match('/^\d+\.\s+(.+)$/', trim($lines[$i]), $m)) {
                    $items[] = '<li>' . self::formatInline($m[1]) . '</li>';
                    $i++;
                }
                $html[] = '<ol>' . implode('', $items) . '</ol>';
                continue;
            }

            if (
                str_starts_with($line, '|')
                && ($i + 1) < $count
                && preg_match('/^\|[\s:\-|]+\|$/', trim($lines[$i + 1])) === 1
            ) {
                $headers = self::parseTableRow($line);
                $i += 2;
                $rows = [];
                while ($i < $count && str_starts_with(trim($lines[$i]), '|')) {
                    $rows[] = self::parseTableRow(trim($lines[$i]));
                    $i++;
                }
                $html[] = self::renderTable($headers, $rows);
                continue;
            }

            $paraLines = [];
            while (
                $i < $count
                && trim($lines[$i]) !== ''
                && !preg_match('/^(#{2,4}\s|>|- |\d+\.\s|\|)/', trim($lines[$i]))
            ) {
                $paraLines[] = trim($lines[$i]);
                $i++;
            }
            $html[] = '<p>' . self::formatInline(implode(' ', $paraLines)) . '</p>';
        }

        return implode("\n", $html);
    }

    /** @return array<string, array{heading: string, markdown: string, html: string}> */
    private static function extractSections(string $body): array
    {
        $lines = preg_split('/\R/', $body) ?: [];
        $sections = [];
        $currentSlug = null;
        $currentHeading = '';
        $buffer = [];

        foreach ($lines as $line) {
            if (preg_match('/^##\s+(.+)$/', trim($line), $m)) {
                if ($currentSlug !== null) {
                    $md = trim(implode("\n", $buffer));
                    $sections[$currentSlug] = [
                        'heading' => $currentHeading,
                        'markdown' => $md,
                        'html' => self::toSafeHtml($md),
                    ];
                }
                $currentHeading = trim($m[1]);
                $currentSlug = self::slugify($currentHeading);
                $buffer = [];
            } elseif ($currentSlug !== null) {
                $buffer[] = $line;
            }
        }

        if ($currentSlug !== null) {
            $md = trim(implode("\n", $buffer));
            $sections[$currentSlug] = [
                'heading' => $currentHeading,
                'markdown' => $md,
                'html' => self::toSafeHtml($md),
            ];
        }

        return $sections;
    }

    private static function formatInline(string $text): string
    {
        $escaped = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // Links [texto](url)
        $escaped = preg_replace_callback(
            '/\[([^\]]+)\]\(([^)]+)\)/',
            static function (array $m): string {
                $label = $m[1];
                $rawUrl = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
                $safeUrl = self::sanitizeUrl($rawUrl);
                $isExternal = str_starts_with($safeUrl, 'https://') || str_starts_with($safeUrl, 'http://');
                $attrs = $isExternal ? ' target="_blank" rel="noopener noreferrer"' : '';
                $suffix = $isExternal ? '<span class="sr-only"> (abre em nova aba)</span>' : '';

                return sprintf(
                    '<a href="%s"%s>%s%s</a>',
                    htmlspecialchars($safeUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                    $attrs,
                    $label,
                    $suffix
                );
            },
            $escaped
        ) ?? $escaped;

        // Negrito **texto**
        $escaped = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $escaped) ?? $escaped;

        return $escaped;
    }

    private static function sanitizeUrl(string $url): string
    {
        $trimmed = trim($url);
        if (
            str_starts_with($trimmed, 'https://')
            || str_starts_with($trimmed, 'http://')
            || str_starts_with($trimmed, '/')
            || str_starts_with($trimmed, '#')
            || str_starts_with($trimmed, 'mailto:')
        ) {
            return $trimmed;
        }

        return '#';
    }

    /** @return list<string> */
    private static function parseTableRow(string $line): array
    {
        $trimmed = trim($line, " \t|");
        return array_map(static fn (string $cell): string => trim($cell), explode('|', $trimmed));
    }

    /**
     * @param list<string>       $headers
     * @param list<list<string>> $rows
     */
    private static function renderTable(array $headers, array $rows): string
    {
        $th = implode('', array_map(
            static fn (string $h): string => '<th scope="col">' . self::formatInline($h) . '</th>',
            $headers
        ));

        $trList = [];
        foreach ($rows as $row) {
            $cells = implode('', array_map(
                static fn (string $c): string => '<td>' . self::formatInline($c) . '</td>',
                $row
            ));
            $trList[] = '<tr>' . $cells . '</tr>';
        }

        return '<div class="overflow-x-auto rounded-card border border-neutral-200" tabindex="0" role="region" aria-label="Tabela">'
            . '<table class="w-full text-left text-small">'
            . '<thead class="bg-primary-50 text-primary-900"><tr>' . $th . '</tr></thead>'
            . '<tbody class="divide-y divide-neutral-200 bg-white">' . implode('', $trList) . '</tbody>'
            . '</table></div>';
    }

    private static function slugify(string $text): string
    {
        $map = [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n',
        ];
        $lower = strtr(mb_strtolower($text), $map);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $lower) ?? $lower;

        return trim($slug, '-');
    }
}
