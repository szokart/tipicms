<?php

declare(strict_types=1);

/**
 * Modern Head Manager for TIPIcms
 * Optimized version with SEO, Open Graph, Twitter Cards, and JSON-LD support
 * 
 * @version 2.0
 * @author TIPIcms Team
 *
 * @phpstan-type MetaContext array<string, mixed>
 */
class Head
{
    /** @var array<string, mixed> */
    private array $meta = [];
    /** @var array<string, mixed> */
    private array $openGraph = [];
    /** @var array<string, mixed> */
    private array $twitterCard = [];
    /** @var array<string, mixed> */
    private array $jsonLd = [];
    /** @var list<string> */
    private array $customMeta = [];
    /** @var array<string, mixed> */
    private array $config = [];
    private static ?self $instance = null;
    
    /** @param array<string, mixed> $config */
    public function __construct(array $config = [])
    {
        $this->config = array_merge([
            'default_image' => '/media/default-og-image.jpg',
            'site_name' => '',
            'twitter_handle' => '',
            'fb_app_id' => '',
            'enable_json_ld' => true,
            'enable_open_graph' => true,
            'enable_twitter_cards' => true,
            'charset' => 'UTF-8',
            'viewport' => 'width=device-width, initial-scale=1.0',
        ], $config);
        
        $this->initializeDefaults();
    }
    
    /**
     * Singleton pattern for global access
     */
    /** @param array<string, mixed> $config */
    public static function getInstance(array $config = []): self
    {
        if (self::$instance === null) {
            self::$instance = new self($config);
        }
        return self::$instance;
    }
    
    /**
     * Initialize default meta tags
     */
    private function initializeDefaults(): void
    {
        // Basic meta tags
        $this->meta = [
            'charset' => $this->config['charset'],
            'viewport' => $this->config['viewport'],
            'robots' => class_exists('Seo', false) ? Seo::robotsContent(false) : 'index, follow',
            'language' => 'pl',
            'author' => 'SzokArt Anna Mienko',
            'generator' => defined('TIPI_VERSION') ? 'TIPIcms ' . TIPI_VERSION : 'TIPIcms',
        ];
    }
    
    /**
     * Build complete TDK (Title, Description, Keywords) with intelligent fallbacks
     */
    public function buildTdk(): string
    {
        global $infosite, $parameters, $sky;
        
        $this->resetTdk();
        
        $this->setBasicMeta($infosite, $sky);
        $this->applyContextualMeta($infosite, $parameters, $sky);
        $this->setDefaultOpenGraph($infosite, $sky);
        $this->addCanonicalTag($sky);
        $this->setPageJsonLd($infosite, $sky);

        if ($this->isPostPage($infosite, $parameters)) {
            $this->handlePostPage($parameters[0], $sky);
        }
        
        return $this->generateMetaHtml();
    }
    
    /**
     * Reset TDK values
     */
    private function resetTdk(): void
    {
        $this->meta['title'] = '';
        $this->meta['description'] = '';
        $this->meta['keywords'] = '';
        $this->openGraph = [];
        $this->twitterCard = [];
        $this->jsonLd = [];
        $this->customMeta = [];
    }
    
    /**
     * Set basic meta information
     */
    /**
     * @param MetaContext $infosite
     * @param MetaContext $sky
     */
    private function setBasicMeta(array $infosite, array $sky): void
    {
        $siteName = $this->sanitizeText((string) ($infosite['name_site'] ?? 'TIPIcms'));
        $siteMetaTitle = $this->sanitizeText((string) ($sky['meta_title'] ?? ''));
        $siteMetaDesc = $this->sanitizeText((string) ($sky['meta_desc'] ?? ''));
        $siteMetaKeywords = $this->sanitizeText((string) ($sky['meta_keywords'] ?? ''));

        $this->meta['title'] = $this->firstNonEmpty([
            $this->sanitizeText((string) ($infosite['tytul_meta'] ?? '')),
            trim($siteName . ($siteMetaTitle !== '' ? ' - ' . $siteMetaTitle : '')),
            $siteName,
        ]);

        $this->meta['description'] = $this->firstNonEmpty([
            $this->sanitizeText((string) ($infosite['opis_meta'] ?? '')),
            $siteMetaDesc,
            'TIPIcms to wdrożenia stron firmowych z autorskim CMS, opieka techniczna i przewidywalny koszt startu oraz utrzymania.',
        ]);

        $this->meta['keywords'] = $this->firstNonEmpty([
            $this->sanitizeText((string) ($infosite['slowa_meta'] ?? '')),
            $siteMetaKeywords,
            'strony internetowe, cms, wdrożenie strony, opieka techniczna, seo, tipicms',
        ]);

        $noindex = class_exists('Seo', false)
            ? Seo::isNoindex($infosite)
            : ((int) ($infosite['seo_noindex'] ?? 0) === 1);
        $globalNoindexNofollow = class_exists('Seo', false)
            ? Seo::globalRobotsNoindexNofollow($sky)
            : ((int) ($sky['global_robots_noindex_nofollow'] ?? 0) === 1);
        $this->meta['robots'] = $globalNoindexNofollow
            ? 'noindex, nofollow'
            : (class_exists('Seo', false)
                ? Seo::robotsContent($noindex)
                : ($noindex ? 'noindex, follow' : 'index, follow'));

        $this->config['site_name'] = $infosite['name_site'] ?? '';
    }

    /**
     * @param MetaContext $infosite
     * @param MetaContext $parameters
     * @param MetaContext $sky
     */
    private function applyContextualMeta(array $infosite, array $parameters, array $sky): void
    {
        $pageMetaTitle = $this->sanitizeText((string) ($infosite['tytul_meta'] ?? ''));
        $pageMetaDescription = $this->sanitizeText((string) ($infosite['opis_meta'] ?? ''));
        $pageMetaKeywords = $this->sanitizeText((string) ($infosite['slowa_meta'] ?? ''));
        $siteMetaTitle = $this->sanitizeText((string) ($sky['meta_title'] ?? ''));
        $siteMetaDesc = $this->sanitizeText((string) ($sky['meta_desc'] ?? ''));
        $siteMetaKeywords = $this->sanitizeText((string) ($sky['meta_keywords'] ?? ''));

        if ($this->isHomePage($infosite, $parameters, $sky)) {
            $isTipicmsProductSite = class_exists(\Tipi\Core\Seo\ProductIdentity::class)
                && \Tipi\Core\Seo\ProductIdentity::isProductSite($sky);

            // Meta strony produktu musi być stabilne także zanim redaktor uruchomi seeder danych.
            if ($isTipicmsProductSite) {
                $this->meta['title'] = 'TIPIcms – strony firmowe z CMS, SEO i opieką | SzokArt';
                $this->meta['description'] = 'Tworzymy szybkie strony firmowe z panelem TIPIcms. Wdrożenie, SEO techniczne, hosting i opieka w jednym. Zapytaj o wycenę projektu.';
                $this->meta['keywords'] = 'strony firmowe, cms dla firmy, wdrożenie strony, seo techniczne, opieka nad stroną, TIPIcms';

                return;
            }

            if ($pageMetaTitle === '' && $siteMetaTitle === '') {
                $this->meta['title'] = 'TIPIcms - strony firmowe z wdrożeniem, CMS i opieka techniczna';
            }

            if ($pageMetaDescription === '' && $siteMetaDesc === '') {
                $this->meta['description'] = 'Tworzymy strony firmowe na TIPIcms: wdrożenie od 500 zł netto, panel do edycji, SEO, hosting i opieka techniczna.';
            }

            if ($pageMetaKeywords === '' && $siteMetaKeywords === '') {
                $this->meta['keywords'] = 'strona internetowa dla firmy, wdrożenie strony, autorski cms, opieka techniczna strony, seo strony firmowej, tipicms';
            }

            return;
        }

        if ($this->isContactPage($infosite)) {
            if ($pageMetaTitle === '' && $siteMetaTitle === '') {
                $this->meta['title'] = 'Kontakt i wycena wdrożenia strony | TIPIcms';
            }

            if ($pageMetaDescription === '' && $siteMetaDesc === '') {
                $this->meta['description'] = 'Skontaktuj się w sprawie wdrożenia strony firmowej, migracji treści, opieki technicznej lub rozwoju serwisu na TIPIcms.';
            }

            if ($pageMetaKeywords === '' && $siteMetaKeywords === '') {
                $this->meta['keywords'] = 'kontakt tipicms, wycena strony internetowej, wdrożenie cms, opieka nad stroną';
            }
        }
    }

    /**
     * @param MetaContext $infosite
     * @param MetaContext $sky
     */
    private function setDefaultOpenGraph(array $infosite, array $sky): void
    {
        if (!$this->config['enable_open_graph']) {
            return;
        }

        $this->openGraph = [
            'og:url' => $this->getCanonicalUrl($sky),
            'og:type' => 'website',
            'og:title' => $this->meta['title'],
            'og:description' => $this->meta['description'],
            'og:image' => $this->getPageImage($infosite, $sky),
            'og:site_name' => $this->config['site_name'] !== '' ? $this->config['site_name'] : ($infosite['name_site'] ?? 'TIPIcms'),
            'og:locale' => 'pl_PL',
        ];
    }

    /** @param MetaContext $sky */
    private function addCanonicalTag(array $sky): void
    {
        $currentUrl = $this->getCanonicalUrl($sky);
        if ($currentUrl === '') {
            return;
        }

        $this->addCustomMeta('<link rel="canonical" href="' . htmlspecialchars($currentUrl, ENT_QUOTES, 'UTF-8') . '">');
    }

    /**
     * @param MetaContext $infosite
     * @param MetaContext $sky
     */
    private function setPageJsonLd(array $infosite, array $sky): void
    {
        if (!$this->config['enable_json_ld']) {
            return;
        }

        if (class_exists('Seo', false)) {
            $this->jsonLd['website'] = Seo::websiteJsonLd($sky, $infosite);
            $this->jsonLd['organization'] = Seo::organizationJsonLd($sky, $infosite);
            $software = Seo::softwareApplicationJsonLd($sky);
            if (is_array($software)) {
                $this->jsonLd['software'] = $software;
            }
            $breadcrumb = Seo::breadcrumbJsonLd($sky, $infosite);
            if ($breadcrumb !== null) {
                $this->jsonLd['breadcrumb'] = $breadcrumb;
            }
            global $parameters;
            if (!$this->isPostPage($infosite, is_array($parameters) ? $parameters : [])) {
                $this->setFaqJsonLdFromContentBuilder('page', (int) ($infosite['id_site'] ?? 0));
            }
            return;
        }

        $baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
        if ($baseUrl !== '') {
            $siteName = $this->config['site_name'] !== '' ? $this->config['site_name'] : ($infosite['name_site'] ?? 'TIPIcms');
            $this->jsonLd['website'] = [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => $siteName,
                'url' => $baseUrl,
            ];
        }
    }
    
    /**
     * Check if current page is a post page
     */
    /**
     * @param MetaContext $infosite
     * @param MetaContext $parameters
     */
    private function isPostPage(array $infosite, array $parameters): bool
    {
        return ($infosite['typ_name'] ?? '') === 'posts' && !empty($parameters[0]);
    }
    
    /**
     * Handle post-specific meta data
     */
    /** @param MetaContext $sky */
    private function handlePostPage(string $postUrl, array $sky): void
    {
        try {
            $postUrl = str_replace('.html', '', $postUrl);
            $postData = $this->getPostData($postUrl);
            
            if ($postData) {
                $this->setPostMeta($postData, $sky);
                $this->setPostOpenGraph($postData, $sky);
                $this->setPostJsonLd($postData, $sky);
            }
        } catch (Exception $e) {
            $this->logError("Error handling post page: " . $e->getMessage());
        }
    }
    
    /**
     * Get post data from database
     */
    /** @return array<string, mixed>|null */
    private function getPostData(string $postUrl): ?array
    {
        if (!class_exists('db')) {
            return null;
        }
        
        try {
            $result = Db::select("posts", "url='" . Db::escape($postUrl) . "'");
            $postData = Db::fetch($result);
            Db::close();
            
            return $postData ?: null;
        } catch (Exception $e) {
            $this->logError("Database error in getPostData: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Set post-specific meta tags
     */
    /**
     * @param MetaContext $postData
     * @param MetaContext $sky
     */
    private function setPostMeta(array $postData, array $sky): void
    {
        $postMetaTitle = $this->sanitizeText((string) ($postData['tytul_meta'] ?? ''));
        if ($postMetaTitle !== '') {
            $this->meta['title'] = $postMetaTitle;
        } else {
            $this->meta['title'] = $this->sanitizeText($postData['nazwa'] . ' - ' . ($sky['meta_title'] ?? ''));
        }

        $postMetaDescription = $this->sanitizeText((string) ($postData['opis_meta'] ?? ''));
        if ($postMetaDescription !== '') {
            $this->meta['description'] = $postMetaDescription;
        } else {
            $content = strip_tags((string) ($postData['tresc'] ?? ''));
            $this->meta['description'] = $this->generateDescription($content);
        }

        $postMetaKeywords = $this->sanitizeText((string) ($postData['slowa_meta'] ?? ''));
        if ($postMetaKeywords !== '') {
            $this->meta['keywords'] = $postMetaKeywords;
        } else {
            $postKeywords = $postData['nazwa'] ?? '';
            $this->meta['keywords'] = $this->sanitizeText($postKeywords . ', ' . $this->meta['keywords']);
        }

        $noindex = class_exists('Seo', false)
            ? Seo::isNoindex($postData)
            : ((int) ($postData['seo_noindex'] ?? 0) === 1);
        $globalNoindexNofollow = class_exists('Seo', false)
            ? Seo::globalRobotsNoindexNofollow($sky)
            : ((int) ($sky['global_robots_noindex_nofollow'] ?? 0) === 1);
        $this->meta['robots'] = $globalNoindexNofollow
            ? 'noindex, nofollow'
            : (class_exists('Seo', false)
                ? Seo::robotsContent($noindex)
                : ($noindex ? 'noindex, follow' : 'index, follow'));

        $this->meta['article:author'] = $postData['autor'] ?? '';
        $this->meta['article:published_time'] = $this->formatDate($postData['data_dodania'] ?? $postData['czasp'] ?? '');
        $this->meta['article:modified_time'] = $this->formatDate($postData['data_edycji'] ?? $postData['data_dodania'] ?? $postData['czasp'] ?? '');
    }
    
    /**
     * Set Open Graph tags for posts
     */
    /**
     * @param MetaContext $postData
     * @param MetaContext $sky
     */
    private function setPostOpenGraph(array $postData, array $sky): void
    {
        if (!$this->config['enable_open_graph']) {
            return;
        }
        
        global $infosite;
        
        $this->openGraph = [
            'og:url' => $this->getCanonicalUrl($sky),
            'og:type' => 'article',
            'og:title' => $this->sanitizeText($postData['nazwa'] ?? ''),
            'og:description' => $this->meta['description'],
            'og:image' => $this->getPostImage($postData, $sky),
            'og:site_name' => $this->config['site_name'] !== '' ? $this->config['site_name'] : ($infosite['name_site'] ?? 'TIPIcms'),
            'og:locale' => 'pl_PL',
        ];
        
        // Add Facebook App ID if configured
        if (!empty($this->config['fb_app_id'])) {
            $this->openGraph['fb:app_id'] = $this->config['fb_app_id'];
        }
    }
    
    /**
     * Set JSON-LD structured data for posts
     */
    /**
     * @param MetaContext $postData
     * @param MetaContext $sky
     */
    private function setPostJsonLd(array $postData, array $sky): void
    {
        if (!$this->config['enable_json_ld']) {
            return;
        }

        if (class_exists('Seo', false)) {
            global $infosite;
            $this->jsonLd['article'] = Seo::articleJsonLd(
                $postData,
                $sky,
                $this->meta['description'],
                $this->config['site_name'] !== '' ? $this->config['site_name'] : 'TIPIcms'
            );
            $extraTrail = [[
                'name' => $this->sanitizeText((string) ($postData['nazwa'] ?? 'Artykuł')),
                'url' => $this->getCanonicalUrl($sky),
            ]];
            $breadcrumb = Seo::breadcrumbJsonLd($sky, is_array($infosite) ? $infosite : [], $extraTrail);
            if ($breadcrumb !== null) {
                $this->jsonLd['breadcrumb'] = $breadcrumb;
            }
            $this->setFaqJsonLdFromContentBuilder('post', (int) ($postData['id'] ?? 0));
            return;
        }
        
        $this->jsonLd['article'] = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $this->sanitizeText($postData['nazwa'] ?? ''),
            'description' => $this->meta['description'],
            'image' => $this->getPostImage($postData, $sky),
            'author' => [
                '@type' => 'Person',
                'name' => $postData['autor'] ?? 'Admin'
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $this->config['site_name'],
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => ($sky['sky']['base_url'] ?? '') . '/media/logo.png'
                ]
            ],
            'datePublished' => $this->formatDate($postData['data_dodania'] ?? ''),
            'dateModified' => $this->formatDate($postData['data_edycji'] ?? $postData['data_dodania'] ?? ''),
            'url' => $this->getCanonicalUrl($sky)
        ];
    }
    
    /**
     * Get post image URL with fallback
     */
    /**
     * @param MetaContext $postData
     * @param MetaContext $sky
     */
    private function getPostImage(array $postData, array $sky): string
    {
        if (class_exists('Seo', false)) {
            return Seo::postImage($postData, $sky);
        }

        $baseUrl = $sky['sky']['base_url'] ?? '';
        
        if (!empty($postData['foto'])) {
            return $baseUrl . '/media/artykuly/' . $postData['foto'];
        }
        
        return $this->getDefaultImage($sky);
    }
    
    /**
     * Generate meta description from content
     */
    private function generateDescription(string $content, int $maxLength = 160): string
    {
        if (empty($content)) {
            return $this->meta['description'] ?? '';
        }
        
        // Clean and truncate content
        $description = preg_replace('/\s+/', ' ', strip_tags($content)) ?? '';
        
        if (strlen($description) <= $maxLength) {
            return trim($description);
        }
        
        // Find last complete word within limit
        $truncated = substr($description, 0, $maxLength);
        $lastSpace = strrpos($truncated, ' ');
        
        if ($lastSpace !== false) {
            $truncated = substr($truncated, 0, $lastSpace);
        }
        
        return trim($truncated) . '...';
    }
    
    /**
     * Generate complete meta HTML
     */
    private function generateMetaHtml(): string
    {
        $html = [];
        
        $html[] = '<title>' . htmlspecialchars($this->meta['title'], ENT_QUOTES, 'UTF-8') . '</title>';
        $html[] = '<meta charset="' . $this->meta['charset'] . '">';
        $html[] = '<meta name="viewport" content="' . $this->meta['viewport'] . '">';
        $html[] = '<meta name="description" content="' . htmlspecialchars($this->meta['description'], ENT_QUOTES, 'UTF-8') . '">';
        $html[] = '<meta name="keywords" content="' . htmlspecialchars($this->meta['keywords'], ENT_QUOTES, 'UTF-8') . '">';

        $html[] = '<link rel="shortcut icon" href="/favicon.ico">';
        $html[] = '<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">';
        $html[] = '<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">';
        $html[] = '<link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">';
        $html[] = '<link rel="manifest" href="/site.webmanifest">';

        // Additional meta tags
        foreach ($this->meta as $name => $content) {
            if (!in_array($name, ['title', 'description', 'keywords', 'charset', 'viewport']) && !empty($content)) {
                $html[] = '<meta name="' . $name . '" content="' . htmlspecialchars($content, ENT_QUOTES, 'UTF-8') . '">';
            }
        }
        
        // Open Graph tags
        if ($this->config['enable_open_graph']) {
            foreach ($this->openGraph as $property => $content) {
                if (!empty($content)) {
                    $html[] = '<meta property="' . $property . '" content="' . htmlspecialchars($content, ENT_QUOTES, 'UTF-8') . '">';
                }
            }
        }
        
        // Twitter Card tags
        if ($this->config['enable_twitter_cards']) {
            $this->generateTwitterCards();
            foreach ($this->twitterCard as $name => $content) {
                if (!empty($content)) {
                    $html[] = '<meta name="' . $name . '" content="' . htmlspecialchars($content, ENT_QUOTES, 'UTF-8') . '">';
                }
            }
        }
        
        // JSON-LD structured data
        if ($this->config['enable_json_ld'] && !empty($this->jsonLd)) {
            foreach ($this->jsonLd as $type => $data) {
                $html[] = '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
            }
        }
        
        // Custom meta tags
        foreach ($this->customMeta as $meta) {
            $html[] = $meta;
        }

        if (class_exists('SpeculationRules', false)) {
            $speculationRules = SpeculationRules::renderScript([
                'meta' => $this->meta,
                'current_url' => $this->getCurrentUrl($GLOBALS['sky'] ?? []),
            ]);
            if ($speculationRules !== '') {
                $html[] = $speculationRules;
            }
        }
        
        return implode("\n\t\t", $html);
    }
    
    /**
     * Generate Twitter Card meta tags
     */
    private function generateTwitterCards(): void
    {
        $this->twitterCard = [
            'twitter:card' => 'summary_large_image',
            'twitter:title' => $this->meta['title'] ?? '',
            'twitter:description' => $this->meta['description'] ?? '',
        ];
        
        if (!empty($this->openGraph['og:image'])) {
            $this->twitterCard['twitter:image'] = $this->openGraph['og:image'];
        }
        
        if (!empty($this->config['twitter_handle'])) {
            $this->twitterCard['twitter:site'] = '@' . $this->config['twitter_handle'];
        }
    }
    
    /**
     * Include additional head content based on page type
     */
    public function includeHeadExtras(): void
    {
        global $infosite, $sky;
        
        if (empty($infosite) || empty($sky['design'])) {
            return;
        }
        
        $basePath = 'design/' . $sky['design'] . '/strukture/head/';
        
        // Try specific page first
        $specificFile = $basePath . ($infosite['url_site'] ?? '') . '.php';
        if (file_exists($specificFile)) {
            include_once $specificFile;
            return;
        }
        
        // Fallback to page type
        $typeFile = $basePath . ($infosite['typ_name'] ?? '') . '.php';
        if (file_exists($typeFile)) {
            include_once $typeFile;
        }
    }
    
    /**
     * Include additional footer content based on page type
     */
    public function includeFooterExtras(): void
    {
        global $infosite, $sky;
        
        if (empty($infosite) || empty($sky['design'])) {
            return;
        }
        
        $basePath = 'design/' . $sky['design'] . '/strukture/footer/';
        
        // Try specific page first
        $specificFile = $basePath . ($infosite['url_site'] ?? '') . '.php';
        if (file_exists($specificFile)) {
            include_once $specificFile;
            return;
        }
        
        // Fallback to page type
        $typeFile = $basePath . ($infosite['typ_name'] ?? '') . '.php';
        if (file_exists($typeFile)) {
            include_once $typeFile;
        }
    }
    
    /**
     * Add custom meta tag
     */
    public function addMeta(string $name, string $content, string $type = 'name'): void
    {
        if ($type === 'property') {
            $this->openGraph[$name] = $content;
        } else {
            $this->meta[$name] = $content;
        }
    }
    
    /**
     * Add custom HTML to head
     */
    public function addCustomMeta(string $html): void
    {
        $this->customMeta[] = $html;
    }
    
    /**
     * Set configuration option
     */
    public function setConfig(string $key, mixed $value): void
    {
        $this->config[$key] = $value;
    }
    
    /**
     * Get current meta data
     */
    /** @return array<string, mixed> */
    public function getMetaData(): array
    {
        return [
            'meta' => $this->meta,
            'openGraph' => $this->openGraph,
            'twitterCard' => $this->twitterCard,
            'jsonLd' => $this->jsonLd,
            'config' => $this->config,
        ];
    }
    
    /**
     * Sanitize text for meta tags
     */
    private function sanitizeText(string $text): string
    {
        $text = strip_tags($text);
        $text = preg_replace('/\s+/', ' ', $text) ?? '';
        $text = trim($text);
        
        return $text;
    }

    /** @param list<string> $values */
    private function firstNonEmpty(array $values): string
    {
        foreach ($values as $value) {
            $value = $this->sanitizeText((string) $value);
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    /** @param MetaContext $sky */
    private function getCurrentUrl(array $sky): string
    {
        $currentUrl = trim((string) ($sky['sky']['current'] ?? ''));
        if ($currentUrl !== '') {
            return rtrim($currentUrl, '/');
        }

        $baseUrl = trim((string) ($sky['sky']['base_url'] ?? ''));
        return rtrim($baseUrl, '/');
    }

    /** @param MetaContext $sky */
    private function getCanonicalUrl(array $sky): string
    {
        if (class_exists('Seo', false)) {
            return Seo::canonicalUrl($sky);
        }

        return $this->getCurrentUrl($sky);
    }

    /** @param MetaContext $sky */
    private function getDefaultImage(array $sky): string
    {
        if (class_exists('Seo', false)) {
            return Seo::defaultImage($sky);
        }

        $baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
        $design = trim((string) ($sky['design'] ?? 'tipi'));

        if ($baseUrl === '') {
            return '/design/' . $design . '/images/home/tipi-panel-dashboard.png';
        }

        return $baseUrl . '/design/' . $design . '/images/home/tipi-panel-dashboard.png';
    }

    /**
     * @param MetaContext $infosite
     * @param MetaContext $sky
     */
    private function getPageImage(array $infosite, array $sky): string
    {
        if (class_exists('Seo', false)) {
            return Seo::pageImage($infosite, $sky);
        }

        return $this->getDefaultImage($sky);
    }

    private function setFaqJsonLdFromContentBuilder(string $entityType, int $entityId): void
    {
        if ($entityId <= 0 || !class_exists('Seo', false) || !class_exists('ContentBuilder', false)) {
            return;
        }

        try {
            $state = ContentBuilder::getState($entityType, $entityId);
            $document = is_array($state['document'] ?? null) ? $state['document'] : [];
            $faqItems = Seo::extractFaqItemsFromDocument($document);
            $faqSchema = Seo::faqPageJsonLd($faqItems);
            if ($faqSchema !== null) {
                $this->jsonLd['faq'] = $faqSchema;
            }
        } catch (Throwable $e) {
            $this->logError('FAQ JSON-LD: ' . $e->getMessage());
        }
    }

    /**
     * @param MetaContext $infosite
     * @param MetaContext $parameters
     * @param MetaContext $sky
     */
    private function isHomePage(array $infosite, array $parameters, array $sky): bool
    {
        $urlSite = trim((string) ($infosite['url_site'] ?? ''));
        if (in_array($urlSite, ['index', 'home', 'strona-glowna'], true)) {
            return true;
        }

        $currentUrl = rtrim((string) ($sky['sky']['current'] ?? ''), '/');
        $baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');

        return $currentUrl !== '' && $baseUrl !== '' && $currentUrl === $baseUrl && empty($parameters);
    }

    /** @param MetaContext $infosite */
    private function isContactPage(array $infosite): bool
    {
        $urlSite = trim((string) ($infosite['url_site'] ?? ''));
        $typeName = trim((string) ($infosite['typ_name'] ?? ''));

        return in_array($urlSite, ['kontakt', 'contact'], true) || in_array($typeName, ['kontakt', 'contact'], true);
    }
    
    /**
     * Format date for meta tags
     */
    private function formatDate(string $date): string
    {
        if (empty($date)) {
            return date('c');
        }
        
        try {
            $timestamp = strtotime($date);

            return date('c', $timestamp !== false ? $timestamp : time());
        } catch (Exception $e) {
            return date('c');
        }
    }
    
    /**
     * Log error messages
     */
    private function logError(string $message): void
    {
        $errorMsg = "Head Error: {$message}";
        
        if (class_exists('logger', false)) {
            logger::addEvent(1, __FILE__, __LINE__, $errorMsg);
        } else {
            error_log($errorMsg);
        }
    }
    
    /**
     * Legacy method aliases for backward compatibility
     */
    public function tdkHead(): string
    {
        return $this->buildTdk();
    }
    
    public function headPlus(): void
    {
        $this->includeHeadExtras();
    }
    
    public function footerPlus(): void
    {
        $this->includeFooterExtras();
    }
}
