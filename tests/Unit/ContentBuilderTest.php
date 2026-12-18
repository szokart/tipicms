<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Core\ContentBuilder\ColorContrast;
use Tipi\Core\ContentBuilder\AccessibilityValidator;
use Tipi\Core\ContentBuilder\Document;
use Tipi\Core\ContentBuilder\Renderer;
use Tipi\Core\ContentBuilder\Sanitizer;
use Tipi\Core\ContentBuilder\MediaLibrary;
use Tipi\Core\ContentBuilder\PreviewPage;
use Tipi\Core\ContentBuilder\BlockRegistry;
use Tipi\Core\ContentBuilder\WidgetRegistry;

final class ContentBuilderTest extends TestCase
{
    public function testInvalidDocumentFallsBackToEmptySchema(): void
    {
        self::assertSame(['schema_version' => 1, 'rows' => []], Document::fromJson('{invalid'));
    }

    public function testDocumentNormalizesWidthsAndKnownBlocks(): void
    {
        $document = Document::normalize([
            'rows' => [[
                'columns' => [[
                    'width' => 99,
                    'blocks' => [
                        ['type' => 'text', 'content' => '<p>Tekst</p>'],
                        ['type' => 'unknown', 'content' => 'ignored'],
                    ],
                ]],
            ]],
        ]);

        self::assertSame(12, $document['rows'][0]['columns'][0]['width']);
        self::assertCount(1, $document['rows'][0]['columns'][0]['blocks']);
    }

    public function testBlockRegistryExposesTextAndImageContracts(): void
    {
        $schemas = BlockRegistry::defaults()->editorSchemas();

        self::assertArrayHasKey('text', $schemas);
        self::assertArrayHasKey('image', $schemas);
        self::assertArrayHasKey('widget', $schemas);
        self::assertArrayHasKey('heading', $schemas);
        self::assertArrayHasKey('button', $schemas);
        self::assertArrayHasKey('spacer', $schemas);
        self::assertArrayHasKey('embed', $schemas);
        self::assertArrayHasKey('download', $schemas);
        self::assertArrayHasKey('faq', $schemas);
        self::assertSame('wysiwyg', $schemas['text']['fields'][0]['type']);
        self::assertSame('media', $schemas['image']['fields'][0]['type']);
        self::assertSame('decorative', $schemas['image']['fields'][2]['name']);
        self::assertSame('checkbox', $schemas['image']['fields'][2]['type']);
        self::assertSame('widget', $schemas['widget']['fields'][0]['type']);
    }

    public function testHeadingBlockRendersControlledLevelAndAnchor(): void
    {
        $html = Renderer::render([
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'heading',
                        'text' => 'Nasza <oferta>',
                        'level' => 'h5',
                        'align' => 'center',
                        'anchor' => 'Nasza Oferta!',
                    ]],
                ]],
            ]],
        ]);

        self::assertStringContainsString('<h2', $html);
        self::assertStringContainsString('id="nasza-oferta"', $html);
        self::assertStringContainsString('text-align:center', $html);
        self::assertStringContainsString('Nasza &lt;oferta&gt;', $html);
        self::assertStringNotContainsString('<h5', $html);
    }

    public function testButtonBlockRendersSafeLinkAndRejectsUnsafeUrl(): void
    {
        $safe = Renderer::render([
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'button',
                        'label' => 'Zapytaj o wycenę',
                        'url' => '/kontakt',
                        'style' => 'primary',
                        'size' => 'lg',
                        'new_tab' => true,
                    ]],
                ]],
            ]],
        ]);

        self::assertStringContainsString('href="/kontakt"', $safe);
        self::assertStringContainsString('btn btn-primary', $safe);
        self::assertStringContainsString('btn-lg', $safe);
        self::assertStringContainsString('rel="noopener noreferrer"', $safe);

        $unsafe = Renderer::render([
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'button',
                        'label' => 'Klik',
                        'url' => 'javascript:alert(1)',
                    ]],
                ]],
            ]],
        ]);

        self::assertStringNotContainsString('javascript:', $unsafe);
        self::assertStringNotContainsString('<a', $unsafe);
    }

    public function testSpacerBlockRendersControlledHeight(): void
    {
        $html = Renderer::render([
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [['type' => 'spacer', 'size' => 'xl']],
                ]],
            ]],
        ]);

        self::assertStringContainsString('tipi-builder-spacer', $html);
        self::assertStringContainsString('height:96px', $html);
    }

    public function testEmbedBlockAllowsKnownProvidersAndRejectsOthers(): void
    {
        $youtube = Renderer::render([
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'embed',
                        'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                        'title' => 'Film',
                        'ratio' => '16:9',
                    ]],
                ]],
            ]],
        ]);

        self::assertStringContainsString('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $youtube);
        self::assertStringContainsString('<iframe', $youtube);

        $blocked = Renderer::render([
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'embed',
                        'url' => 'https://evil.example.com/video/123',
                    ]],
                ]],
            ]],
        ]);

        self::assertStringNotContainsString('<iframe', $blocked);
        self::assertStringNotContainsString('evil.example.com', $blocked);
    }

    public function testEmbedBlockRendersAccessibilitySupplements(): void
    {
        $html = Renderer::render([
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'embed',
                        'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                        'title' => 'Film instruktażowy',
                        'captions_url' => '/files/napisy.vtt',
                        'transcript' => "Witamy w filmie.\nDruga linia.",
                        'audio_description_url' => '/files/wideo-ad.mp4',
                    ]],
                ]],
            ]],
        ]);

        self::assertStringContainsString('tipi-embed-accessibility', $html);
        self::assertStringContainsString('tipi-embed-captions', $html);
        self::assertStringContainsString('Transkrypcja wideo', $html);
        self::assertStringContainsString('Wersja z audiodeskrypcją', $html);
        self::assertStringContainsString('Druga linia.', $html);
    }

    public function testDownloadBlockRendersMetadataAndHtmlAlternative(): void
    {
        $html = Renderer::render([
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'download',
                        'label' => 'Regulamin serwisu',
                        'url' => '/files/regulamin.pdf',
                        'file_format' => 'PDF',
                        'file_size' => '2,4 MB',
                        'language' => 'pl',
                        'html_alternative_url' => '/regulamin',
                    ]],
                ]],
            ]],
        ]);

        self::assertStringContainsString('tipi-link-download', $html);
        self::assertStringContainsString('Regulamin serwisu', $html);
        self::assertStringContainsString('PDF, 2,4 MB, język: pl', $html);
        self::assertStringContainsString('tipi-link-html-alternative', $html);
        self::assertStringContainsString('Wersja HTML dokumentu', $html);
    }

    public function testFaqBlockRendersAccessibleAccordionAndSkipsEmptyItems(): void
    {
        $html = Renderer::render([
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'faq',
                        'title' => 'Pytania',
                        'items' => [
                            ['question' => 'Ile trwa wdrożenie?', 'answer' => "Zwykle 2 tygodnie.\nDetale ustalamy indywidualnie."],
                            ['question' => '', 'answer' => ''],
                        ],
                    ]],
                ]],
            ]],
        ]);

        self::assertStringContainsString('<details class="tipi-faq-item">', $html);
        self::assertStringContainsString('<summary class="tipi-faq-question">Ile trwa wdrożenie?</summary>', $html);
        self::assertStringContainsString('Zwykle 2 tygodnie.<br>', $html);
        self::assertSame(1, substr_count($html, '<details'));
    }

    public function testWidgetBlockNormalizesAndRendersRegisteredWidget(): void
    {
        $document = Document::normalize([
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'widget',
                        'tag' => 'recent_posts',
                        'params' => ['items' => '2', 'bad-param' => 'ignored'],
                    ]],
                ]],
            ]],
        ]);

        self::assertSame('widget', $document['rows'][0]['columns'][0]['blocks'][0]['type']);
        self::assertSame('recent_posts', $document['rows'][0]['columns'][0]['blocks'][0]['tag']);
        self::assertSame(['items' => '2'], $document['rows'][0]['columns'][0]['blocks'][0]['params']);

        $html = Renderer::render($document);

        self::assertStringContainsString('data-tipi-widget="recent_posts"', $html);
        self::assertStringContainsString('data-tipi-shortcode="{{recent_posts items=&quot;2&quot; section=&quot;0&quot;}}"', $html);
    }

    public function testWidgetShortcodeRendersKnownTagsAndLeavesUnknownTags(): void
    {
        $html = WidgetRegistry::renderShortcodes('<p>{{recent_posts items="1"}} {{unknown_widget}}</p>');

        self::assertStringContainsString('data-tipi-widget="recent_posts"', $html);
        self::assertStringContainsString('{{unknown_widget}}', $html);
    }

    public function testDocumentNormalizesImageAndLayoutSettings(): void
    {
        $document = Document::normalize([
            'rows' => [[
                'settings' => [
                    'container' => 'container-fluid',
                    'spacing' => 'md',
                    'align' => 'center',
                    'anchor' => 'Sekcja Start!',
                    'background_color' => '#aabbcc',
                    'background_image' => '/media/content/background.jpg',
                    'background_size' => 'contain',
                    'background_position' => 'top',
                    'theme_class' => 'tipi-section-accent',
                    'hidden' => ['xs', 'lg', 'invalid'],
                ],
                'columns' => [[
                    'width' => 12,
                    'settings' => [
                        'vertical_align' => 'end',
                        'mobile_order' => 3,
                        'theme_class' => 'tipi-content-narrow',
                        'hidden' => ['sm'],
                    ],
                    'blocks' => [[
                        'type' => 'image',
                        'src' => '/media/content/test.jpg',
                        'size' => 'medium',
                        'ratio' => '16:9',
                        'fit' => 'contain',
                    ]],
                ]],
            ]],
        ]);

        self::assertSame('sekcja-start', $document['rows'][0]['settings']['anchor']);
        self::assertSame('#aabbcc', $document['rows'][0]['settings']['background_color']);
        self::assertSame(['xs', 'lg'], $document['rows'][0]['settings']['hidden']);
        self::assertSame('tipi-section-accent', $document['rows'][0]['settings']['theme_class']);
        self::assertSame('end', $document['rows'][0]['columns'][0]['settings']['vertical_align']);
        self::assertSame(['sm'], $document['rows'][0]['columns'][0]['settings']['hidden']);
        self::assertSame('medium', $document['rows'][0]['columns'][0]['blocks'][0]['size']);
        self::assertSame('16:9', $document['rows'][0]['columns'][0]['blocks'][0]['ratio']);
        self::assertFalse($document['rows'][0]['columns'][0]['blocks'][0]['decorative']);
        self::assertSame('', $document['rows'][0]['columns'][0]['blocks'][0]['alt']);
    }

    public function testColumnsNeverExceedTwelveUnits(): void
    {
        $document = Document::normalize([
            'rows' => [[
                'columns' => [
                    ['width' => 8, 'blocks' => []],
                    ['width' => 8, 'blocks' => []],
                    ['width' => 4, 'blocks' => []],
                ],
            ]],
        ]);

        self::assertSame([8, 4], array_column($document['rows'][0]['columns'], 'width'));
    }

    public function testDocumentNormalizesResponsiveWidths(): void
    {
        $document = Document::normalize([
            'rows' => [[
                'columns' => [
                    ['width' => 6, 'widths' => ['xs' => 8, 'sm' => 6], 'blocks' => []],
                    ['width' => 6, 'widths' => ['xs' => 8, 'sm' => 6, 'xxl' => 99], 'blocks' => []],
                ],
            ]],
        ]);

        self::assertSame(8, $document['rows'][0]['columns'][0]['widths']['xs']);
        self::assertSame(4, $document['rows'][0]['columns'][1]['widths']['xs']);
        self::assertSame(6, $document['rows'][0]['columns'][1]['widths']['sm']);
        self::assertArrayNotHasKey('xxl', $document['rows'][0]['columns'][1]['widths']);
    }

    public function testRendererBuildsBootstrapGrid(): void
    {
        $html = Renderer::render([
            'rows' => [[
                'columns' => [
                    ['width' => 8, 'blocks' => [['type' => 'text', 'content' => '<p>A</p>']]],
                    ['width' => 4, 'blocks' => [['type' => 'text', 'content' => '<p>B</p>']]],
                ],
            ]],
        ]);

        self::assertStringContainsString('col-md-8', $html);
        self::assertStringContainsString('col-md-4', $html);
        self::assertStringContainsString('<p>A</p>', $html);
    }

    public function testRendererBuildsResponsiveBootstrapGrid(): void
    {
        $html = Renderer::render([
            'rows' => [[
                'columns' => [[
                    'width' => 6,
                    'widths' => ['xs' => 12, 'sm' => 6, 'lg' => 4],
                    'blocks' => [['type' => 'text', 'content' => '<p>A</p>']],
                ]],
            ]],
        ]);

        self::assertStringContainsString('col-xs-12', $html);
        self::assertStringContainsString('col-sm-6', $html);
        self::assertStringContainsString('col-md-6', $html);
        self::assertStringContainsString('col-lg-4', $html);
    }

    public function testRendererBuildsBootstrapFiveResponsiveGrid(): void
    {
        $html = Renderer::render([
            'rows' => [[
                'columns' => [[
                    'width' => 6,
                    'widths' => ['xs' => 12, 'sm' => 6, 'xl' => 4, 'xxl' => 3],
                    'blocks' => [['type' => 'image', 'src' => '/media/content/test.jpg', 'alt' => 'Opis']],
                ]],
            ]],
        ], 'bootstrap_5');

        self::assertStringContainsString('col-12', $html);
        self::assertStringContainsString('col-sm-6', $html);
        self::assertStringContainsString('col-xl-4', $html);
        self::assertStringContainsString('col-xxl-3', $html);
        self::assertStringContainsString('class="img-fluid"', $html);
    }

    public function testSanitizerRemovesExecutableMarkup(): void
    {
        $html = Sanitizer::html('<p onclick="alert(1)">OK</p><script>alert(2)</script><a href="javascript:alert(3)">X</a>');

        self::assertStringNotContainsString('onclick', $html);
        self::assertStringNotContainsString('script', $html);
        self::assertStringNotContainsString('javascript:', $html);
        self::assertStringContainsString('<p>OK</p>', $html);
    }

    public function testUnsafeImageUrlIsNotRendered(): void
    {
        $html = Renderer::render([
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [['type' => 'image', 'src' => 'data:image/svg+xml,unsafe', 'alt' => 'x']],
                ]],
            ]],
        ]);

        self::assertStringNotContainsString('<img', $html);
    }

    public function testSafeImageBlockIsRenderedWithAltAndCaption(): void
    {
        $html = Renderer::render([
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'image',
                        'src' => '/media/content/test.jpg',
                        'alt' => 'Opis',
                        'caption' => 'Podpis',
                    ]],
                ]],
            ]],
        ]);

        self::assertStringContainsString('src="/media/content/test.jpg"', $html);
        self::assertStringContainsString('alt="Opis"', $html);
        self::assertStringContainsString('<figcaption>Podpis</figcaption>', $html);
    }

    public function testSafeImageBlockCanBeLinked(): void
    {
        $html = Renderer::render([
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'image',
                        'src' => '/media/content/test.jpg',
                        'alt' => 'Opis',
                        'link' => '/kontakt',
                    ]],
                ]],
            ]],
        ]);

        self::assertStringContainsString('<a href="/kontakt"><img', $html);
    }

    public function testRendererUsesControlledLayoutAndImageSettings(): void
    {
        $html = Renderer::render([
            'rows' => [[
                'settings' => [
                    'container' => 'container',
                    'spacing' => 'md',
                    'align' => 'center',
                    'anchor' => 'oferta',
                    'background_color' => '#112233',
                    'background_image' => '/media/content/background.jpg',
                    'background_size' => 'cover',
                    'background_position' => 'bottom',
                    'theme_class' => 'tipi-section-muted',
                    'hidden' => ['xs'],
                ],
                'columns' => [[
                    'width' => 12,
                    'settings' => [
                        'vertical_align' => 'end',
                        'mobile_order' => 2,
                        'theme_class' => 'tipi-content-narrow',
                        'hidden' => ['md'],
                    ],
                    'blocks' => [[
                        'type' => 'image',
                        'src' => '/media/content/test.jpg',
                        'size' => 'small',
                        'ratio' => '1:1',
                        'fit' => 'cover',
                    ]],
                ]],
            ]],
        ], 'bootstrap_5');

        self::assertStringContainsString('<div class="container">', $html);
        self::assertStringContainsString('id="oferta"', $html);
        self::assertStringContainsString('background-color:#112233', $html);
        self::assertStringContainsString('background-image:url(&quot;/media/content/background.jpg&quot;)', $html);
        self::assertStringContainsString('tipi-section-muted', $html);
        self::assertStringContainsString('tipi-hide-xs', $html);
        self::assertStringContainsString('tipi-hide-md', $html);
        self::assertStringContainsString('align-self:flex-end', $html);
        self::assertStringContainsString('tipi-image-size-small', $html);
        self::assertStringContainsString('.tipi-content-builder .tipi-image-size-small{max-width:480px}', $html);
        self::assertStringContainsString('aspect-ratio:1/1', $html);
    }

    public function testUnsafeImageLinkIsNotRendered(): void
    {
        $html = Renderer::render([
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'image',
                        'src' => '/media/content/test.jpg',
                        'alt' => 'Opis',
                        'link' => 'javascript:alert(1)',
                    ]],
                ]],
            ]],
        ]);

        self::assertStringNotContainsString('javascript:', $html);
        self::assertStringNotContainsString('<a href=', $html);
        self::assertStringContainsString('<img', $html);
    }

    public function testMediaLibraryFiltersGeneratedVariantsAndSearchesByName(): void
    {
        $root = sys_get_temp_dir() . '/tipicms-media-' . bin2hex(random_bytes(5));
        $directory = $root . '/media/content/2026/06';
        mkdir($directory, 0775, true);
        file_put_contents($directory . '/sample.jpg', 'source');
        file_put_contents($directory . '/sample.webp', 'generated');
        file_put_contents($directory . '/other.png', 'other');

        try {
            $result = (new MediaLibrary($root))->list('sample');
            self::assertSame(1, $result['total']);
            self::assertSame('sample.jpg', $result['items'][0]['name']);
        } finally {
            unlink($directory . '/sample.jpg');
            unlink($directory . '/sample.webp');
            unlink($directory . '/other.png');
            rmdir($directory);
            rmdir(dirname($directory));
            rmdir(dirname($directory, 2));
            rmdir(dirname($directory, 3));
            rmdir($root);
        }
    }

    public function testMediaLibraryFiltersTypeAndDate(): void
    {
        $root = sys_get_temp_dir() . '/tipicms-media-filter-' . bin2hex(random_bytes(5));
        $directory = $root . '/media/content/2026/06';
        mkdir($directory, 0775, true);
        file_put_contents($directory . '/fresh.png', 'png');
        file_put_contents($directory . '/old.jpg', 'jpg');
        touch($directory . '/old.jpg', time() - 2678400);

        try {
            $result = (new MediaLibrary($root))->list('', 1, 24, 'png', 'week');
            self::assertSame(1, $result['total']);
            self::assertSame('fresh.png', $result['items'][0]['name']);
        } finally {
            unlink($directory . '/fresh.png');
            unlink($directory . '/old.jpg');
            rmdir($directory);
            rmdir(dirname($directory));
            rmdir(dirname($directory, 2));
            rmdir(dirname($directory, 3));
            rmdir($root);
        }
    }

    // Osobny proces: inne testy laduja klase Db, a ten test dziala bez bazy.
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testMediaLibraryDeletesOnlyContentFileAndGeneratedVariants(): void
    {
        $root = sys_get_temp_dir() . '/tipicms-media-delete-' . bin2hex(random_bytes(5));
        $directory = $root . '/media/content/2026/06';
        mkdir($directory, 0775, true);
        file_put_contents($directory . '/unused.jpg', 'jpg');
        file_put_contents($directory . '/unused.webp', 'webp');

        try {
            $result = (new MediaLibrary($root))->delete('/media/content/2026/06/unused.jpg');
            self::assertTrue($result['deleted']);
            self::assertFileDoesNotExist($directory . '/unused.jpg');
            self::assertFileDoesNotExist($directory . '/unused.webp');
        } finally {
            if (is_file($directory . '/unused.jpg')) {
                unlink($directory . '/unused.jpg');
            }
            if (is_file($directory . '/unused.webp')) {
                unlink($directory . '/unused.webp');
            }
            rmdir($directory);
            rmdir(dirname($directory));
            rmdir(dirname($directory, 2));
            rmdir(dirname($directory, 3));
            rmdir($root);
        }
    }

    public function testPreviewPageUsesRendererAndRejectsUnsafeStylesheetUrl(): void
    {
        $html = PreviewPage::render([
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [['type' => 'text', 'content' => '<p onclick="bad()">Podglad</p>']],
                ]],
            ]],
        ], ['/design/tipi/css/main.css', 'javascript:alert(1)']);

        self::assertStringContainsString('<!doctype html>', $html);
        self::assertStringContainsString('/design/tipi/css/main.css', $html);
        self::assertStringNotContainsString('javascript:', $html);
        self::assertStringNotContainsString('onclick', $html);
        self::assertStringContainsString('<p>Podglad</p>', $html);
    }

    public function testPreviewPageCanUseBootstrapFiveProfile(): void
    {
        $html = PreviewPage::render([
            'rows' => [[
                'columns' => [[
                    'width' => 6,
                    'widths' => ['xs' => 12, 'xxl' => 3],
                    'blocks' => [['type' => 'text', 'content' => '<p>Bootstrap 5</p>']],
                ]],
            ]],
        ], [], 'bootstrap_5');

        self::assertStringContainsString('col-12', $html);
        self::assertStringContainsString('col-xxl-3', $html);
    }

    public function testBootstrapFiveColumnsCanStackOnMobile(): void
    {
        $html = Renderer::render([
            'rows' => [[
                'columns' => [[
                    'width' => 6,
                    'widths' => ['xs' => 12, 'sm' => 12, 'md' => 6],
                    'blocks' => [['type' => 'text', 'content' => '<p>Pierwsza</p>']],
                ], [
                    'width' => 6,
                    'widths' => ['xs' => 12, 'sm' => 12, 'md' => 6],
                    'blocks' => [['type' => 'text', 'content' => '<p>Druga</p>']],
                ]],
            ]],
        ], 'bootstrap_5');

        self::assertSame(2, substr_count($html, 'col-12'));
        self::assertSame(2, substr_count($html, 'col-sm-12'));
        self::assertSame(2, substr_count($html, 'col-md-6'));
    }

    public function testNormalizationPreservesTwoFullWidthColumns(): void
    {
        $document = Document::normalize(['rows' => [[
            'columns' => [[
                'width' => 12,
                'widths' => ['xs' => 12, 'sm' => 12, 'md' => 12],
                'blocks' => [],
            ], [
                'width' => 12,
                'widths' => ['xs' => 12, 'sm' => 12, 'md' => 12],
                'blocks' => [],
            ]],
        ]]]);

        self::assertCount(2, $document['rows'][0]['columns']);
        self::assertSame(12, $document['rows'][0]['columns'][0]['width']);
        self::assertSame(12, $document['rows'][0]['columns'][1]['width']);
    }

    public function testDecorativeImageClearsAltAndRendersPresentationRole(): void
    {
        $document = Document::normalize([
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'image',
                        'src' => '/media/content/decor.jpg',
                        'alt' => 'Nie powinien zostać zapisany',
                        'decorative' => true,
                    ]],
                ]],
            ]],
        ]);

        self::assertTrue($document['rows'][0]['columns'][0]['blocks'][0]['decorative']);
        self::assertSame('', $document['rows'][0]['columns'][0]['blocks'][0]['alt']);

        $html = Renderer::render($document);
        self::assertStringContainsString('alt=""', $html);
        self::assertStringContainsString('role="presentation"', $html);
    }

    public function testAccessibilityValidatorBlocksImageWithoutAltDecision(): void
    {
        $document = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'image',
                        'src' => '/media/content/test.jpg',
                        'alt' => '',
                        'decorative' => false,
                    ]],
                ]],
            ]],
        ];

        $errors = AccessibilityValidator::blockingErrors($document);
        self::assertCount(1, $errors);
        self::assertSame('image.alt_missing', $errors[0]['code']);
        self::assertSame('error', $errors[0]['severity']);
        self::assertSame(['1.1.1'], $errors[0]['wcag']);
        self::assertSame('rows[0].columns[0].blocks[0]', $errors[0]['path']);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Obraz wymaga tekstu alternatywnego albo oznaczenia jako dekoracyjny.');
        AccessibilityValidator::assertPublishable($document);
    }

    public function testAccessibilityValidatorAcceptsAltOrDecorative(): void
    {
        $withAlt = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'image',
                        'src' => '/media/content/test.jpg',
                        'alt' => 'Budynek siedziby',
                    ]],
                ]],
            ]],
        ];
        $decorative = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'image',
                        'src' => '/media/content/decor.jpg',
                        'decorative' => '1',
                        'alt' => 'ignored',
                    ]],
                ]],
            ]],
        ];
        $emptySrc = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'image',
                        'src' => '',
                        'alt' => '',
                    ]],
                ]],
            ]],
        ];

        self::assertSame([], AccessibilityValidator::blockingErrors($withAlt));
        self::assertSame([], AccessibilityValidator::blockingErrors($decorative));
        self::assertSame([], AccessibilityValidator::blockingErrors($emptySrc));
    }

    public function testAccessibilityValidatorWarnsOnHeadingLevelSkip(): void
    {
        $document = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [
                        ['type' => 'heading', 'text' => 'Sekcja', 'level' => 'h2'],
                        ['type' => 'heading', 'text' => 'Podsekcja', 'level' => 'h4'],
                    ],
                ]],
            ]],
        ];

        $issues = AccessibilityValidator::validate($document);
        self::assertCount(1, $issues);
        self::assertSame('heading.level_skip', $issues[0]['code']);
        self::assertSame('warning', $issues[0]['severity']);
        self::assertSame(['1.3.1', '2.4.6'], $issues[0]['wcag']);
        self::assertSame('rows[0].columns[0].blocks[1]', $issues[0]['path']);
        self::assertSame([], AccessibilityValidator::blockingErrors($document));
    }

    public function testAccessibilityValidatorWarnsWhenFirstHeadingSkipsH2(): void
    {
        $document = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [
                        ['type' => 'heading', 'text' => 'Od razu H3', 'level' => 'h3'],
                    ],
                ]],
            ]],
        ];

        $issues = AccessibilityValidator::validate($document);
        self::assertCount(1, $issues);
        self::assertSame('heading.missing_h2', $issues[0]['code']);
        self::assertSame('warning', $issues[0]['severity']);
    }

    public function testAccessibilityValidatorAcceptsValidHeadingOutline(): void
    {
        $document = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [
                        ['type' => 'heading', 'text' => 'Sekcja', 'level' => 'h2'],
                        ['type' => 'heading', 'text' => 'Podsekcja', 'level' => 'h3'],
                        ['type' => 'text', 'content' => '<h4>Szczegół</h4><p>Treść</p>'],
                        ['type' => 'heading', 'text' => 'Kolejna sekcja', 'level' => 'h2'],
                        ['type' => 'faq', 'title' => 'Pytania', 'items' => [
                            ['question' => 'Pytanie?', 'answer' => 'Odpowiedź'],
                        ]],
                    ],
                ]],
            ]],
        ];

        self::assertSame([], AccessibilityValidator::validate($document));
    }

    public function testAccessibilityValidatorIgnoresEmptyHeadingBlocks(): void
    {
        $document = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [
                        ['type' => 'heading', 'text' => '', 'level' => 'h4'],
                        ['type' => 'heading', 'text' => 'Sekcja', 'level' => 'h2'],
                    ],
                ]],
            ]],
        ];

        self::assertSame([], AccessibilityValidator::validate($document));
    }

    public function testAccessibilityValidatorWarnsOnEmptyButtonLabel(): void
    {
        $document = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'button',
                        'label' => '',
                        'url' => '/kontakt',
                    ]],
                ]],
            ]],
        ];

        $issues = AccessibilityValidator::validate($document);
        self::assertCount(1, $issues);
        self::assertSame('button.empty_label', $issues[0]['code']);
        self::assertSame('warning', $issues[0]['severity']);
        self::assertSame(['2.4.4', '4.1.2'], $issues[0]['wcag']);
        self::assertSame([], AccessibilityValidator::blockingErrors($document));
    }

    public function testAccessibilityValidatorWarnsOnGenericButtonLabel(): void
    {
        $document = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'button',
                        'label' => 'Kliknij tutaj',
                        'url' => '/oferta',
                    ]],
                ]],
            ]],
        ];

        $issues = AccessibilityValidator::validate($document);
        self::assertCount(1, $issues);
        self::assertSame('button.generic_label', $issues[0]['code']);
        self::assertSame('warning', $issues[0]['severity']);
        self::assertSame(['2.4.4'], $issues[0]['wcag']);
    }

    public function testAccessibilityValidatorWarnsOnHtmlLinkIssues(): void
    {
        $emptyText = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'text',
                        'content' => '<p>Sprawdź <a href="/oferta"></a> ofertę.</p>',
                    ]],
                ]],
            ]],
        ];
        $genericText = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'text',
                        'content' => '<p>Pełna oferta: <a href="/oferta">więcej</a>.</p>',
                    ]],
                ]],
            ]],
        ];

        $emptyIssues = AccessibilityValidator::validate($emptyText);
        self::assertSame('link.empty_text', $emptyIssues[0]['code']);
        self::assertSame('warning', $emptyIssues[0]['severity']);

        $genericIssues = AccessibilityValidator::validate($genericText);
        self::assertSame('link.generic_text', $genericIssues[0]['code']);
        self::assertSame('warning', $genericIssues[0]['severity']);
    }

    public function testAccessibilityValidatorWarnsOnImageLinkWithoutAccessibleName(): void
    {
        $document = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'image',
                        'src' => '/media/content/linked.jpg',
                        'alt' => '',
                        'decorative' => true,
                        'link' => '/kontakt',
                    ]],
                ]],
            ]],
        ];

        $issues = AccessibilityValidator::validate($document);
        $codes = array_column($issues, 'code');
        self::assertContains('link.image_without_name', $codes);
        self::assertSame([], AccessibilityValidator::blockingErrors($document));
    }

    public function testAccessibilityValidatorAcceptsDescriptiveLinksAndButtons(): void
    {
        $document = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [
                        [
                            'type' => 'button',
                            'label' => 'Zapytaj o wycenę',
                            'url' => '/kontakt',
                        ],
                        [
                            'type' => 'text',
                            'content' => '<p>Zobacz <a href="/oferta">naszą pełną ofertę usług</a>.</p>',
                        ],
                        [
                            'type' => 'image',
                            'src' => '/media/content/linked.jpg',
                            'alt' => 'Przejdź do formularza kontaktowego',
                            'link' => '/kontakt',
                        ],
                    ],
                ]],
            ]],
        ];

        self::assertSame([], AccessibilityValidator::validate($document));
    }

    public function testColorContrastCalculatesAaRatio(): void
    {
        self::assertTrue(ColorContrast::meetsAaText('#15233a', '#f6f8fa'));
        self::assertFalse(ColorContrast::meetsAaText('#15233a', '#777777'));
        self::assertGreaterThan(4.5, ColorContrast::contrastRatio('#15233a', '#ffffff') ?? 0.0);
        self::assertNull(ColorContrast::normalizeHex('invalid'));
    }

    public function testAccessibilityValidatorWarnsOnLowContrastSectionBackground(): void
    {
        $document = [
            'rows' => [[
                'settings' => ['background_color' => '#777777'],
                'columns' => [[
                    'width' => 12,
                    'blocks' => [
                        ['type' => 'text', 'content' => '<p>Treść sekcji</p>'],
                    ],
                ]],
            ]],
        ];

        $issues = AccessibilityValidator::validate($document);
        self::assertSame('section.contrast_low', $issues[0]['code']);
        self::assertSame('warning', $issues[0]['severity']);
        self::assertStringContainsString('Kolor tła sekcji', $issues[0]['message']);
        self::assertSame([], AccessibilityValidator::blockingErrors($document));
    }

    public function testAccessibilityValidatorAcceptsThemeSectionBackgrounds(): void
    {
        $document = [
            'rows' => [[
                'settings' => ['theme_class' => 'tipi-section-muted'],
                'columns' => [[
                    'width' => 12,
                    'blocks' => [
                        ['type' => 'text', 'content' => '<p>Treść sekcji</p>'],
                    ],
                ]],
            ]],
        ];

        self::assertSame([], AccessibilityValidator::validate($document));
    }

    public function testAccessibilityValidatorAcceptsColumnThemeBackground(): void
    {
        $document = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'settings' => ['theme_class' => 'tipi-section-accent'],
                    'blocks' => [
                        ['type' => 'text', 'content' => '<p>Treść kolumny</p>'],
                    ],
                ]],
            ]],
        ];

        self::assertSame([], AccessibilityValidator::validate($document));
    }

    public function testAccessibilityValidatorWarnsOnMobileOrderChangingVisualSequence(): void
    {
        $document = [
            'rows' => [[
                'columns' => [
                    [
                        'width' => 6,
                        'settings' => ['mobile_order' => 2],
                        'blocks' => [
                            ['type' => 'text', 'content' => '<p>Pierwsza kolumna</p>'],
                        ],
                    ],
                    [
                        'width' => 6,
                        'settings' => ['mobile_order' => 0],
                        'blocks' => [
                            ['type' => 'text', 'content' => '<p>Druga kolumna</p>'],
                        ],
                    ],
                ],
            ]],
        ];

        $issues = AccessibilityValidator::validate($document);
        self::assertSame('layout.mobile_order', $issues[0]['code']);
        self::assertSame('warning', $issues[0]['severity']);
        self::assertSame([], AccessibilityValidator::blockingErrors($document));
    }

    public function testAccessibilityValidatorAcceptsDefaultMobileOrder(): void
    {
        $document = [
            'rows' => [[
                'columns' => [
                    [
                        'width' => 6,
                        'blocks' => [
                            ['type' => 'text', 'content' => '<p>Pierwsza kolumna</p>'],
                        ],
                    ],
                    [
                        'width' => 6,
                        'blocks' => [
                            ['type' => 'text', 'content' => '<p>Druga kolumna</p>'],
                        ],
                    ],
                ],
            ]],
        ];

        self::assertSame([], AccessibilityValidator::validate($document));
    }

    public function testAccessibilityValidatorWarnsOnHiddenRowWithContent(): void
    {
        $document = [
            'rows' => [[
                'settings' => ['hidden' => ['xs', 'sm']],
                'columns' => [[
                    'width' => 12,
                    'blocks' => [
                        ['type' => 'text', 'content' => '<p>Treść sekcji</p>'],
                    ],
                ]],
            ]],
        ];

        $issues = AccessibilityValidator::validate($document);
        self::assertSame('layout.content_hidden', $issues[0]['code']);
        self::assertSame('warning', $issues[0]['severity']);
        self::assertStringContainsString('Sekcja jest ukryta', $issues[0]['message']);
        self::assertStringContainsString('Telefon <576', $issues[0]['message']);
    }

    public function testAccessibilityValidatorWarnsOnHiddenColumnWithContent(): void
    {
        $document = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'settings' => ['hidden' => ['md']],
                    'blocks' => [
                        ['type' => 'heading', 'text' => 'Nagłówek', 'level' => 'h2'],
                    ],
                ]],
            ]],
        ];

        $issues = AccessibilityValidator::validate($document);
        self::assertSame('layout.content_hidden', $issues[0]['code']);
        self::assertStringContainsString('Kolumna jest ukryta', $issues[0]['message']);
        self::assertStringContainsString('MD ≥768', $issues[0]['message']);
    }

    public function testAccessibilityValidatorIgnoresHiddenEmptyColumn(): void
    {
        $document = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'settings' => ['hidden' => ['xs']],
                    'blocks' => [
                        ['type' => 'spacer', 'size' => 'md'],
                    ],
                ]],
            ]],
        ];

        self::assertSame([], AccessibilityValidator::validate($document));
    }

    public function testAccessibilityValidatorWarnsOnEmbedWithoutCaptionsOrTranscript(): void
    {
        $document = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'embed',
                        'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                        'title' => 'Film',
                    ]],
                ]],
            ]],
        ];

        $issues = AccessibilityValidator::validate($document);
        $codes = array_column($issues, 'code');
        self::assertContains('embed.captions_or_transcript_missing', $codes);
        self::assertContains('embed.audio_description_missing', $codes);
        self::assertSame([], AccessibilityValidator::blockingErrors($document));
    }

    public function testAccessibilityValidatorAcceptsEmbedWithTranscript(): void
    {
        $document = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'embed',
                        'url' => 'https://vimeo.com/123456789',
                        'transcript' => 'Pełna transkrypcja materiału.',
                        'audio_description_url' => '/files/ad.mp4',
                    ]],
                ]],
            ]],
        ];

        self::assertSame([], AccessibilityValidator::validate($document));
    }

    public function testAccessibilityValidatorWarnsOnDownloadWithoutMetadata(): void
    {
        $document = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'download',
                        'label' => 'Regulamin',
                        'url' => '/files/regulamin.pdf',
                        'file_format' => 'PDF',
                    ]],
                ]],
            ]],
        ];

        $issues = AccessibilityValidator::validate($document);
        self::assertSame('download.metadata_missing', $issues[0]['code']);
        self::assertSame('warning', $issues[0]['severity']);
    }

    public function testAccessibilityValidatorWarnsOnHtmlDownloadLink(): void
    {
        $document = [
            'rows' => [[
                'columns' => [[
                    'width' => 12,
                    'blocks' => [[
                        'type' => 'text',
                        'content' => '<p><a href="/files/oferta.pdf">Pobierz ofertę</a></p>',
                    ]],
                ]],
            ]],
        ];

        $issues = AccessibilityValidator::validate($document);
        self::assertSame('link.download_undescribed', $issues[0]['code']);
        self::assertSame('warning', $issues[0]['severity']);
    }
}
