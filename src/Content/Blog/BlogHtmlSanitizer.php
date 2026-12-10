<?php

declare(strict_types=1);

namespace Seteban\Content\Blog;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Sanitiza de novo o corpo das postagens do blog (#36), como defesa em
 * profundidade: o painel já limpa o HTML ao salvar (`SetebanBlogHtmlSanitizer`),
 * e o site aplica a mesma lista de tags e atributos antes de exibir.
 *
 * Tags fora da lista são desembrulhadas (o texto fica); `script`, `style`,
 * `iframe` que não seja do YouTube e afins são removidos com o conteúdo.
 */
final class BlogHtmlSanitizer
{
    /** Tags permitidas e seus atributos. */
    private const ALLOWED = [
        'p' => ['class'], 'br' => [], 'hr' => [],
        'h2' => ['class'], 'h3' => ['class'], 'h4' => ['class'],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'del' => [],
        'sub' => [], 'sup' => [], 'small' => [], 'mark' => [], 'code' => [], 'pre' => [],
        'ul' => [], 'ol' => ['start'], 'li' => [],
        'blockquote' => ['cite'], 'figure' => ['class'], 'figcaption' => ['class'],
        'a' => ['href', 'title', 'target', 'class'],
        'img' => ['src', 'alt', 'title', 'class', 'width', 'height'],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['scope'], 'td' => [],
        'div' => ['class'], 'span' => ['class'],
        'iframe' => ['src', 'title', 'width', 'height'],
    ];

    /** Removidas junto com todo o conteúdo. */
    private const DROP = ['script', 'style', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'template', 'noscript', 'link', 'meta', 'base', 'frame', 'frameset'];

    private const LINK_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    private const YOUTUBE_EMBED = '#^https://www\.(youtube\.com|youtube-nocookie\.com)/embed/[A-Za-z0-9_-]{6,20}(\?[A-Za-z0-9_=&;.-]*)?$#';

    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="UTF-8"?><!DOCTYPE html><html><body><div id="seteban-root">' . $html . '</div></body></html>',
            LIBXML_NONET | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('seteban-root');
        if ($root === null) {
            return '';
        }

        $this->cleanChildren($root);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    private function cleanChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node instanceof DOMElement) {
                $this->cleanElement($node);
            } elseif ($node->nodeType === XML_COMMENT_NODE || $node->nodeType === XML_PI_NODE || $node->nodeType === XML_CDATA_SECTION_NODE) {
                $parent->removeChild($node);
            }
        }
    }

    private function cleanElement(DOMElement $el): void
    {
        $tag = strtolower($el->tagName);

        if (in_array($tag, self::DROP, true)) {
            $el->parentNode?->removeChild($el);

            return;
        }

        // O título da página já é o <h1>; o corpo começa em <h2>.
        if ($tag === 'h1') {
            $el = $this->rename($el, 'h2');
            $tag = 'h2';
        }

        if (!array_key_exists($tag, self::ALLOWED)) {
            $this->cleanChildren($el);
            $this->unwrap($el);

            return;
        }

        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->nodeName);
            if (!in_array($name, self::ALLOWED[$tag], true)) {
                $el->removeAttribute($attr->nodeName);
            }
        }

        if ($tag === 'iframe') {
            $src = trim($el->getAttribute('src'));
            if (preg_match(self::YOUTUBE_EMBED, $src) !== 1) {
                $el->parentNode?->removeChild($el);

                return;
            }
            $el->setAttribute('loading', 'lazy');
            $el->setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
            $el->setAttribute('allow', 'accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture');
            $el->setAttribute('allowfullscreen', '');
            if ($el->getAttribute('title') === '') {
                $el->setAttribute('title', 'Vídeo do YouTube');
            }
            while ($el->firstChild !== null) {
                $el->removeChild($el->firstChild);
            }

            return;
        }

        if ($tag === 'a') {
            if ($el->hasAttribute('href') && !$this->safeUrl($el->getAttribute('href'), self::LINK_SCHEMES)) {
                $el->removeAttribute('href');
            }
            $el->setAttribute('rel', 'noopener noreferrer');
            if ($el->hasAttribute('target') && $el->getAttribute('target') !== '_blank') {
                $el->removeAttribute('target');
            }
        }

        if ($tag === 'img') {
            if (!$this->safeUrl($el->getAttribute('src'), ['http', 'https'])) {
                $el->parentNode?->removeChild($el);

                return;
            }
            if (!$el->hasAttribute('alt')) {
                $el->setAttribute('alt', '');
            }
            $el->setAttribute('loading', 'lazy');
            $el->setAttribute('decoding', 'async');
        }

        foreach (['width', 'height', 'start'] as $numeric) {
            if ($el->hasAttribute($numeric) && preg_match('/^\d{1,4}$/', $el->getAttribute($numeric)) !== 1) {
                $el->removeAttribute($numeric);
            }
        }

        $this->cleanChildren($el);
    }

    /** @param list<string> $schemes */
    private function safeUrl(string $url, array $schemes): bool
    {
        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($url === '') {
            return false;
        }
        // Remove caracteres de controle e espaços que navegadores ignoram ("java\nscript:").
        $compact = (string) preg_replace('/[\x00-\x20\x7F]+/', '', $url);
        if (preg_match('/^([a-zA-Z][a-zA-Z0-9+.-]*):/', $compact, $m) === 1) {
            return in_array(strtolower($m[1]), $schemes, true);
        }

        // Relativo ao site (/blog/..., #ancora); "//host" conta como externo e é aceito só via http(s).
        return !str_starts_with($compact, '//');
    }

    private function rename(DOMElement $el, string $tag): DOMElement
    {
        $new = $el->ownerDocument->createElement($tag);
        foreach (iterator_to_array($el->attributes) as $attr) {
            $new->setAttribute($attr->nodeName, $attr->nodeValue ?? '');
        }
        while ($el->firstChild !== null) {
            $new->appendChild($el->firstChild);
        }
        $el->parentNode?->replaceChild($new, $el);

        return $new;
    }

    private function unwrap(DOMElement $el): void
    {
        $parent = $el->parentNode;
        if ($parent === null) {
            return;
        }
        while ($el->firstChild !== null) {
            $parent->insertBefore($el->firstChild, $el);
        }
        $parent->removeChild($el);
    }
}
