<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Core\Seo\ProductIdentity;
use Tipi\Core\Seo\RobotsTxt;

final class ProductIdentityTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('TIPI_PRODUCT_SITE');
        unset($_SERVER['HTTP_HOST']);
    }

    public function testClientSiteKeepsOrganizationNameFromSite(): void
    {
        $schema = ProductIdentity::organizationJsonLd(
            ['sky' => ['base_url' => 'https://klient.example.pl'], 'design' => 'tipi'],
            ['name_site' => 'Firma Klienta']
        );

        self::assertSame('Organization', $schema['@type']);
        self::assertSame('Firma Klienta', $schema['name']);
        self::assertArrayNotHasKey('disambiguatingDescription', $schema);
        self::assertNull(ProductIdentity::softwareApplicationJsonLd([
            'sky' => ['base_url' => 'https://klient.example.pl'],
        ]));
    }

    public function testProductSiteSplitsOrganizationAndSoftware(): void
    {
        $sky = ['sky' => ['base_url' => 'https://tipicms.pl'], 'design' => 'tipi'];
        $org = ProductIdentity::organizationJsonLd($sky, ['name_site' => 'TIPIcms']);
        $app = ProductIdentity::softwareApplicationJsonLd($sky);
        $site = ProductIdentity::websiteJsonLd($sky, ['name_site' => 'TIPIcms']);

        self::assertSame(ProductIdentity::ORGANIZATION_NAME, $org['name']);
        self::assertSame(ProductIdentity::alternateNames(), $org['alternateName']);
        self::assertStringContainsString('TypiCMS', $org['disambiguatingDescription']);
        self::assertContains('https://septsite.pl/', $org['sameAs']);

        self::assertIsArray($app);
        self::assertSame('SoftwareApplication', $app['@type']);
        self::assertSame('TIPIcms', $app['name']);
        self::assertSame('GPL-3.0-or-later', ProductIdentity::LICENSE);
        self::assertSame('CMS', $app['applicationSubCategory']);

        self::assertSame('TIPIcms', $site['name']);
        self::assertSame(ProductIdentity::ORGANIZATION_NAME, $site['publisher']['name']);
    }

    public function testLegacyHostDetection(): void
    {
        self::assertTrue(ProductIdentity::isLegacyProductHost(null, 'tipicms.szokart.pl'));
        self::assertFalse(ProductIdentity::isLegacyProductHost(null, 'klient.pl'));
        self::assertTrue(ProductIdentity::isProductSite(['sky' => ['base_url' => 'https://www.tipicms.pl/']]));
    }

    public function testRobotsMergeAddsAiAgentsWithoutDroppingCustomRules(): void
    {
        $existing = "User-agent: *\nDisallow: /tajne\n\nSitemap: https://stara.example/sitemap.xml\n";
        $merged = RobotsTxt::merge($existing, 'https://tipicms.pl/sitemap.xml');

        self::assertStringContainsString("Disallow: /tajne", $merged);
        self::assertStringContainsString('User-agent: GPTBot', $merged);
        self::assertStringContainsString('User-agent: ClaudeBot', $merged);
        self::assertStringContainsString('llms.txt', $merged);
        self::assertStringContainsString('llms-full.txt', $merged);
        self::assertStringContainsString('Sitemap: https://tipicms.pl/sitemap.xml', $merged);
        self::assertStringNotContainsString('https://stara.example/sitemap.xml', $merged);
    }

    public function testRobotsDefaultContainsAiAllow(): void
    {
        $content = RobotsTxt::defaultContent('https://tipicms.pl/sitemap.xml');
        self::assertStringContainsString("User-agent: *\nAllow: /", $content);
        self::assertStringContainsString('PerplexityBot', $content);
    }
}
