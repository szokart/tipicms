<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tipi\Admin\AiContentCreator;

final class AiContentCreatorTest extends TestCase
{
    public function testPlainEditorContentEscapesGeneratedHtml(): void
    {
        self::assertSame(
            '<h2>Wstęp</h2>' . "\n" . '<p>Tekst &lt;script&gt;alert(1)&lt;/script&gt;</p>',
            AiContentCreator::htmlFromText("# Wstęp\n\nTekst <script>alert(1)</script>")
        );
    }

    public function testBuilderCreatesEditableHeadingAndTextBlocks(): void
    {
        $document = AiContentCreator::builderDocument("## Oferta\n\nPierwszy akapit.");
        $blocks = $document['rows'][0]['columns'][0]['blocks'];

        self::assertSame('heading', $blocks[0]['type']);
        self::assertSame('h2', $blocks[0]['level']);
        self::assertSame('Oferta', $blocks[0]['text']);
        self::assertSame('text', $blocks[1]['type']);
        self::assertSame('<p>Pierwszy akapit.</p>', $blocks[1]['content']);
    }

    public function testHtmlInTitleIsRejectedBeforeSaving(): void
    {
        $this->expectException(RuntimeException::class);
        (new AiContentCreator())->create('post', '<script>alert(1)</script>', 'Treść');
    }
}
