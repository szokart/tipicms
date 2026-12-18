<?php
/**
 * TIPIcms Index Core Class - Modernized Version
 * Główna klasa zarządzająca routingiem i strukturą strony
 * 
 * @version 2.0
 * @author TIPIcms Team
 * @since PHP 8.1
 */

class SiteIndex
{
    // Cache dla danych
    private static array $homeSiteCache = [];
    private static array $typNameCache = [];
    private static array $menuFamilyCache = [];
    
    // Właściwości klasy
    private array $parsedAddress = [];
    private ?string $frameworkPath = null;
    
    // Stałe konfiguracyjne
    private const DEFAULT_LAYOUT = 'col1';
    private const ERROR_TYPE_ID = 6;
    private const DEFAULT_HOME_LAYOUT = 'col1';

    /**
     * Pobiera URL strony głównej z cache
     * Przyjmuje string (URL) lub int (ID) - wartość home_site z tabeli sky
     *
     * @param string|int $id URL lub ID strony głównej
     * @return string URL strony głównej
     */
    private static function getHomeSite(string|int $id): string
    {
        $cacheKey = (string) $id;
        if (isset(self::$homeSiteCache[$cacheKey])) {
            return self::$homeSiteCache[$cacheKey];
        }

        // Jeśli $id to string (URL) - zwracamy wprost, nie szukamy w DB
        if (is_string($id) && !is_numeric($id)) {
            self::$homeSiteCache[$cacheKey] = $id;
            return $id;
        }

        try {
            $result = Db::select('root', "id = ?", "url", null, "1", [(int) $id]);

            while ($row = Db::fetch($result)) {
                self::$homeSiteCache[$cacheKey] = $row['url'];
                logger::addEvent(1, __FILE__, __LINE__, "Załadowano URL strony głównej: {$row['url']}");
                return $row['url'];
            }

        } catch (Exception $e) {
            logger::addEvent(3, __FILE__, __LINE__, "Błąd pobierania strony głównej: " . $e->getMessage());
        }

        self::$homeSiteCache[$cacheKey] = '';
        return '';
    }
    
    /**
     * Parsuje i analizuje adres URL z zaawansowanymi funkcjami
     * 
     * @param string $address Pełny adres URL
     * @return array Sparsowany adres jako tablica segmentów
     */
    private function parseAddress(string $address): array
    {
        global $sky;
        
        try {
            // Obsługa przekierowań .html
            if (str_ends_with($address, '.html')) {
                $cleanAddress = str_replace('.html', '', $address);
                Wind::redirect($cleanAddress);
            }
            
            // Usuń bazowy URL
            $address = str_replace($sky['sky']['base_url'] ?? '', '', $address);
            
            // Wyodrębnij parametry GET
            $urlParts = explode('?', ltrim($address, '/'));
            $pathParts = explode('/', $urlParts[0]);
            
            $parsedSegments = [];
            
            foreach ($pathParts as $segment) {
                $segmentParts = explode('.', $segment);
                $cleanSegment = trim($segmentParts[0]);
                
                if (!empty($cleanSegment)) {
                    $parsedSegments[] = $cleanSegment;
                }
            }
            
            // Jeśli brak segmentów, użyj strony głównej
            if (empty($parsedSegments)) {
                $homeId = $sky['home_site'] ?? 1;
                $homeSite = self::getHomeSite($homeId);
                if (!empty($homeSite)) {
                    $parsedSegments[] = $homeSite;
                }
            }
            
            $this->parsedAddress = $parsedSegments;
            
            logger::addEvent(1, __FILE__, __LINE__, "Sparsowano adres: " . implode('/', $parsedSegments));
            
            return $parsedSegments;
            
        } catch (Exception $e) {
            logger::addEvent(3, __FILE__, __LINE__, "Błąd parsowania adresu: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Pobiera podstawowe informacje o stronie z zaawansowanym routingiem
     * 
     * @return array Informacje o aktualnej stronie
     */
    public function getInfosite(): array
    {
        global $sky;
        
        try {
            // Inicjalizacja domyślnych wartości
            $infosite = [
                'typ_site' => self::ERROR_TYPE_ID,
                'poziom' => 0,
                'layout' => $sky['layout'] ?? self::DEFAULT_LAYOUT,
                'current' => $this->getCurrentURL(),
                'id_site' => 0,
                'name_site' => 'Błąd 404',
                'url_site' => 'error',
                'typ_name' => 'error',
                'family' => [],
                'tytul_meta' => '',
                'slowa_meta' => '',
                'opis_meta' => '',
                'seo_noindex' => 0,
                'og_image' => '',
            ];
            
            $parsedAddress = $this->parseAddress($infosite['current']);
            $activeTypes = $this->getActiveTypes();
            
            if (empty($activeTypes)) {
                logger::addEvent(2, __FILE__, __LINE__, "Brak aktywnych typów stron");
                return $infosite;
            }
            
            // Szukaj pasującej strony w hierarchii
            $foundSite = $this->findMatchingSite($parsedAddress, $activeTypes);
            
            if ($foundSite) {
                $infosite = array_merge($infosite, $foundSite);
                $infosite['family'] = $this->getMenuFamily($foundSite['parents'] ?? 0, $foundSite['poziom'] ?? 0);
                $infosite['typ_name'] = $this->getTypeName($foundSite['typ_site']);
                
                logger::addEvent(1, __FILE__, __LINE__, "Znaleziono stronę: {$foundSite['name_site']}");
            } else {
                logger::addEvent(2, __FILE__, __LINE__, "Nie znaleziono pasującej strony, wyświetlam 404");
            }
            
            return $infosite;
            
        } catch (Exception $e) {
            logger::addEvent(3, __FILE__, __LINE__, "Błąd w getInfosite: " . $e->getMessage());
            
            // Fallback w przypadku błędu
            return [
                'typ_site' => self::ERROR_TYPE_ID,
                'poziom' => 0,
                'layout' => self::DEFAULT_LAYOUT,
                'current' => $_SERVER['REQUEST_URI'] ?? '',
                'id_site' => 0,
                'name_site' => 'Błąd systemu',
                'url_site' => 'error',
                'typ_name' => 'error',
                'family' => []
            ];
        }
    }
    
    /**
     * Pobiera aktualny URL z obsługą HTTPS
     * 
     * @return string Pełny URL aktualnej strony
     */
    private function getCurrentURL(): string
    {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        
        return "{$protocol}://{$host}{$uri}";
    }
    
    /**
     * Pobiera listę aktywnych typów stron
     * 
     * @return array Lista ID aktywnych typów
     */
    private function getActiveTypes(): array
    {
        static $activeTypesCache = null;
        
        if ($activeTypesCache !== null) {
            return $activeTypesCache;
        }
        
        try {
            $activeTypes = [];
            $result = Db::select(
                'tipi_modules',
                "status = ? AND typ_id IS NOT NULL",
                "typ_id",
                null,
                null,
                ['active']
            );
            
            while ($row = Db::fetch($result)) {
                $activeTypes[] = (int) $row['typ_id'];
            }

            $activeTypesCache = $activeTypes;
            logger::addEvent(1, __FILE__, __LINE__, "Załadowano aktywne typy: " . implode(',', $activeTypes));
            
            return $activeTypes;
            
        } catch (Exception $e) {
            logger::addEvent(3, __FILE__, __LINE__, "Błąd pobierania aktywnych typów: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Znajduje pasującą stronę w hierarchii adresów
     * 
     * @param array $addressSegments Segmenty adresu
     * @param array $activeTypes Lista aktywnych typów
     * @return array|null Dane znalezionej strony lub null
     */
    private function findMatchingSite(array $addressSegments, array $activeTypes): ?array
    {
        if (empty($addressSegments) || empty($activeTypes)) {
            return null;
        }
        
        $activeTypesStr = implode(',', $activeTypes);
        $foundSite = null;
        
        // Zgodnie z logiką starej klasy - przeszukaj wszystkie segmenty
        // i zapisz ostatnią znalezioną stronę (najgłębszy poziom)
        for ($level = 0; $level < count($addressSegments); $level++) {
            if (!isset($addressSegments[$level]) || empty($addressSegments[$level])) {
                continue;
            }
            
            $segment = $addressSegments[$level];
            
            try {
                $result = Db::select(
                    'root', 
                    "url = ? AND typ IN ({$activeTypesStr})", 
                    "*", 
                    null, 
                    "1", 
                    [$segment]
                );
                
                while ($row = Db::fetch($result)) {
                    // Zapisz znalezioną stronę (nadpisze poprzednią jeśli była)
                    $foundSite = [
                        'typ_site' => (int) $row['typ'],
                        'url_site' => $row['url'],
                        'layout' => $row['layout'] ?: self::DEFAULT_LAYOUT,
                        'id_site' => (int) $row['id'],
                        'name_site' => $row['nazwa'],
                        'parents' => (int) $row['rodzic'],
                        'poziom' => $level,
                        'tytul_meta' => $row['tytul_meta'] ?? '',
                        'slowa_meta' => $row['slowa_meta'] ?? '',
                        'opis_meta' => $row['opis_meta'] ?? '',
                        'seo_noindex' => (int) ($row['seo_noindex'] ?? 0),
                        'og_image' => (string) ($row['og_image'] ?? ''),
                    ];
                }
                
            } catch (Exception $e) {
                logger::addEvent(2, __FILE__, __LINE__, "Błąd szukania strony '{$segment}': " . $e->getMessage());
            }
        }
        
        return $foundSite;
    }
    
    /**
     * Pobiera nazwę typu strony z cache
     * 
     * @param int $typeId ID typu strony
     * @return string Nazwa typu
     */
    private function getTypeName(int $typeId): string
    {
        if (isset(self::$typNameCache[$typeId])) {
            return self::$typNameCache[$typeId];
        }
        
        try {
            $result = Db::select('tipi_modules', "typ_id = ?", "name", null, "1", [$typeId]);
            
            while ($row = Db::fetch($result)) {
                self::$typNameCache[$typeId] = $row['name'];
                return $row['name'];
            }

        } catch (Exception $e) {
            logger::addEvent(2, __FILE__, __LINE__, "Błąd pobierania nazwy typu {$typeId}: " . $e->getMessage());
        }
        
        self::$typNameCache[$typeId] = 'unknown';
        return 'unknown';
    }
    
    /**
     * Pobiera dane designu strony z enhanced fallbacks
     * 
     * @param array $infosite Informacje o stronie
     * @return array Zaktualizowane informacje z danymi designu
     */
    public function getDesign(array $infosite): array
    {
        global $sky;
        
        try {
            // Ustaw domyślny layout
            $infosite['layout'] = $sky['layout'] ?? self::DEFAULT_LAYOUT;
            
            if (!empty($infosite['id_site'])) {
                $result = Db::select('root', "id = ?", "*", null, "1", [$infosite['id_site']]);
                
                while ($row = Db::fetch($result)) {
                    // Aktualizuj meta dane
                    $infosite['tytul_meta'] = $row['tytul_meta'] ?: ($sky['meta_title'] ?? '');
                    $infosite['slowa_meta'] = $row['slowa_meta'] ?? '';
                    $infosite['opis_meta'] = $row['opis_meta'] ?? '';
                    $infosite['seo_noindex'] = (int) ($row['seo_noindex'] ?? 0);
                    $infosite['og_image'] = (string) ($row['og_image'] ?? '');
                    $infosite['parents'] = (int) ($row['rodzic'] ?? 0);
                    
                    // Layout strony
                    if (!empty($row['layout'])) {
                        $infosite['layout'] = $row['layout'];
                    }
                }
            }
            
            // Design site
            $infosite['design_site'] = $sky['design'] ?? $sky['sky']['design'] ?? 'default';
            
            logger::addEvent(1, __FILE__, __LINE__, "Załadowano design: {$infosite['design_site']}");
            
            return $infosite;
            
        } catch (Exception $e) {
            logger::addEvent(3, __FILE__, __LINE__, "Błąd w getDesign: " . $e->getMessage());
            return $infosite;
        }
    }
    
    /**
     * Znajduje ścieżkę do framework z hierarchią fallbacks
     * 
     * @param array $infosite Informacje o stronie
     * @return string Ścieżka do pliku framework
     */
    public function framework(array $infosite): string
    {
        global $sky;
        
        if ($this->frameworkPath !== null) {
            return $this->frameworkPath;
        }
        
        $design = $sky['design'] ?? 'default';
        $baseDesign = $sky['sky']['design'] ?? 'default';
        $layout = $infosite['layout'] ?? self::DEFAULT_LAYOUT;
        $urlSite = $infosite['url_site'] ?? '';
        $typeSite = $infosite['typ_site'] ?? self::ERROR_TYPE_ID;
        
        // Hierarchia szukania framework (od najbardziej specyficznego do ogólnego)
        $frameworkPaths = [
            "design/{$design}/framework/{$urlSite}.php",              // Specyficzny URL w aktualnym designie
            "design/{$baseDesign}/framework/{$urlSite}.php",          // Specyficzny URL w base designie
            "design/{$design}/framework/{$typeSite}.php",             // Typ strony w aktualnym designie
            "design/{$baseDesign}/framework/{$typeSite}.php",         // Typ strony w base designie
            "design/{$design}/framework/{$layout}.php",               // Layout w aktualnym designie
            "design/{$baseDesign}/framework/{$layout}.php",           // Layout w base designie
            "design/{$design}/framework/base.php",                    // Base framework w aktualnym designie
            "design/{$baseDesign}/framework/base.php"                 // Base framework w base designie
        ];
        
        foreach ($frameworkPaths as $path) {
            if (file_exists($path)) {
                $this->frameworkPath = $path;
                logger::addEvent(1, __FILE__, __LINE__, "Znaleziono framework: {$path}");
                return $path;
            }
        }
        
        // Fallback - jeśli nic nie znaleziono
        $fallbackPath = "design/default/framework/base.php";
        logger::addEvent(2, __FILE__, __LINE__, "Nie znaleziono framework, używam fallback: {$fallbackPath}");
        
        $this->frameworkPath = $fallbackPath;
        return $fallbackPath;
    }
    
    /**
     * Pobiera rodzinę stron (hierarchię) z cache
     * 
     * @param int $parentId ID rodzica
     * @param int $level Poziom zagnieżdżenia
     * @return array Tablica ID stron w hierarchii
     */
    private function getMenuFamily(int $parentId, int $level): array
    {
        $cacheKey = "{$parentId}_{$level}";
        
        if (isset(self::$menuFamilyCache[$cacheKey])) {
            return self::$menuFamilyCache[$cacheKey];
        }
        
        $family = [];
        
        if ($level > 0) {
            try {
                $currentParent = $parentId;
                
                for ($i = 0; $i <= $level; $i++) {
                    $result = Db::select('root', "id = ?", "id, rodzic", null, "1", [$currentParent]);
                    
                    while ($row = Db::fetch($result)) {
                        $family[] = (int) $row['id'];
                        $currentParent = (int) $row['rodzic'];
                    }
                    
                    if ($currentParent === 0) {
                        break;
                    }
                }
                
            } catch (Exception $e) {
                logger::addEvent(2, __FILE__, __LINE__, "Błąd pobierania rodziny menu: " . $e->getMessage());
            }
        }
        
        self::$menuFamilyCache[$cacheKey] = $family;
        return $family;
    }
    
    /**
     * Pobiera parametry URL z zaawansowanym parsowaniem
     * 
     * @param array $infosite Informacje o stronie
     * @return array Parametry URL
     */
    public function getParameters(array $infosite): array
    {
        try {
            $urlSegments = $this->parseAddress($_SERVER['REQUEST_URI'] ?? '');
            $siteLevel = $infosite['poziom'] ?? 0;
            $parameters = [];
            
            // Pobierz parametry po segmencie strony
            for ($i = ($siteLevel + 1); $i < count($urlSegments); $i++) {
                if (!empty($urlSegments[$i])) {
                    $parameters[] = $urlSegments[$i];
                }
            }
            
            // Jeśli brak parametrów, dodaj null dla kompatybilności
            if (empty($parameters)) {
                $parameters[] = null;
            }
            
            logger::addEvent(1, __FILE__, __LINE__, "Pobrano parametry: " . implode(', ', array_filter($parameters)));
            
            return $parameters;
            
        } catch (Exception $e) {
            logger::addEvent(2, __FILE__, __LINE__, "Błąd pobierania parametrów: " . $e->getMessage());
            return [null];
        }
    }
    
    /**
     * Sprawdza czy strona istnieje w systemie
     * 
     * @param string $url URL strony do sprawdzenia
     * @return bool Czy strona istnieje
     */
    public function pageExists(string $url): bool
    {
        try {
            $activeTypes = $this->getActiveTypes();
            if ($activeTypes === []) {
                return false;
            }

            $activeTypesStr = implode(',', $activeTypes);
            $result = Db::select('root', "url = ? AND typ IN ({$activeTypesStr})", "id", null, "1", [$url]);
            
            while ($row = Db::fetch($result)) {
                return true;
            }
            
            return false;
            
        } catch (Exception $e) {
            logger::addEvent(2, __FILE__, __LINE__, "Błąd sprawdzania istnienia strony: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Generuje sitemap podstawowy
     * 
     * @return array Lista wszystkich aktywnych stron
     */
    public function generateSitemap(): array
    {
        try {
            $sitemap = [];
            $activeTypes = $this->getActiveTypes();
            
            if (empty($activeTypes)) {
                return $sitemap;
            }
            
            $activeTypesStr = implode(',', $activeTypes);
            $result = Db::select('root', "typ IN ({$activeTypesStr})", "url, nazwa, typ", "nazwa ASC");
            
            while ($row = Db::fetch($result)) {
                $sitemap[] = [
                    'url' => $row['url'],
                    'title' => $row['nazwa'],
                    'type' => $this->getTypeName((int) $row['typ'])
                ];
            }
            
            logger::addEvent(1, __FILE__, __LINE__, "Wygenerowano sitemap z " . count($sitemap) . " stronami");
            
            return $sitemap;
            
        } catch (Exception $e) {
            logger::addEvent(2, __FILE__, __LINE__, "Błąd generowania sitemap: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Czyści wszystkie cache
     */
    public static function clearCache(): void
    {
        self::$homeSiteCache = [];
        self::$typNameCache = [];
        self::$menuFamilyCache = [];
        logger::addEvent(1, __FILE__, __LINE__, 'Cache klasy SiteIndex został wyczyszczony');
    }
    
    /**
     * Zwraca statystyki cache
     * 
     * @return array Statystyki cache
     */
    public static function getCacheStats(): array
    {
        return [
            'home_site_cache_size' => count(self::$homeSiteCache),
            'type_name_cache_size' => count(self::$typNameCache),
            'menu_family_cache_size' => count(self::$menuFamilyCache),
            'total_cached_items' => count(self::$homeSiteCache) + count(self::$typNameCache) + count(self::$menuFamilyCache)
        ];
    }
}

// Klasa kompatybilności wstecznej
if (!class_exists('Index')) {
    class Index extends SiteIndex
    {
        // Dziedziczenie wszystkich metod z klasy SiteIndex
    }
}
