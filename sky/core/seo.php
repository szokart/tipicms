<?php

declare(strict_types=1);

/**
 * @phpstan-type MetaContext array<string, mixed>
 * @phpstan-type FaqItem array{question: string, answer: string}
 * @phpstan-type BreadcrumbItem array{name: string, url: string}
 */
class Seo
{
    /** @param MetaContext $sky */
    public static function canonicalUrl(array $sky): string
    {
        $current = trim((string) ($sky['sky']['current'] ?? ''));
        if ($current === '') {
            $base = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
            $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
            $current = $base . ($path !== '' && $path !== '/' ? '/' . ltrim($path, '/') : '');
        }

        $current = preg_replace('/[?#].*$/', '', $current) ?: $current;
        $baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
        if ($baseUrl !== '' && rtrim($current, '/') === $baseUrl) {
            return $baseUrl;
        }

        return rtrim($current, '/');
    }

    /** @param MetaContext $sky */
    public static function defaultImage(array $sky): string
    {
        $baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
        $design = trim((string) ($sky['design'] ?? 'tipi'));
        $path = '/design/' . $design . '/images/home/tipi-panel-dashboard.png';

        return $baseUrl !== '' ? $baseUrl . $path : $path;
    }

    /**
     * Rozwija względny lub absolutny URL obrazu OG.
     *
     * @param MetaContext $sky
     */
    public static function resolveImageUrl(string $image, array $sky): string
    {
        $image = trim($image);
        if ($image === '') {
            return self::defaultImage($sky);
        }

        if (preg_match('#^https?://#i', $image) === 1) {
            return $image;
        }

        $baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
        $path = '/' . ltrim($image, '/');

        return $baseUrl !== '' ? $baseUrl . $path : $path;
    }

    /** @param MetaContext $context */
    public static function isNoindex(array $context): bool
    {
        $value = $context['seo_noindex'] ?? 0;
        if (is_bool($value)) {
            return $value;
        }

        return (int) $value === 1 || $value === '1' || $value === 'true';
    }

    public static function robotsContent(bool $noindex): string
    {
        return $noindex ? 'noindex, follow' : 'index, follow';
    }

    /** @param MetaContext $sky */
    public static function globalRobotsNoindexNofollow(array $sky): bool
    {
        $value = $sky['global_robots_noindex_nofollow'] ?? 0;
        if (is_bool($value)) {
            return $value;
        }

        return (int) $value === 1 || $value === '1' || $value === 'true';
    }

    /**
     * @param MetaContext $sky
     * @param MetaContext $infosite
     * @return array<string, mixed>
     */
    public static function websiteJsonLd(array $sky, array $infosite): array
    {
        if (class_exists(\Tipi\Core\Seo\ProductIdentity::class, false) || class_exists(\Tipi\Core\Seo\ProductIdentity::class)) {
            return \Tipi\Core\Seo\ProductIdentity::websiteJsonLd($sky, $infosite);
        }

        $baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
        $name = trim((string) ($infosite['name_site'] ?? $sky['meta_title'] ?? 'TIPIcms'));

        return array(
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $name !== '' ? $name : 'TIPIcms',
            'url' => $baseUrl,
        );
    }

    /**
     * @param MetaContext $sky
     * @param MetaContext $infosite
     * @return array<string, mixed>
     */
    public static function organizationJsonLd(array $sky, array $infosite): array
    {
        if (class_exists(\Tipi\Core\Seo\ProductIdentity::class, false) || class_exists(\Tipi\Core\Seo\ProductIdentity::class)) {
            return \Tipi\Core\Seo\ProductIdentity::organizationJsonLd($sky, $infosite);
        }

        $baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
        $name = trim((string) ($infosite['name_site'] ?? $sky['meta_title'] ?? 'TIPIcms'));
        $design = trim((string) ($sky['design'] ?? 'tipi'));

        $schema = array(
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $name !== '' ? $name : 'TIPIcms',
            'url' => $baseUrl,
            'logo' => $baseUrl . '/design/' . $design . '/images/logo.png',
        );

        if (class_exists('Wind', false)) {
            $phone = trim((string) Wind::getInfo('contact_phone'));
            $email = trim((string) Wind::getInfo('site_email'));
            $address = trim((string) Wind::getInfo('contact_address'));

            if ($phone !== '') {
                $schema['telephone'] = $phone;
            }
            if ($email !== '') {
                $schema['email'] = $email;
            }
            if ($address !== '') {
                $schema['address'] = array(
                    '@type' => 'PostalAddress',
                    'streetAddress' => $address,
                    'addressCountry' => 'PL',
                );
            }
        }

        return $schema;
    }

    /**
     * @param MetaContext $sky
     * @return array<string, mixed>|null
     */
    public static function softwareApplicationJsonLd(array $sky): ?array
    {
        if (class_exists(\Tipi\Core\Seo\ProductIdentity::class, false) || class_exists(\Tipi\Core\Seo\ProductIdentity::class)) {
            return \Tipi\Core\Seo\ProductIdentity::softwareApplicationJsonLd($sky);
        }

        return null;
    }

    /**
     * @param MetaContext $sky
     * @param MetaContext $infosite
     * @param list<BreadcrumbItem> $extraItems Dodatkowe elementy na końcu (np. tytuł wpisu)
     * @return array<string, mixed>|null
     */
    public static function breadcrumbJsonLd(array $sky, array $infosite, array $extraItems = []): ?array
    {
        $baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
        if ($baseUrl === '') {
            return null;
        }

        $trail = self::buildBreadcrumbTrail($sky, $infosite, $extraItems);
        if (count($trail) < 2) {
            return null;
        }

        $elements = array();
        $position = 1;
        foreach ($trail as $item) {
            $elements[] = array(
                '@type' => 'ListItem',
                'position' => $position,
                'name' => $item['name'],
                'item' => $item['url'],
            );
            $position++;
        }

        return array(
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $elements,
        );
    }

    /**
     * @param list<FaqItem> $items
     * @return array<string, mixed>|null
     */
    public static function faqPageJsonLd(array $items): ?array
    {
        $entities = array();
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $question = trim(strip_tags((string) ($item['question'] ?? '')));
            $answer = trim(strip_tags((string) ($item['answer'] ?? '')));
            if ($question === '' || $answer === '') {
                continue;
            }
            $entities[] = array(
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => array(
                    '@type' => 'Answer',
                    'text' => $answer,
                ),
            );
        }

        if ($entities === []) {
            return null;
        }

        return array(
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        );
    }

    /**
     * Wyciąga pytania FAQ z dokumentu Content Buildera.
     *
     * @param array<string, mixed> $document
     * @return list<FaqItem>
     */
    public static function extractFaqItemsFromDocument(array $document): array
    {
        $items = array();
        $rows = $document['rows'] ?? [];
        if (!is_array($rows)) {
            return $items;
        }

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $columns = $row['columns'] ?? [];
            if (!is_array($columns)) {
                continue;
            }
            foreach ($columns as $column) {
                if (!is_array($column)) {
                    continue;
                }
                $blocks = $column['blocks'] ?? [];
                if (!is_array($blocks)) {
                    continue;
                }
                foreach ($blocks as $block) {
                    if (!is_array($block) || ($block['type'] ?? '') !== 'faq') {
                        continue;
                    }
                    $blockItems = $block['items'] ?? [];
                    if (!is_array($blockItems)) {
                        continue;
                    }
                    foreach ($blockItems as $faqItem) {
                        if (!is_array($faqItem)) {
                            continue;
                        }
                        $question = trim((string) ($faqItem['question'] ?? ''));
                        $answer = trim((string) ($faqItem['answer'] ?? ''));
                        if ($question === '' || $answer === '') {
                            continue;
                        }
                        $items[] = array(
                            'question' => $question,
                            'answer' => $answer,
                        );
                    }
                }
            }
        }

        return $items;
    }

    /**
     * @param MetaContext $postData
     * @param MetaContext $sky
     * @return array<string, mixed>
     */
    public static function articleJsonLd(array $postData, array $sky, string $description, string $siteName): array
    {
        return array(
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => trim((string) ($postData['nazwa'] ?? '')),
            'description' => $description,
            'image' => self::postImage($postData, $sky),
            'author' => array(
                '@type' => 'Person',
                'name' => (string) ($postData['autor'] ?? 'Admin'),
            ),
            'publisher' => array(
                '@type' => 'Organization',
                'name' => $siteName,
                'logo' => array(
                    '@type' => 'ImageObject',
                    'url' => rtrim((string) ($sky['sky']['base_url'] ?? ''), '/') . '/design/' . trim((string) ($sky['design'] ?? 'tipi')) . '/images/logo.png',
                ),
            ),
            'datePublished' => self::formatDate((string) ($postData['data_dodania'] ?? $postData['czasp'] ?? '')),
            'dateModified' => self::formatDate((string) ($postData['data_edycji'] ?? $postData['data_dodania'] ?? $postData['czasp'] ?? '')),
            'url' => self::canonicalUrl($sky),
        );
    }

    /**
     * @param MetaContext $postData
     * @param MetaContext $sky
     */
    public static function postImage(array $postData, array $sky): string
    {
        $ogImage = trim((string) ($postData['og_image'] ?? ''));
        if ($ogImage !== '') {
            return self::resolveImageUrl($ogImage, $sky);
        }

        $baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
        if (!empty($postData['foto'])) {
            return $baseUrl . '/media/artykuly/' . ltrim((string) $postData['foto'], '/');
        }

        return self::defaultImage($sky);
    }

    /**
     * @param MetaContext $sky
     * @param MetaContext $infosite
     */
    public static function pageImage(array $infosite, array $sky): string
    {
        $ogImage = trim((string) ($infosite['og_image'] ?? ''));
        if ($ogImage !== '') {
            return self::resolveImageUrl($ogImage, $sky);
        }

        return self::defaultImage($sky);
    }

    /**
     * @param MetaContext $sky
     * @param MetaContext $infosite
     * @param list<BreadcrumbItem> $extraItems
     * @return list<BreadcrumbItem>
     */
    private static function buildBreadcrumbTrail(array $sky, array $infosite, array $extraItems): array
    {
        $baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
        $trail = array(
            array(
                'name' => 'Strona główna',
                'url' => $baseUrl,
            ),
        );

        $homeSiteId = (int) ($sky['home_site'] ?? 0);
        $siteId = (int) ($infosite['id_site'] ?? 0);
        $ancestors = self::loadAncestorPages($siteId, $homeSiteId, $baseUrl);

        foreach ($ancestors as $ancestor) {
            $trail[] = $ancestor;
        }

        $canonical = self::canonicalUrl($sky);
        $currentName = trim((string) ($infosite['name_site'] ?? ''));
        $isHome = $siteId > 0 && $homeSiteId > 0 && $siteId === $homeSiteId;

        // Gdy jest leaf (np. artykuł), bieżąca strona z infosite to sekcja nadrzędna,
        // a nie finalny canonical requestu.
        $currentUrl = $canonical;
        if ($extraItems !== []) {
            $sectionPath = trim((string) ($infosite['url_site'] ?? ''), '/');
            if ($sectionPath !== '' && class_exists('\\Tipi\\Api\\Support\\ContentSupport')) {
                $sectionPath = \Tipi\Api\Support\ContentSupport::buildPagePath(
                    $sectionPath,
                    (int) ($infosite['parents'] ?? 0)
                );
            }
            $currentUrl = $sectionPath !== ''
                ? $baseUrl . '/' . ltrim($sectionPath, '/')
                : $baseUrl;
        }

        if (!$isHome && $currentUrl !== '' && $currentUrl !== $baseUrl) {
            $alreadyInTrail = false;
            foreach ($trail as $item) {
                if ($item['url'] === $currentUrl) {
                    $alreadyInTrail = true;
                    break;
                }
            }
            if (!$alreadyInTrail) {
                $trail[] = array(
                    'name' => $currentName !== '' ? $currentName : 'Podstrona',
                    'url' => $currentUrl,
                );
            }
        }

        foreach ($extraItems as $extra) {
            if (!is_array($extra)) {
                continue;
            }
            $name = trim((string) ($extra['name'] ?? ''));
            $url = rtrim(trim((string) ($extra['url'] ?? '')), '/');
            if ($name === '' || $url === '') {
                continue;
            }
            $trail[] = array(
                'name' => $name,
                'url' => $url,
            );
        }

        return $trail;
    }

    /**
     * @return list<BreadcrumbItem>
     */
    private static function loadAncestorPages(int $siteId, int $homeSiteId, string $baseUrl): array
    {
        if ($siteId <= 0 || !class_exists('Db', false)) {
            return array();
        }

        $chain = array();
        $currentId = $siteId;
        $guard = 0;

        try {
            while ($currentId > 0 && $guard < 12) {
                $result = Db::select('root', array('id' => $currentId), 'id, nazwa, url, rodzic', null, '1');
                $row = Db::fetch($result);
                Db::close();
                if (!is_array($row)) {
                    break;
                }

                $chain[] = $row;
                $currentId = (int) ($row['rodzic'] ?? 0);
                $guard++;
            }
        } catch (Throwable) {
            return array();
        }

        if ($chain === []) {
            return array();
        }

        // chain: current → … → root; ancestors without current leaf
        array_shift($chain);
        $chain = array_reverse($chain);

        $items = array();
        foreach ($chain as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($homeSiteId > 0 && $id === $homeSiteId) {
                continue;
            }
            $name = trim((string) ($row['nazwa'] ?? ''));
            $urlSlug = trim((string) ($row['url'] ?? ''), '/');
            if ($name === '' || $urlSlug === '') {
                continue;
            }

            $path = $urlSlug;
            if (class_exists('\\Tipi\\Api\\Support\\ContentSupport')) {
                $path = \Tipi\Api\Support\ContentSupport::buildPagePath($urlSlug, (int) ($row['rodzic'] ?? 0));
            }

            $items[] = array(
                'name' => $name,
                'url' => $baseUrl . '/' . ltrim($path, '/'),
            );
        }

        return $items;
    }

    private static function formatDate(string $date): string
    {
        $timestamp = $date !== '' ? strtotime($date) : false;
        return date('c', $timestamp !== false ? $timestamp : time());
    }
}
