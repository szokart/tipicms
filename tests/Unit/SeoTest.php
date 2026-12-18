<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SeoTest extends TestCase
{
    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2) . '/sky/core/seo.php';
    }

    public function testFaqPageJsonLdBuildsMainEntityFromItems(): void
    {
        $schema = \Seo::faqPageJsonLd([
            ['question' => 'Ile trwa wdrożenie?', 'answer' => 'Zależy od zakresu.'],
            ['question' => '', 'answer' => 'Puste pytanie'],
            ['question' => 'Czy mogę edytować?', 'answer' => 'Tak.'],
        ]);

        self::assertIsArray($schema);
        self::assertSame('FAQPage', $schema['@type']);
        self::assertCount(2, $schema['mainEntity']);
        self::assertSame('Ile trwa wdrożenie?', $schema['mainEntity'][0]['name']);
        self::assertSame('Zależy od zakresu.', $schema['mainEntity'][0]['acceptedAnswer']['text']);
    }

    public function testFaqPageJsonLdReturnsNullForEmptyItems(): void
    {
        self::assertNull(\Seo::faqPageJsonLd([]));
        self::assertNull(\Seo::faqPageJsonLd([
            ['question' => '', 'answer' => ''],
        ]));
    }

    public function testExtractFaqItemsFromDocument(): void
    {
        $items = \Seo::extractFaqItemsFromDocument([
            'rows' => [[
                'columns' => [[
                    'blocks' => [
                        ['type' => 'text', 'content' => '<p>x</p>'],
                        [
                            'type' => 'faq',
                            'items' => [
                                ['question' => 'Pytanie A', 'answer' => 'Odpowiedź A'],
                                ['question' => 'Pytanie B', 'answer' => ''],
                            ],
                        ],
                    ],
                ]],
            ]],
        ]);

        self::assertCount(1, $items);
        self::assertSame('Pytanie A', $items[0]['question']);
    }

    public function testBreadcrumbJsonLdBuildsHomeAndCurrentPage(): void
    {
        $sky = [
            'sky' => [
                'base_url' => 'https://example.pl',
                'current' => 'https://example.pl/kontakt',
            ],
            'home_site' => 1,
        ];
        $infosite = [
            'id_site' => 5,
            'name_site' => 'Kontakt',
            'parents' => 0,
            'url_site' => 'kontakt',
        ];

        $schema = \Seo::breadcrumbJsonLd($sky, $infosite);

        self::assertIsArray($schema);
        self::assertSame('BreadcrumbList', $schema['@type']);
        self::assertCount(2, $schema['itemListElement']);
        self::assertSame('Strona główna', $schema['itemListElement'][0]['name']);
        self::assertSame('https://example.pl', $schema['itemListElement'][0]['item']);
        self::assertSame('Kontakt', $schema['itemListElement'][1]['name']);
        self::assertSame('https://example.pl/kontakt', $schema['itemListElement'][1]['item']);
    }

    public function testBreadcrumbJsonLdWithExtraLeafForPost(): void
    {
        $sky = [
            'sky' => [
                'base_url' => 'https://example.pl',
                'current' => 'https://example.pl/aktualnosci/nowy-wpis',
            ],
            'home_site' => 1,
        ];
        $infosite = [
            'id_site' => 8,
            'name_site' => 'Aktualności',
            'parents' => 0,
            'url_site' => 'aktualnosci',
        ];

        $schema = \Seo::breadcrumbJsonLd($sky, $infosite, [[
            'name' => 'Nowy wpis',
            'url' => 'https://example.pl/aktualnosci/nowy-wpis',
        ]]);

        self::assertIsArray($schema);
        self::assertCount(3, $schema['itemListElement']);
        self::assertSame('Aktualności', $schema['itemListElement'][1]['name']);
        self::assertSame('https://example.pl/aktualnosci', $schema['itemListElement'][1]['item']);
        self::assertSame('Nowy wpis', $schema['itemListElement'][2]['name']);
    }

    public function testRobotsAndNoindexHelpers(): void
    {
        self::assertSame('index, follow', \Seo::robotsContent(false));
        self::assertSame('noindex, follow', \Seo::robotsContent(true));
        self::assertTrue(\Seo::isNoindex(['seo_noindex' => 1]));
        self::assertFalse(\Seo::isNoindex(['seo_noindex' => 0]));
    }

    public function testResolveImageUrl(): void
    {
        $sky = ['sky' => ['base_url' => 'https://example.pl'], 'design' => 'tipi'];

        self::assertSame(
            'https://cdn.example/og.png',
            \Seo::resolveImageUrl('https://cdn.example/og.png', $sky)
        );
        self::assertSame(
            'https://example.pl/media/og.jpg',
            \Seo::resolveImageUrl('/media/og.jpg', $sky)
        );
        self::assertStringContainsString('/design/tipi/images/home/', \Seo::resolveImageUrl('', $sky));
    }

    public function testOrganizationJsonLdIncludesBasicFields(): void
    {
        $schema = \Seo::organizationJsonLd(
            ['sky' => ['base_url' => 'https://example.pl'], 'design' => 'tipi'],
            ['name_site' => 'Demo CMS']
        );

        self::assertSame('Organization', $schema['@type']);
        self::assertSame('Demo CMS', $schema['name']);
        self::assertSame('https://example.pl', $schema['url']);
        self::assertStringContainsString('/design/tipi/images/logo.png', $schema['logo']);
    }

    public function testSoftwareApplicationJsonLdIsNullOffProductHost(): void
    {
        self::assertNull(\Seo::softwareApplicationJsonLd([
            'sky' => ['base_url' => 'https://example.pl'],
        ]));
    }
}
