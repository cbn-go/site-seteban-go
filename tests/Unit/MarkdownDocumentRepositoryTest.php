<?php

declare(strict_types=1);

namespace Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Seteban\Content\MarkdownDocumentRepository;

final class MarkdownDocumentRepositoryTest extends TestCase
{
    private MarkdownDocumentRepository $repo;

    protected function setUp(): void
    {
        $this->repo = new MarkdownDocumentRepository(dirname(__DIR__, 2));
    }

    public function testLoadsMarkdownFrontMatterSectionsAndSafeHtml(): void
    {
        $doc = $this->repo->load('institucional/historia.md');

        self::assertSame('Nossa história', $doc['meta']['title']);
        self::assertSame('/o-seminario/historia', $doc['meta']['slug']);
        self::assertStringContainsString('<h2>As raízes</h2>', $doc['html']);
        self::assertStringContainsString('<strong>Pr. Marcelino Cardoso</strong>', $doc['html']);
        self::assertStringContainsString('<table', $doc['html']);
        self::assertArrayHasKey('as-raizes', $doc['sections']);
        self::assertArrayHasKey('linha-do-tempo', $doc['sections']);
    }

    public function testBlocksPathTraversal(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->repo->load('../composer.json');
    }

    public function testEscapesRawHtmlAndNeutralizesUnsafeLinkSchemes(): void
    {
        $markdown = <<<'MD'
## Seção teste

Parágrafo com **negrito** e <script>alert("xss")</script>.

> Uma citação bíblica.

- Item A
- Item B

1. Primeiro
2. Segundo

- [Site externo](https://cbn.org.br/downloads/)
- [Link interno](/o-seminario/unidades)
- [Perigoso](javascript:alert(1))

| Col A | Col B |
| --- | --- |
| Val 1 | Val 2 |
MD;

        $html = MarkdownDocumentRepository::toSafeHtml($markdown);

        self::assertStringContainsString('<h2>Seção teste</h2>', $html);
        self::assertStringContainsString('<strong>negrito</strong>', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringContainsString('<blockquote>', $html);
        self::assertStringContainsString('<ul>', $html);
        self::assertStringContainsString('<ol>', $html);
        self::assertStringContainsString('href="https://cbn.org.br/downloads/" target="_blank" rel="noopener noreferrer"', $html);
        self::assertStringContainsString('href="/o-seminario/unidades"', $html);
        self::assertStringNotContainsString('javascript:', $html);
        self::assertStringContainsString('<th scope="col">Col A</th>', $html);
        self::assertStringContainsString('<td>Val 1</td>', $html);
    }
}
