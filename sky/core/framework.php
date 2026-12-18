<?php

declare(strict_types=1);

/**
 * Modern Framework Class for TIPIcms
 * Optimized version with caching, type safety, and improved performance
 * 
 * @version 2.0
 * @author TIPIcms Team
 */
class Framework
{
    private array $pathCache = [];
    private array $config = [];
    private static ?self $instance = null;
    
    public function __construct(array $config = [])
    {
        $this->config = $config;
        $this->initializeDefaults();
    }
    
    /**
     * Singleton pattern for global access
     */
    public static function getInstance(array $config = []): self
    {
        if (self::$instance === null) {
            self::$instance = new self($config);
        }
        return self::$instance;
    }
    
    /**
     * Initialize default configuration
     */
    private function initializeDefaults(): void
    {
        $this->config = array_merge([
            'design_path' => 'design/',
            'empty_file' => 'design/empty.php',
            'cache_enabled' => true,
            'debug_mode' => defined('TIPI_DEBUG') && TIPI_DEBUG,
        ], $this->config);
    }
    
    /**
     * Find file with fallback mechanism and caching
     */
    private function findFile(string $dest, string $folder, bool $testMode = false, ?string $module = null): ?string
    {
        $module = $module ?? $this->getCurrentModule();
        $cacheKey = "{$dest}|{$folder}|" . ($testMode ? '1' : '0') . '|' . ($module ?? '');
        
        // Return cached result if available
        if ($this->config['cache_enabled'] && isset($this->pathCache[$cacheKey])) {
            return $this->pathCache[$cacheKey];
        }
        
        global $sky;
        $result = null;

        // Strategy 0: Try module-scoped design (tipi/local/<module>/design/...)
        if ($module) {
            $modulePath = "tipi/local/{$module}/design/{$folder}/{$dest}";
            if (file_exists($modulePath)) {
                $result = $modulePath;
            }
        }
        
        // Strategy 1: Try current design
        if ($result === null && !empty($sky['design'])) {
            $path = $this->config['design_path'] . $sky['design'] . '/' . $folder . '/' . $dest;
            if (file_exists($path)) {
                $result = $path;
            }
        }
        
        // Strategy 2: Try fallback design
        if ($result === null && !empty($sky['sky']['design'])) {
            $path = $this->config['design_path'] . $sky['sky']['design'] . '/' . $folder . '/' . $dest;
            if (file_exists($path)) {
                $result = $path;
            }
        }
        
        // Strategy 3: Handle not found
        if ($result === null && !$testMode) {
            $designName = $sky['design'] ?? $sky['sky']['design'] ?? 'unknown';
            $this->logError("File not found: {$designName}/{$folder}/{$dest}");
            $result = $this->config['empty_file'];
        }
        
        // Cache the result
        if ($this->config['cache_enabled']) {
            $this->pathCache[$cacheKey] = $result;
        }
        
        return $result;
    }
    
    /**
     * Include structure file safely
     */
    public function getStructure(string $structure): void
    {
        $filePath = $this->findFile($structure . '.php', 'strukture');
        
        if ($filePath && file_exists($filePath)) {
            include $filePath;
        } else {
            $this->logError("Structure file not found: {$structure}");
        }
    }
    
    /**
     * Get general structure file based on page type
     */
    public function getGS(string $structure): ?string
    {
        global $infosite;
        
        if (empty($infosite['typ_name'])) {
            $this->logError("Missing typ_name in infosite");
            return null;
        }
        
        return $this->findFile(
            $structure . '.php', 
            'strukture/general/' . $infosite['typ_name']
        );
    }
    
    /**
     * Get structure URL with optional test mode
     */
    public function getSURL(string $structure, bool $testMode = false): ?string
    {
        return $this->findFile($structure . '.php', 'strukture', $testMode);
    }
    
    /**
     * Get JavaScript file URL
     */
    public function getJs(string $js): string
    {
        return $this->getAssetUrl($js, 'js');
    }
    
    /**
     * Get vendor file URL
     */
    public function getVendor(string $vendor): string
    {
        return $this->getAssetUrl($vendor, 'vendor');
    }
    
    /**
     * Get CSS file URL
     */
    public function getCss(string $css): string
    {
        return $this->getAssetUrl($css, 'css');
    }
    
    /**
     * Get fonts file URL
     */
    public function getFonts(string $font): string
    {
        return $this->getAssetUrl($font, 'fonts');
    }
    
    /**
     * Get image file URL
     */
    public function getImage(string $image): string
    {
        return $this->getAssetUrl($image, 'images');
    }

    /**
     * Zwraca URL obrazu z motywu z preferowanym formatem nowoczesnym (WebP/AVIF).
     */
    public function getModernImage(string $image): string
    {
        return $this->modernizeAssetUrl($this->getImage($image));
    }

    /**
     * Podaje gotowy wariant WebP/AVIF obrazu, gdy przeglądarka go obsługuje.
     * Warianty tworzą galeria i `sky/cli/media_pipeline.php` - nie samo żądanie.
     */
    public function modernizeAssetUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '' || preg_match('/\.(svg|webp|avif)$/i', $url) === 1) {
            return $url;
        }

        if (!class_exists('webp', false)) {
            require_once __DIR__ . '/webp.php';
        }

        global $sky;
        $baseHost = (string) parse_url((string) ($sky['sky']['base_url'] ?? ''), PHP_URL_HOST);

        try {
            return (new webp())->toReady($url, $baseHost !== '' ? array($baseHost) : array());
        } catch (\Throwable $e) {
            error_log('modernizeAssetUrl: ' . $e->getMessage());
            return $url;
        }
    }

    /**
     * Atrybuty src, srcset i sizes dla znacznika <img> (z escapowaniem).
     * Dla obrazów zewnętrznych i nieobsługiwanych zwraca samo src.
     */
    public function responsiveImage(string $url, string $sizes = '100vw'): string
    {
        $src = $this->modernizeAssetUrl($url);
        $attributes = 'src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"';
        $srcset = $this->responsiveSrcset($url);
        if ($srcset === '') {
            return $attributes;
        }

        return $attributes . ' srcset="' . htmlspecialchars($srcset, ENT_QUOTES, 'UTF-8') . '"'
            . ' sizes="' . htmlspecialchars($sizes, ENT_QUOTES, 'UTF-8') . '"';
    }

    public function responsiveSrcset(string $url): string
    {
        if (!class_exists(\Tipi\Media\ResponsiveImage::class)) {
            $path = dirname(__DIR__, 2) . '/src/Tipi/Media/ResponsiveImage.php';
            if (!is_file($path)) {
                return '';
            }
            require_once $path;
        }

        $root = defined('ROOT_DIR') ? (string) ROOT_DIR : dirname(__DIR__, 2);

        // Optymalizacja obrazu nigdy nie może przerwać renderowania strony.
        try {
            return (new \Tipi\Media\ResponsiveImage($root))
                ->srcset($url, (string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        } catch (\Throwable $e) {
            error_log('responsiveSrcset: ' . $e->getMessage());
            return '';
        }
    }

    /**
     * Ładuje arkusz CSS asynchronicznie (bez blokowania renderowania).
     */
    public function getAsyncCss(string $css): string
    {
        $url = htmlspecialchars($this->getCss($css), ENT_QUOTES, 'UTF-8');

        return '<link rel="preload" href="' . $url . '" as="style" onload="this.onload=null;this.rel=\'stylesheet\'">'
            . "\n" . '<noscript><link rel="stylesheet" href="' . $url . '"></noscript>';
    }
    
    /**
     * Generic asset URL generator
     */
    private function getAssetUrl(string $asset, string $type): string
    {
        global $sky;
        
        $baseUrl = $sky['sky']['base_url'] ?? '';
        $filePath = $this->findFile($asset, $type);
        
        if ($filePath === null) {
            $this->logError("Asset not found: {$type}/{$asset}");
            return $baseUrl . '/' . $this->config['empty_file'];
        }
        
        return $baseUrl . '/' . $filePath;
    }
    
    /**
     * Perform HTTP redirect with optional status code
     */
    public function redirect(string $url, ?string $statusCode = null): never
    {
        // Validate URL
        if (empty($url)) {
            throw new InvalidArgumentException('Redirect URL cannot be empty');
        }
        
        // Set status code
        if ($statusCode === '301') {
            http_response_code(301);
        }
        
        // Perform redirect
        header("Location: " . $url);
        exit();
    }
    
    /**
     * Get general page file with intelligent fallback
     */
    public function getGeneral(array $infosite): ?string
    {
        if (empty($infosite)) {
            $this->logError("Empty infosite array provided");
            return null;
        }
        
        // Strategy 1: Try specific URL
        if (!empty($infosite['url_site'])) {
            $file = $this->getSURL('general/' . $infosite['url_site'], true);
            if ($file && file_exists($file)) {
                return $this->getSURL('general/' . $infosite['url_site']);
            }
        }

        $shouldTryNameTemplate = (
            (($infosite['typ_name'] ?? '') === 'other')
            || in_array((string) ($infosite['url_site'] ?? ''), ['home', 'index'], true)
        );

        if ($shouldTryNameTemplate && !empty($infosite['name_site'])) {
            $nameSlug = Wind::CreoLink((string) $infosite['name_site']);
            if ($nameSlug !== '') {
                $file = $this->getSURL('general/' . $nameSlug, true);
                if ($file && file_exists($file)) {
                    return $this->getSURL('general/' . $nameSlug);
                }
            }
        }
        
        // Strategy 2: Try page type
        if (!empty($infosite['typ_name'])) {
            $file = $this->getSURL('general/' . $infosite['typ_name'], true);
            if ($file && file_exists($file)) {
                return $this->getSURL('general/' . $infosite['typ_name']);
            }
        }
        
        // Strategy 3: Fallback to 404
        return $this->getSURL('general/404');
    }
    
    /**
     * Get column file for specific page
     */
    public function getColumn(array $infosite, string $column): ?string
    {
        if (empty($infosite['url_site']) || empty($column)) {
            return null;
        }
        
        $columnFile = 'column-' . $column . '/' . $infosite['url_site'];
        
        if ($this->getSURL($columnFile, true)) {
            return $this->getSURL($columnFile);
        }
        
        return null;
    }
    
    /**
     * Clear path cache
     */
    public function clearCache(): void
    {
        $this->pathCache = [];
    }
    
    /**
     * Get cache statistics
     */
    public function getCacheStats(): array
    {
        return [
            'cached_paths' => count($this->pathCache),
            'cache_enabled' => $this->config['cache_enabled'],
            'paths' => $this->config['debug_mode'] ? array_keys($this->pathCache) : []
        ];
    }
    
    /**
     * Set configuration option
     */
    public function setConfig(string $key, mixed $value): void
    {
        $this->config[$key] = $value;
    }
    
    /**
     * Get configuration option
     */
    public function getConfig(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }
    
    /**
     * Check if file exists in design structure
     */
    public function fileExists(string $dest, string $folder): bool
    {
        return $this->findFile($dest, $folder, true) !== null;
    }
    
    /**
     * Get all available designs
     */
    public function getAvailableDesigns(): array
    {
        $designs = [];
        $designPath = $this->config['design_path'];
        
        if (is_dir($designPath)) {
            $directories = scandir($designPath);
            foreach ($directories as $dir) {
                if ($dir !== '.' && $dir !== '..' && is_dir($designPath . $dir)) {
                    $designs[] = $dir;
                }
            }
        }
        
        return $designs;
    }

    /**
     * Resolve current module name from infosite
     */
    private function getCurrentModule(): ?string
    {
        global $infosite;

        if (!empty($infosite['typ_name'])) {
            return preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$infosite['typ_name']);
        }

        return null;
    }
    
    /**
     * Log error messages
     */
    private function logError(string $message): void
    {
        $errorMsg = "Framework Error: {$message}";
        
        // Log to TIPIcms logger if available
        if (class_exists('logger', false)) {
            logger::addEvent(1, __FILE__, __LINE__, $errorMsg);
        } else {
            error_log($errorMsg);
        }
        
        // In debug mode, show errors
        if ($this->config['debug_mode']) {
            echo $errorMsg . "\n";
        }
    }
    
    /**
     * Validate infosite array structure
     */
    private function validateInfosite(array $infosite): bool
    {
        $requiredKeys = ['url_site', 'typ_name'];
        
        foreach ($requiredKeys as $key) {
            if (!isset($infosite[$key])) {
                $this->logError("Missing required infosite key: {$key}");
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Magic method for backward compatibility with legacy properties
     */
    public function __get(string $name): mixed
    {
        switch ($name) {
            case 'getff':
                return $this->pathCache;
            case 'levelmenu':
                return null;
            default:
                $this->logError("Accessing undefined property: {$name}");
                return null;
        }
    }
    
    /**
     * Debug information
     */
    public function getDebugInfo(): array
    {
        return [
            'class' => self::class,
            'config' => $this->config,
            'cache_stats' => $this->getCacheStats(),
            'available_designs' => $this->getAvailableDesigns(),
        ];
    }
}
