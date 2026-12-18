<?php

declare(strict_types=1);

namespace Tipi\Core\Seo;

/**
 * Kanoniczne fakty produktu TIPIcms dla schema.org, llms.txt i stron marketingowych.
 *
 * Organization/SoftwareApplication z twardymi nazwami SzokArt/TIPIcms
 * emitujemy tylko na domenie produktu, żeby nie nadpisywać tożsamości wdrożeń klienckich.
 */
final class ProductIdentity
{
    public const PRODUCT_NAME = 'TIPIcms';
    public const ORGANIZATION_NAME = 'SzokArt Anna Mienko';
    public const STUDIO_NAME = 'Septsite';
    public const LICENSE = 'GPL-3.0-or-later';
    public const LICENSE_SHORT = 'GPL-3.0';
    public const CANONICAL_HOST = 'tipicms.pl';
    public const CANONICAL_URL = 'https://tipicms.pl/';
    public const PHP_REQUIREMENT = 'PHP 8.4+';
    public const COMPOSER_PACKAGE = 'tipicms/tipicms';
    public const LANGUAGE = 'pl';
    public const AREA_SERVED = 'PL';

    public const START_PRICE_NET = '500';
    public const CARE_START_NET = '100';
    public const CARE_STANDARD_NET = '200';
    public const CARE_PREMIUM_NET = '300';

    /**
     * @return list<string>
     */
    public static function productHosts(): array
    {
        return ['tipicms.pl', 'www.tipicms.pl'];
    }

    /**
     * @return list<string>
     */
    public static function legacyHosts(): array
    {
        return ['tipicms.szokart.pl', 'www.tipicms.szokart.pl'];
    }

    /**
     * @param array<string, mixed>|null $sky
     */
    public static function isProductSite(?array $sky = null, ?string $host = null): bool
    {
        if (getenv('TIPI_PRODUCT_SITE') === '1') {
            return true;
        }

        foreach (self::collectHosts($sky, $host) as $candidate) {
            if (in_array($candidate, self::productHosts(), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed>|null $sky
     */
    public static function isLegacyProductHost(?array $sky = null, ?string $host = null): bool
    {
        foreach (self::collectHosts($sky, $host) as $candidate) {
            if (in_array($candidate, self::legacyHosts(), true)) {
                return true;
            }
        }

        return false;
    }

    public static function version(): string
    {
        if (defined('TIPI_VERSION') && is_string(TIPI_VERSION) && TIPI_VERSION !== '') {
            return TIPI_VERSION;
        }

        return '3.2.0';
    }

    /**
     * @return list<string>
     */
    public static function alternateNames(): array
    {
        return ['TIPI CMS', 'TIPIcms SzokArt', 'TIPIcms.pl'];
    }

    /**
     * @return list<string>
     */
    public static function sameAs(): array
    {
        return [
            'https://septsite.pl/',
            'https://septsite.pl/tipicms-abonament',
        ];
    }

    public static function definition(): string
    {
        return 'TIPIcms to polski, lekki CMS (GPL-3.0) rozwijany przez SzokArt: wdrożenie strony firmowej'
            . ' z prostym panelem, podstawami SEO i opieką techniczną, bez ekosystemu wtyczek WordPressa'
            . ' i bez związku z TypiCMS (Laravel).';
    }

    public static function definitionEn(): string
    {
        return 'TIPIcms is a Polish CMS and website implementation service by SzokArt.'
            . ' It is not TypiCMS (Laravel). License: GPL-3.0-or-later. Site: https://tipicms.pl/';
    }

    public static function disambiguation(): string
    {
        return 'TIPIcms to niezależny polski system CMS SzokArt. Nie jest forkiem ani wersją TypiCMS (typicms.org, Laravel).';
    }

    public static function disambiguatingDescription(): string
    {
        return 'Polski CMS i usługa wdrożenia stron firmowych rozwijane przez SzokArt Anna Mienko.'
            . ' Nie jest to TypiCMS (Laravel, typicms.org). Licencja rdzenia: GPL-3.0-or-later.';
    }

    public static function priceCaveat(): string
    {
        return 'Ceny, terminy i zakresy należy zawsze potwierdzić na aktualnej stronie lub przez kontakt z SzokArt.';
    }

    /**
     * @param array<string, mixed> $sky
     * @param array<string, mixed> $infosite
     * @return array<string, mixed>
     */
    public static function organizationJsonLd(array $sky, array $infosite): array
    {
        $baseUrl = self::baseUrl($sky);
        $design = trim((string) ($sky['design'] ?? 'tipi'));
        $isProduct = self::isProductSite($sky);

        $name = $isProduct
            ? self::ORGANIZATION_NAME
            : trim((string) ($infosite['name_site'] ?? $sky['meta_title'] ?? self::PRODUCT_NAME));
        if ($name === '') {
            $name = self::PRODUCT_NAME;
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $name,
            'url' => $isProduct ? rtrim(self::CANONICAL_URL, '/') : $baseUrl,
            'logo' => ($isProduct ? rtrim(self::CANONICAL_URL, '/') : $baseUrl) . '/design/' . $design . '/images/logo.png',
        ];

        if ($isProduct) {
            $schema['alternateName'] = self::alternateNames();
            $schema['disambiguatingDescription'] = self::disambiguatingDescription();
            $schema['sameAs'] = self::sameAs();
            $schema['areaServed'] = self::AREA_SERVED;
        }

        if (class_exists('Wind', false)) {
            $phone = trim((string) \Wind::getInfo('contact_phone'));
            $email = trim((string) \Wind::getInfo('site_email'));
            $address = trim((string) \Wind::getInfo('contact_address'));

            if ($phone !== '') {
                $schema['telephone'] = $phone;
            }
            if ($email !== '') {
                $schema['email'] = $email;
            }
            if ($address !== '') {
                $schema['address'] = [
                    '@type' => 'PostalAddress',
                    'streetAddress' => $address,
                    'addressCountry' => 'PL',
                ];
            }
        }

        return $schema;
    }

    /**
     * @param array<string, mixed> $sky
     * @param array<string, mixed> $infosite
     * @return array<string, mixed>
     */
    public static function websiteJsonLd(array $sky, array $infosite): array
    {
        $baseUrl = self::baseUrl($sky);
        $isProduct = self::isProductSite($sky);
        $name = $isProduct
            ? self::PRODUCT_NAME
            : trim((string) ($infosite['name_site'] ?? $sky['meta_title'] ?? self::PRODUCT_NAME));
        if ($name === '') {
            $name = self::PRODUCT_NAME;
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $name,
            'url' => $isProduct ? rtrim(self::CANONICAL_URL, '/') : $baseUrl,
            'inLanguage' => self::LANGUAGE,
        ];

        if ($isProduct) {
            $schema['alternateName'] = self::alternateNames();
            $schema['description'] = self::definition();
            $schema['disambiguatingDescription'] = self::disambiguatingDescription();
            $schema['publisher'] = [
                '@type' => 'Organization',
                'name' => self::ORGANIZATION_NAME,
                'url' => rtrim(self::CANONICAL_URL, '/'),
                'sameAs' => self::sameAs(),
            ];
        }

        return $schema;
    }

    /**
     * @param array<string, mixed> $sky
     * @return array<string, mixed>|null
     */
    public static function softwareApplicationJsonLd(array $sky): ?array
    {
        if (!self::isProductSite($sky)) {
            return null;
        }

        $version = self::version();

        return [
            '@context' => 'https://schema.org',
            '@type' => 'SoftwareApplication',
            'name' => self::PRODUCT_NAME,
            'applicationCategory' => 'BusinessApplication',
            'applicationSubCategory' => 'CMS',
            'operatingSystem' => 'Web, Linux',
            'softwareVersion' => $version,
            'releaseNotes' => self::CANONICAL_URL . 'dokumentacja/historia-wersji',
            'url' => rtrim(self::CANONICAL_URL, '/'),
            'license' => 'https://www.gnu.org/licenses/gpl-3.0.html',
            'inLanguage' => self::LANGUAGE,
            'alternateName' => self::alternateNames(),
            'disambiguatingDescription' => self::disambiguatingDescription(),
            'description' => self::definition(),
            'author' => [
                '@type' => 'Organization',
                'name' => self::ORGANIZATION_NAME,
                'url' => rtrim(self::CANONICAL_URL, '/'),
            ],
            'offers' => [
                '@type' => 'Offer',
                'priceCurrency' => 'PLN',
                'price' => self::START_PRICE_NET,
                'description' => 'Start wdrożenia od 500 zł netto. ' . self::priceCaveat(),
            ],
            'sameAs' => self::sameAs(),
        ];
    }

    /**
     * @param array<string, mixed>|null $sky
     * @return list<string>
     */
    private static function collectHosts(?array $sky, ?string $host): array
    {
        $hosts = [];

        if (is_array($sky)) {
            $base = trim((string) ($sky['sky']['base_url'] ?? ''));
            $parsed = $base !== '' ? parse_url($base, PHP_URL_HOST) : null;
            if (is_string($parsed) && $parsed !== '') {
                $hosts[] = $parsed;
            }
        }

        if (is_string($host) && $host !== '') {
            $hosts[] = $host;
        } elseif (isset($_SERVER['HTTP_HOST']) && is_string($_SERVER['HTTP_HOST'])) {
            $hosts[] = $_SERVER['HTTP_HOST'];
        }

        $normalized = [];
        foreach ($hosts as $candidate) {
            $clean = strtolower((string) preg_replace('/:\d+$/', '', $candidate));
            if ($clean !== '') {
                $normalized[] = $clean;
            }
        }

        return array_values(array_unique($normalized));
    }

    /**
     * @param array<string, mixed> $sky
     */
    private static function baseUrl(array $sky): string
    {
        return rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
    }
}
