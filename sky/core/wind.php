<?php
/**
 * TIPIcms Wind Utility Class - Modernized Version
 * Klasa narzÄ™dziowa z funkcjami pomocniczymi systemu TIPIcms
 * 
 * @version 2.0
 * @author TIPIcms Team
 * @since PHP 8.1
 *
 * @phpstan-type SkyConfig array<string, mixed>
 */

class Wind
{
    // Cache dla konfiguracji
    /** @var array<string, SkyConfig> */
    private static array $configCache = [];
    private static ?bool $cmsSettingsAvailable = null;
    
    // Cache dla media
    /** @var array<string, string> */
    private static array $mediaCache = [];
    private static ?string $lastMailError = null;

    public static function getLastMailError(): ?string
    {
        return self::$lastMailError;
    }
    
    // Mapa polskich znakow (unicode escapes - odporny na kodowanie pliku zrodlowego)
    private const POLISH_CHARS = [
        "\u{0105}", "\u{0119}", 'e', "\u{015B}", "\u{0107}", "\u{017C}", "\u{017A}", "\u{00F3}", "\u{0142}", "\u{0144}", 'i',
        "\u{0104}", "\u{0118}", "\u{015A}", "\u{0106}", "\u{017B}", "\u{0179}", "\u{00D3}", "\u{0141}", "\u{0143}",
    ];
    
    private const POLISH_REPLACEMENTS = [
        'a', 'e', 'e', 's', 'c', 'z', 'z', 'o', 'l', 'n', 'i',
        'a', 'e', 's', 'c', 'z', 'z', 'o', 'l', 'n'
    ];

    private const CONFIG_KEY_ALIASES = [
        'smtp_login' => ['smtp_login', 'smtp_user'],
        'smtp_user' => ['smtp_user', 'smtp_login'],
        'smtp_mail' => ['smtp_mail', 'smtp_from'],
        'smtp_from' => ['smtp_from', 'smtp_mail'],
        'analitics' => ['analitics', 'ga_code'],
        'ga_code' => ['ga_code', 'analitics'],
        'facebook' => ['facebook', 'facebook_url'],
        'facebook_url' => ['facebook_url', 'facebook'],
        'twitter' => ['twitter', 'twitter_url'],
        'twitter_url' => ['twitter_url', 'twitter'],
        'googleplus' => ['googleplus', 'googleplus_url'],
        'googleplus_url' => ['googleplus_url', 'googleplus'],
    ];

    private const SKY_DEFAULTS = [
        'layout' => '',
        'design' => '',
        'home_site' => '',
        'meta_title' => '',
        'meta_keywords' => '',
        'meta_desc' => '',
        'global_robots_noindex_nofollow' => '0',
        'site_email' => '',
        'contact_address' => '',
        'contact_phone' => '',
        'contact_nip' => '',
        'contact_regon' => '',
        'smtp_host' => '',
        'smtp_port' => '587',
        'smtp_login' => '',
        'smtp_user' => '',
        'smtp_pass' => '',
        'smtp_mail' => '',
        'smtp_from' => '',
        'analitics' => '',
        'ga_code' => '',
        'copyright' => '',
        'facebook' => '',
        'facebook_url' => '',
        'twitter' => '',
        'twitter_url' => '',
        'googleplus' => '',
        'googleplus_url' => '',
    ];

    /** @return list<string> */
    private static function getConfigAliases(string $key): array
    {
        if (isset(self::CONFIG_KEY_ALIASES[$key])) {
            return self::CONFIG_KEY_ALIASES[$key];
        }

        return [$key];
    }

    private static function hasCmsSettingsTable(): bool
    {
        if (self::$cmsSettingsAvailable !== null) {
            return self::$cmsSettingsAvailable;
        }

        try {
            $columns = Db::getTableColumns('cms_settings');
            self::$cmsSettingsAvailable = !empty($columns);
        } catch (Throwable $e) {
            self::$cmsSettingsAvailable = false;
        }

        return self::$cmsSettingsAvailable;
    }

    /** @return array<string, mixed> */
    private static function loadCmsSettingsValues(): array
    {
        if (!self::hasCmsSettingsTable()) {
            return [];
        }

        $cacheKey = 'cms_settings_core_values';
        if (isset(self::$configCache[$cacheKey])) {
            return self::$configCache[$cacheKey];
        }

        $loadConfig = static function () use ($cacheKey): array {
            $config = [];

            try {
                $result = Db::select('cms_settings', ['scope' => 'core'], '*', '`key` ASC');
                while ($row = Db::fetch($result)) {
                    $key = (string) ($row['key'] ?? '');
                    if ($key === '') {
                        continue;
                    }
                    $config[$key] = (string) ($row['value'] ?? '');
                }
                Db::close();
            } catch (Throwable $e) {
                logger::addEvent(2, __FILE__, __LINE__, 'Blad ladowania cms_settings: ' . $e->getMessage());
                return [];
            }

            self::$configCache[$cacheKey] = $config;
            return $config;
        };

        try {
            $config = \Tipi\Cache::config($cacheKey, 300, $loadConfig, ['config', 'settings']);
        } catch (Throwable $e) {
            $config = $loadConfig();
        }

        self::$configCache[$cacheKey] = $config;
        return $config;
    }

    /**
     * @param SkyConfig $config
     * @return SkyConfig
     */
    private static function mergeConfigAliases(array $config): array
    {
        $config = array_merge(self::SKY_DEFAULTS, $config);

        foreach (self::CONFIG_KEY_ALIASES as $targetKey => $aliases) {
            if (trim((string) ($config[$targetKey] ?? '')) !== '') {
                continue;
            }

            foreach ($aliases as $alias) {
                if (isset($config[$alias]) && trim((string) $config[$alias]) !== '') {
                    $config[$targetKey] = (string) $config[$alias];
                    break;
                }
            }
        }

        return $config;
    }

    /** @param list<string> $keys */
    private static function getConfigValue(array $keys): ?string
    {
        $config = self::getSky();

        foreach ($keys as $key) {
            if (isset($config[$key]) && trim((string) $config[$key]) !== '') {
                return trim((string) $config[$key]);
            }
        }

        foreach ($keys as $key) {
            $value = self::getInfo($key);
            if ($value !== null && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    private static function getSmtpConfig(): array
    {
        $host = self::getConfigValue(['smtp_host']) ?? '';
        $port = self::getConfigValue(['smtp_port']) ?? '';
        $user = self::getConfigValue(['smtp_login', 'smtp_user']) ?? '';
        $pass = self::getConfigValue(['smtp_pass']) ?? '';
        $from = self::getConfigValue(['smtp_mail', 'smtp_from']) ?? '';
        $secure = '';

        if (stripos($host, 'ssl://') === 0) {
            $secure = 'ssl';
            $host = substr($host, 6);
        } elseif (stripos($host, 'tls://') === 0) {
            $secure = 'tls';
            $host = substr($host, 6);
        }

        if ($port === '' || !ctype_digit((string) $port)) {
            $port = '587';
        }

        if ($secure === '') {
            if ((int) $port === 465) {
                $secure = 'ssl';
            } elseif ((int) $port === 587) {
                $secure = 'tls';
            }
        }

        return [
            'host' => trim($host),
            'port' => (int) $port,
            'user' => trim($user),
            'pass' => $pass,
            'from' => trim($from),
            'secure' => $secure,
        ];
    }

    /**
     * @param array<string, mixed> $mailData
     * @param array<string, mixed> $smtpConfig
     */
    private static function sendWithMailer(array $mailData, array $smtpConfig): bool
    {
        $sender = filter_var($smtpConfig['from'], FILTER_VALIDATE_EMAIL)
            ? $smtpConfig['from']
            : $mailData['nadawca'];
        $replyTo = $mailData['reply_to'] ?? $mailData['nadawca'];
        $fromName = $mailData['from_name'] ?? (self::getConfigValue(['site_name']) ?? 'TIPIcms');
        $htmlContent = !empty($mailData['skip_template'])
            ? (string) $mailData['tresc']
            : self::createEmailTemplate($mailData['tytul'], $mailData['tresc']);
        $plainText = trim((string) ($mailData['body_text'] ?? ''));
        if ($plainText === '') {
            $plainText = trim(html_entity_decode(strip_tags(str_replace(
                ['<br>', '<br/>', '<br />'],
                "\n",
                $mailData['tresc']
            )), ENT_QUOTES, 'UTF-8'));
        }

        try {
            $mailer = new PHPMailer(true);
            $mailer->CharSet = 'UTF-8';
            $mailer->Encoding = 'base64';
            $mailer->isHTML(true);
            $mailer->Subject = $mailData['tytul'];
            $mailer->Body = $htmlContent;
            $mailer->AltBody = $plainText;
            $mailer->setFrom($sender, $fromName);

            if (filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                $mailer->addReplyTo($replyTo);
            }

            $mailer->addAddress($mailData['odbiorca']);
            foreach ((array) ($mailData['headers'] ?? []) as $name => $value) {
                if ($name === 'X-Mailer') {
                    $mailer->XMailer = (string) $value;
                } elseif (in_array($name, ['List-Unsubscribe', 'List-Unsubscribe-Post', 'Precedence', 'Auto-Submitted', 'X-Campaign-Id', 'X-Campaign-ID'], true)) {
                    $mailer->addCustomHeader((string) $name, (string) $value);
                }
            }
            foreach ((array) ($mailData['attachments'] ?? []) as $file) {
                $path = is_array($file) ? (string) ($file['path'] ?? '') : (string) $file;
                $name = is_array($file) ? (string) ($file['name'] ?? '') : '';
                $mailer->addAttachment($path, $name);
            }
            if ($smtpConfig['host'] !== '') {
                $mailer->isSMTP();
                $mailer->Host = $smtpConfig['host'];
                $mailer->Port = $smtpConfig['port'];
                $mailer->SMTPAuth = ($smtpConfig['user'] !== '' || $smtpConfig['pass'] !== '');
                $mailer->Username = $smtpConfig['user'];
                $mailer->Password = $smtpConfig['pass'];
                $mailer->SMTPSecure = $smtpConfig['secure'];
            }

            return $mailer->send();
        } catch (Throwable $e) {
            $reason = $e->getMessage();
            if ($smtpConfig['pass'] !== '') {
                $reason = str_replace($smtpConfig['pass'], '[ukryte]', $reason);
            }
            self::$lastMailError = mb_substr(trim($reason), 0, 500);
            logger::addEvent(3, __FILE__, __LINE__, 'Błąd wysyłki poczty: ' . self::$lastMailError);
            return false;
        }
    }

    /**
     * Generuje kod koloru na podstawie stringa
     * 
     * @param string $str CiÄ…g znakĂłw
     * @return string Kod koloru hex (6 znakĂłw)
     */
    public static function stringToColorCode(string $str): string
    {
        if (empty($str)) {
            return '000000';
        }
        
        $hash = hash('crc32', $str);
        return substr($hash, 0, 6);
    }
    
    /**
     * Pobiera konfiguracjÄ™ z bazy danych z cache
     * 
     * @param int $ext Rozszerzenie (domyĹ›lnie 1)
     * @return SkyConfig
     */
    public static function getSky(int $ext = 1): array
    {
        $cacheKey = "sky_config_{$ext}";
        
        if (isset(self::$configCache[$cacheKey])) {
            return self::$configCache[$cacheKey];
        }
        
        $loadConfig = static function () use ($ext, $cacheKey): array {
            $config = self::loadCmsSettingsValues();

            try {
                $config = self::mergeConfigAliases($config);

                self::$configCache[$cacheKey] = $config;

                logger::addEvent(1, __FILE__, __LINE__, "ZaĹ‚adowano konfiguracjÄ™ sky dla ext={$ext}");
            } catch (Exception $e) {
                logger::addEvent(3, __FILE__, __LINE__, "BĹ‚Ä…d Ĺ‚adowania konfiguracji sky: " . $e->getMessage());
                return [];
            }

            return $config;
        };
        
        try {
            $config = \Tipi\Cache::config($cacheKey, 300, $loadConfig, ['config', 'settings']);
        } catch (Exception $e) {
            $config = $loadConfig();
        }

        // Cache trwaly trzyma szyfrogram; odszyfrowanie tylko w pamieci requestu.
        require_once dirname(__DIR__, 2) . '/src/Tipi/Security/SettingSecret.php';
        $config = \Tipi\Security\SettingSecret::revealAll($config);

        self::$configCache[$cacheKey] = $config;
        
        return $config;
    }
    
    /**
     * Pobiera pojedynczÄ… wartoĹ›Ä‡ konfiguracji
     * 
     * @param string $name Nazwa parametru
     * @return string|null WartoĹ›Ä‡ lub null
     */
    public static function getInfo(string $name): ?string
    {
        if (empty($name)) {
            return null;
        }

        $aliases = self::getConfigAliases($name);

        require_once dirname(__DIR__, 2) . '/src/Tipi/Security/SettingSecret.php';
        $cmsValues = \Tipi\Security\SettingSecret::revealAll(self::loadCmsSettingsValues());
        foreach ($aliases as $alias) {
            if (isset($cmsValues[$alias]) && trim((string) $cmsValues[$alias]) !== '') {
                return trim((string) $cmsValues[$alias]);
            }
        }


        return null;
    }
    
    /**
     * WysyĹ‚a email z obsĹ‚ugÄ… bĹ‚Ä™dĂłw i logowaniem
     * 
     * @param array<string, mixed> $mailData Dane email: ['odbiorca', 'nadawca', 'tytul', 'tresc']
     * @return bool Czy email zostaĹ‚ wysĹ‚any
     */
    public static function sendMail(array $mailData): bool
    {
        self::$lastMailError = null;
        $required = ['odbiorca', 'nadawca', 'tytul', 'tresc'];
        
        foreach ($required as $field) {
            if (empty($mailData[$field])) {
                logger::addEvent(2, __FILE__, __LINE__, "Brak wymaganego pola email: {$field}");
                return false;
            }
        }
        
        // Walidacja email
        if (!filter_var($mailData['odbiorca'], FILTER_VALIDATE_EMAIL)) {
            logger::addEvent(2, __FILE__, __LINE__, "NieprawidĹ‚owy adres odbiorcy: {$mailData['odbiorca']}");
            return false;
        }
        
        if (!filter_var($mailData['nadawca'], FILTER_VALIDATE_EMAIL)) {
            logger::addEvent(2, __FILE__, __LINE__, "NieprawidĹ‚owy adres nadawcy: {$mailData['nadawca']}");
            return false;
        }

        $smtpConfig = self::getSmtpConfig();
        if ($smtpConfig['host'] !== '' || !empty($mailData['skip_template'])
            || !empty($mailData['headers']) || !empty($mailData['attachments']) || isset($mailData['body_text'])) {
            return self::sendWithMailer($mailData, $smtpConfig);
        }
        
        try {
            // Nowoczesny HTML5 template
            $htmlContent = self::createEmailTemplate($mailData['tytul'], $mailData['tresc']);
            
            $replyTo = filter_var($mailData['reply_to'] ?? '', FILTER_VALIDATE_EMAIL)
                ? $mailData['reply_to']
                : $mailData['nadawca'];

            $headers = [
                "From: {$mailData['nadawca']} <{$mailData['nadawca']}>",
                "Reply-To: {$replyTo}",
                "MIME-Version: 1.0",
                "Content-Type: text/html; charset=UTF-8",
                "X-Mailer: TIPIcms Wind 2.0"
            ];
            
            $success = mail(
                $mailData['odbiorca'],
                $mailData['tytul'],
                $htmlContent,
                implode("\r\n", $headers)
            );
            
            if ($success) {
                logger::addEvent(1, __FILE__, __LINE__, "Email wysĹ‚any do: {$mailData['odbiorca']}");
                return true;
            } else {
                logger::addEvent(2, __FILE__, __LINE__, "BĹ‚Ä…d wysyĹ‚ania email do: {$mailData['odbiorca']}");
                return false;
            }
            
        } catch (Exception $e) {
            logger::addEvent(3, __FILE__, __LINE__, "WyjÄ…tek przy wysyĹ‚aniu email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Tworzy nowoczesny szablon email HTML5
     */
    private static function createEmailTemplate(string $title, string $content): string
    {
        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $safeContent = $content; // Tresc moze zawierac HTML
        
        return <<<HTML
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$safeTitle}</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #f8f9fa; padding: 20px; border-radius: 8px 8px 0 0; }
        .content { padding: 20px; background: #fff; border: 1px solid #dee2e6; }
        .footer { background: #f8f9fa; padding: 15px; border-radius: 0 0 8px 8px; font-size: 12px; color: #6c757d; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{$safeTitle}</h1>
        </div>
        <div class="content">
            {$safeContent}
        </div>
        <div class="footer">
            <p>Wiadomo&#347;&#263; wys&#322;ana przez TIPIcms</p>
        </div>
    </div>
</body>
</html>
HTML;
    }
    
    /**
     * Pobiera URL do pliku media z cache i walidacjÄ…
     * 
     * @param string $fileName Nazwa pliku
     * @param string $subfolder Podfolder (opcjonalnie)
     * @return string URL do pliku
     */
    public static function getMedia(string $fileName, string $subfolder = ''): string
    {
        if (empty($fileName)) {
            return self::getDefaultMedia();
        }
        
        $cacheKey = md5($fileName . $subfolder);
        
        if (isset(self::$mediaCache[$cacheKey])) {
            return self::$mediaCache[$cacheKey];
        }
        
        global $sky;
        $baseUrl = $sky['sky']['base_url'] ?? '';
        
        // Walidacja nazwy pliku
        if (!self::isValidFileName($fileName)) {
            logger::addEvent(2, __FILE__, __LINE__, "NieprawidĹ‚owa nazwa pliku media: {$fileName}");
            return self::getDefaultMedia();
        }
        
        $path = '/media/';
        if (!empty($subfolder)) {
            $path .= trim($subfolder, '/') . '/';
        }
        
        $url = $baseUrl . $path . $fileName;
        
        // Cache URL
        self::$mediaCache[$cacheKey] = $url;
        
        return $url;
    }
    
    /**
     * Zwraca domyĹ›lny plik media
     */
    private static function getDefaultMedia(): string
    {
        global $sky;
        return ($sky['sky']['base_url'] ?? '') . '/media/empty.gif';
    }
    
    /**
     * Waliduje nazwÄ™ pliku
     */
    private static function isValidFileName(string $fileName): bool
    {
        // SprawdĹş czy zawiera rozszerzenie
        if (!str_contains($fileName, '.')) {
            return false;
        }
        
        // SprawdĹş czy nie zawiera niebezpiecznych znakĂłw
        return !preg_match('/[<>:"|?*]/', $fileName);
    }
    
    /**
     * Przekierowanie 301 z logowaniem
     * 
     * @param string $path ĹšcieĹĽka przekierowania
     * @param bool $permanent Czy przekierowanie ma byÄ‡ staĹ‚e (301 vs 302)
     */
    public static function redirect(string $path, bool $permanent = true): never
    {
        global $sky;
        
        $baseUrl = $sky['sky']['base_url'] ?? '';
        $fullUrl = $baseUrl . '/' . ltrim($path, '/');
        
        // Walidacja URL
        if (!filter_var($fullUrl, FILTER_VALIDATE_URL)) {
            logger::addEvent(2, __FILE__, __LINE__, "NieprawidĹ‚owy URL przekierowania: {$fullUrl}");
            $fullUrl = $baseUrl;
        }
        
        $statusCode = $permanent ? 301 : 302;
        $statusText = $permanent ? 'Moved Permanently' : 'Found';
        
        logger::addEvent(1, __FILE__, __LINE__, "Przekierowanie {$statusCode} do: {$fullUrl}");
        
        if (!headers_sent()) {
            header("HTTP/1.1 {$statusCode} {$statusText}");
            header("Location: {$fullUrl}");
            header("Connection: close");
        }
        
        exit;
    }
    
    /**
     * Sprawdza i wykonuje przekierowanie jeĹ›li sÄ… niepotrzebne parametry
     */
    public static function checkRedirectParameters(): void
    {
        global $infosite, $parameters;
        
        if (!is_array($parameters) || empty($parameters) || $parameters[0] === null) {
            return;
        }
        
        $currentUrl = $infosite['current'] ?? '';
        $siteUrl = $infosite['url_site'] ?? '';
        
        if (empty($currentUrl) || empty($siteUrl)) {
            return;
        }
        
        $urlParts = explode('/' . $siteUrl . '/', $currentUrl);
        
        if (count($urlParts) > 1) {
            $targetUrl = $urlParts[0] . '/' . $siteUrl;
            self::redirect($targetUrl);
        }
    }
    
    /**
     * Przetwarza treĹ›Ä‡ z shortcodes i optymalizacjami
     * 
     * @param string $content TreĹ›Ä‡ do przetworzenia
     * @return string Przetworzona treĹ›Ä‡
     */
    public static function processContent(string $content): string
    {
        if (empty($content)) {
            return '';
        }
        
        // Cache dla przetwarzania
        static $processedCache = [];
        $cacheKey = md5($content);
        
        if (isset($processedCache[$cacheKey])) {
            return $processedCache[$cacheKey];
        }
        
        $processed = $content;
        
        // Podstawowe zamiany
        $processed = str_replace([
            '&oacute;',
            '/foto/',
        ], [
            "\u{00F3}",
            '/media/',
        ], $processed);
        
        // Przetwarzanie shortcodes (max 20 iteracji dla bezpieczeĹ„stwa)
        for ($i = 0; $i < 20; $i++) {
            $originalContent = $processed;
            
            // Galeria
            $next = preg_replace_callback(
                '/\[galeria=(\d{1,5})\]/i',
                fn($matches) => self::processGalleryShortcode($matches[1]),
                $processed
            );
            if (is_string($next)) {
                $processed = $next;
            }

            // Galeria peĹ‚na
            $next = preg_replace_callback(
                '/\[galeria_pelna=(\d{1,5})\]/i',
                fn($matches) => self::processGalleryShortcode($matches[1], true),
                $processed
            );
            if (is_string($next)) {
                $processed = $next;
            }

            // Galeria start
            $next = preg_replace_callback(
                '/\[galeria_start=(\d{1,5})\]/i',
                fn($matches) => self::processGalleryStartShortcode($matches[1]),
                $processed
            );
            if (is_string($next)) {
                $processed = $next;
            }

            // Ikony Font Awesome
            $next = preg_replace_callback(
                '/\[icon=([a-z0-9-_]{1,30})\]/i',
                fn($matches) => self::processIconShortcode($matches[1]),
                $processed
            );
            if (is_string($next)) {
                $processed = $next;
            }

            $next = preg_replace_callback(
                '/\[newsletter_form(?:=([a-z0-9_-]{1,64}))?\]/i',
                fn($matches) => self::processNewsletterFormShortcode($matches[1] ?? 'default'),
                $processed
            );
            if (is_string($next)) {
                $processed = $next;
            }
            
            // JeĹ›li nie ma zmian, przerwij pÄ™tlÄ™
            if ($originalContent === $processed) {
                break;
            }
        }

        // HTTPS
        if (self::isHttps()) {
            $processed = str_replace('http://', 'https://', $processed);
        }

        $processed = (string) $processed;

        // Widgety moduĹ‚owe: shortcody {{tag key="value"}} (Content Builder 2.7.6)
        if (class_exists('\\Tipi\\Core\\ContentBuilder\\WidgetRegistry')) {
            $processed = \Tipi\Core\ContentBuilder\WidgetRegistry::renderShortcodes($processed);
        }

        // Nowoczesne formaty obrazów w treści CMS (WebP/AVIF)
        if (!class_exists('webp', false)) {
            require_once __DIR__ . '/webp.php';
        }
        try {
            $processed = (new webp())->toReadyString($processed);
        } catch (\Throwable $e) {
            error_log('Wind: ' . $e->getMessage());
        }
        
        // Cache wynik
        $processedCache[$cacheKey] = (string) $processed;

        return (string) $processed;
    }
    
    /**
     * Alias dla processContent() dla kompatybilnoĹ›ci wstecznej
     * 
     * @param string $content TreĹ›Ä‡ do przetworzenia
     * @return string Przetworzona treĹ›Ä‡
     */
    public static function popTresc(string $content): string
    {
        return self::processContent($content);
    }
    
    /**
     * Alias dla createSlug() dla kompatybilnoĹ›ci wstecznej
     * 
     * @param string $text Tekst do przeksztaĹ‚cenia
     * @return string Przyjazny URL
     */
    public static function CreoLink(string $text): string
    {
        return self::createSlug($text);
    }
    
    /**
     * Alias dla checkRedirectParameters() dla kompatybilnoĹ›ci wstecznej
     */
    public static function NotPar(): void
    {
        self::checkRedirectParameters();
    }
    
    /**
     * Sprawdza czy poĹ‚Ä…czenie uĹĽywa HTTPS
     */
    private static function isHttps(): bool
    {
        return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    }
    
    /**
     * Przetwarza shortcode galerii
     */
    private static function processGalleryShortcode(string $id, bool $full = false): string
    {
        if (!self::loadGalleryClass()) {
            return "[BĹ‚Ä…d: Klasa Gallery nie istnieje]";
        }

        try {
            $gallery = new Gallery();

            return $full
                ? (string) $gallery->getGaleria($id, null, 1)
                : (string) $gallery->getGaleria($id);
        } catch (Exception $e) {
            logger::addEvent(2, __FILE__, __LINE__, "BĹ‚Ä…d shortcode galerii {$id}: " . $e->getMessage());
            return "[BĹ‚Ä…d galerii {$id}]";
        }
    }
    
    /**
     * Przetwarza shortcode zajawki galerii
     */
    private static function processGalleryStartShortcode(string $id): string
    {
        if (!self::loadGalleryClass()) {
            return "[BĹ‚Ä…d: Klasa Gallery nie istnieje]";
        }

        try {
            $gallery = new Gallery();

            return (string) $gallery->getZajawkaGalerii($id);
        } catch (Exception $e) {
            logger::addEvent(2, __FILE__, __LINE__, "BĹ‚Ä…d shortcode zajawki galerii {$id}: " . $e->getMessage());
            return "[BĹ‚Ä…d zajawki galerii {$id}]";
        }
    }

    private static function loadGalleryClass(): bool
    {
        if (!class_exists('Gallery', false)) {
            $galleryPath = dirname(__DIR__, 2) . '/tipi/core/gallery/gallery.class.php';
            if (is_file($galleryPath)) {
                require_once $galleryPath;
            }
        }

        return class_exists('Gallery', false);
    }
    
    /**
     * Przetwarza shortcode ikony
     */
    private static function processIconShortcode(string $iconName): string
    {
        $safeIcon = htmlspecialchars($iconName, ENT_QUOTES, 'UTF-8');
        return "<i class=\"fas fa-{$safeIcon}\" aria-hidden=\"true\"></i>";
    }

    private static function processNewsletterFormShortcode(string $code): string
    {
        $newsletterClassPath = dirname(__DIR__, 2) . '/tipi/core/newsletter/newsletter.class.php';

        if (!class_exists('Newsletter') && file_exists($newsletterClassPath)) {
            require_once $newsletterClassPath;
        }

        if (!class_exists('Newsletter')) {
            return '[Blad: Klasa Newsletter nie istnieje]';
        }

        try {
            $newsletter = new Newsletter();
            return $newsletter->renderForm($code);
        } catch (Exception $e) {
            logger::addEvent(2, __FILE__, __LINE__, 'Blad shortcode newsletter_form: ' . $e->getMessage());
            return '[Blad formularza newslettera]';
        }
    }
    
    /**
     * Sprawdza czy czas pasuje do wzorca cron
     * 
     * @param int $timestamp Timestamp do sprawdzenia
     * @param string $cronPattern Wzorzec cron (5 czÄ™Ĺ›ci)
     * @return bool Czy czas pasuje
     */
    public static function isTimeCron(int $timestamp, string $cronPattern): bool
    {
        $cronParts = explode(' ', trim($cronPattern));
        
        if (count($cronParts) !== 5) {
            logger::addEvent(2, __FILE__, __LINE__, "NieprawidĹ‚owy format cron: {$cronPattern}");
            return false;
        }
        
        // Zawsze wykonuj dla wzorca "* * * * *"
        if ($cronPattern === '* * * * *') {
            return true;
        }
        
        [$min, $hour, $day, $mon, $week] = $cronParts;
        
        $timeChecks = [
            'min' => ['value' => $min, 'format' => 'i', 'range' => [0, 59]],
            'hour' => ['value' => $hour, 'format' => 'G', 'range' => [0, 23]],
            'day' => ['value' => $day, 'format' => 'j', 'range' => [1, 31]],
            'mon' => ['value' => $mon, 'format' => 'n', 'range' => [1, 12]],
            'week' => ['value' => $week, 'format' => 'w', 'range' => [0, 6]]
        ];
        
        foreach ($timeChecks as $part => $config) {
            if (!self::matchesCronValue($timestamp, $config['value'], $config['format'], $config['range'])) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Sprawdza czy wartoĹ›Ä‡ czasu pasuje do wzorca cron
     */
    /** @param list<int> $range */
    private static function matchesCronValue(int $timestamp, string $cronValue, string $dateFormat, array $range): bool
    {
        if ($cronValue === '*') {
            return true;
        }
        
        $currentValue = (int) date($dateFormat, $timestamp);
        $validValues = [];
        
        // ObsĹ‚uga krokĂłw (np. 0-23/2)
        if (str_contains($cronValue, '/')) {
            [$rangeStr, $step] = explode('/', $cronValue, 2);
            $step = (int) $step;
            
            if ($rangeStr === '*') {
                $rangeStr = $range[0] . '-' . $range[1];
            }
            
            if (str_contains($rangeStr, '-')) {
                [$start, $end] = explode('-', $rangeStr, 2);
                for ($i = (int) $start; $i <= (int) $end; $i += $step) {
                    $validValues[] = $i;
                }
            }
        }
        // ObsĹ‚uga list i zakresĂłw
        else {
            $parts = explode(',', $cronValue);
            
            foreach ($parts as $part) {
                if (str_contains($part, '-')) {
                    [$start, $end] = explode('-', $part, 2);
                    for ($i = (int) $start; $i <= (int) $end; $i++) {
                        $validValues[] = $i;
                    }
                } else {
                    $validValues[] = (int) $part;
                }
            }
        }
        
        return in_array($currentValue, $validValues, true);
    }
    
    /**
     * Tworzy przyjazny URL z polskiego tekstu
     * 
     * @param string $text Tekst do przeksztaĹ‚cenia
     * @return string Przyjazny URL
     */
    public static function createSlug(string $text): string
    {
        if (empty($text)) {
            return '';
        }
        
        $slug = trim($text);
        
        // Zamiana polskich znakĂłw
        $slug = str_replace(self::POLISH_CHARS, self::POLISH_REPLACEMENTS, $slug);
        
        // UsuniÄ™cie znakĂłw specjalnych
        $specialChars = [
            ' - ', '/', '?', '&', '\\', '.', '*', '[', ']', ':', ')', '(', '+', 
            '%', ',', '=', '"', '"', '"', '`', "'", '!', "\u{00F1}", "\u{00F6}"
        ];
        $replacements = [
            '-', '', '', '', '', '', '', '', '', '', '', '', '', '', 
            '', '', '', '', '', '', '', '', 'n', 'o'
        ];
        
        $slug = str_replace($specialChars, $replacements, $slug);
        
        // Zamiana spacji na myĹ›lniki
        $slug = preg_replace('/\s+/', '_', $slug) ?? '';

        // UsuniÄ™cie podwĂłjnych myĹ›lnikĂłw
        $slug = preg_replace('/[-_]{2,}/', '-', $slug) ?? '';

        // Konwersja na maĹ‚e litery
        $slug = strtolower($slug);
        
        // UsuniÄ™cie myĹ›lnikĂłw z poczÄ…tku i koĹ„ca
        $slug = trim($slug, '-_');
        
        // URL encode dla bezpieczeĹ„stwa
        return urlencode($slug);
    }
    
    /**
     * CzyĹ›ci cache konfiguracji
     */
    public static function clearConfigCache(): void
    {
        self::$configCache = [];
        try {
            \Tipi\Cache::flushTags(['config', 'settings']);
        } catch (Throwable $e) {
        }
        logger::addEvent(1, __FILE__, __LINE__, 'Cache konfiguracji zostaĹ‚ wyczyszczony');
    }
    
    /**
     * CzyĹ›ci cache media
     */
    public static function clearMediaCache(): void
    {
        self::$mediaCache = [];
        logger::addEvent(1, __FILE__, __LINE__, 'Cache media zostaĹ‚ wyczyszczony');
    }
    
    /**
     * Zwraca statystyki cache
     *
     * @return array<string, mixed>
     */
    public static function getCacheStats(): array
    {
        return [
            'config_cache_size' => count(self::$configCache),
            'media_cache_size' => count(self::$mediaCache),
            'config_keys' => array_keys(self::$configCache),
            'media_keys' => array_keys(self::$mediaCache)
        ];
    }
}

// Klasa kompatybilnoĹ›ci wstecznej dla wind
if (!class_exists('wind')) {
    class wind extends Wind
    {
        // Dziedziczenie wszystkich metod z klasy Wind
    }
}
