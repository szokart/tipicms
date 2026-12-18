<?php
/**
 * TIPIcms Keyform Security Class - Modernized Version
 * Klasa zabezpieczeń formularzy przed atakami CSRF
 * 
 * @version 2.0
 * @author TIPIcms Team
 * @since PHP 8.1
 */

class Keyform
{
    // Cache dla kluczy
    private static array $keyCache = [];
    
    // Stałe konfiguracyjne
    private const KEY_VALIDITY_HOURS = 24;
    private const DEFAULT_MULTIPLIER = 12345;
    
    /**
     * Generuje klucz bezpieczeństwa formularza z cache.
     *
     * Format v3 (od TIPIcms 3.5.0): HMAC zwiazany z przegladarka (ciasteczko tipi_csrf).
     *
     * @param int $validityHours Czas waznosci klucza w godzinach
     * @return string Klucz w formacie "dzisiaj|jutro"
     */
    public static function generateKey(int $validityHours = self::KEY_VALIDITY_HOURS): string
    {
        $cacheKey = "keyform_{$validityHours}";

        if (isset(self::$keyCache[$cacheKey])) {
            return self::$keyCache[$cacheKey];
        }

        try {
            $secret = self::getBrowserSecret();
            $today = date('Ymd');
            $tomorrow = date('Ymd', time() + ($validityHours * 3600));

            $keyString = 'v3:' . hash_hmac('sha256', $today, $secret)
                . '|v3:' . hash_hmac('sha256', $tomorrow, $secret);

            // Cache klucz
            self::$keyCache[$cacheKey] = $keyString;

            return $keyString;

        } catch (Throwable $e) {
            logger::addEvent(3, __FILE__, __LINE__, "Błąd generowania klucza keyform: " . $e->getMessage());

            // Fail closed: losowy klucz nie przejdzie weryfikacji.
            return bin2hex(random_bytes(32)) . '|' . bin2hex(random_bytes(32));
        }
    }

    /**
     * Sekret wiążący klucz z instalacją (AppSecret) i przeglądarką (CsrfNonce).
     */
    private static function getBrowserSecret(): string
    {
        $security = dirname(__DIR__, 2) . '/src/Tipi/Security/';
        require_once $security . 'AppSecret.php';
        require_once $security . 'SessionCookie.php';
        require_once $security . 'CsrfNonce.php';

        return hash_hmac(
            'sha256',
            'tipicms-csrf-v3|' . \Tipi\Security\CsrfNonce::get(),
            \Tipi\Security\AppSecret::get()
        );
    }
    
    /**
     * Alias dla kompatybilności wstecznej
     * 
     * @return string Klucz formularza
     */
    public static function getKf(): string
    {
        return self::generateKey();
    }
    
    /**
     * Weryfikuje klucz formularza i zabezpiecza przed CSRF.
     *
     * Akceptuje wylacznie format v3 (porownanie timing-safe).
     *
     * @param array|null $postData Dane POST do weryfikacji (domyslnie $_POST)
     * @return bool Czy klucz jest prawidlowy
     */
    public static function validateKey(?array $postData = null): bool
    {
        if ($postData === null) {
            $postData = $_POST;
        }

        if (empty($postData) || !isset($postData['keyform']) || !is_string($postData['keyform'])) {
            return false;
        }

        try {
            $submittedKeys = explode('|', $postData['keyform']);
            $validKeys = explode('|', self::generateKey());

            if (count($submittedKeys) !== 2 || count($validKeys) !== 2) {
                return false;
            }

            // Weryfikacja timing-safe: kazdy submitted klucz musi pasowac do
            // ktoregos z aktualnych (today/tomorrow).
            foreach ($submittedKeys as $sub) {
                foreach ($validKeys as $valid) {
                    if (hash_equals($valid, $sub)) {
                        return true;
                    }
                }
            }

            logger::addEvent(2, __FILE__, __LINE__, 'Nieprawidlowy klucz keyform - mozliwa proba CSRF');
            return false;

        } catch (Exception $e) {
            logger::addEvent(3, __FILE__, __LINE__, "Blad weryfikacji keyform: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Sprawdza i czyści dane POST jeśli klucz jest nieprawidłowy
     * Kompatybilność wsteczna z checkKeyForm()
     */
    public static function checkKeyForm(): void
    {
        if (!isset($_POST) || empty($_POST)) {
            return;
        }
        
        if (!self::validateKey($_POST)) {
            logger::addEvent(2, __FILE__, __LINE__, "Czyszczenie $_POST z powodu nieprawidłowego keyform");
            
            // Zachowaj informacje o błędzie przed wyczyszczeniem
            $originalPost = $_POST;
            $_POST = [];
            
            // Opcjonalnie: dodaj informację o błędzie do sesji
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            if (class_exists('Tipi')) {
                Tipi::setError('Nieprawidłowy token bezpieczeństwa. Spróbuj ponownie.');
            }
        }
    }
    
    /**
     * Pobiera mnożnik z konfiguracji bazy danych
     * 
     * @return int|null Mnożnik lub null jeśli nie znaleziono
     */
    private static function getMultiplier(): ?int
    {
        static $multiplierCache = null;
        
        if ($multiplierCache !== null) {
            return $multiplierCache;
        }
        
        try {
            if (class_exists('Wind', false)) {
                $value = Wind::getInfo('keyform');
                if ($value !== null && trim($value) !== '') {
                    $multiplierCache = (int) $value;
                    return $multiplierCache;
                }
            }
            
        } catch (Exception $e) {
            logger::addEvent(2, __FILE__, __LINE__, "Błąd pobierania konfiguracji keyform: " . $e->getMessage());
        }
        
        return null;
    }
    
    /**
     * Generuje bezpieczny token CSRF dla formularza
     * 
     * @param string $formName Nazwa formularza
     * @return string Token CSRF
     */
    public static function generateCSRFToken(string $formName = 'default'): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_tokens'][$formName] = $token;
        
        logger::addEvent(1, __FILE__, __LINE__, "Wygenerowano token CSRF dla formularza: {$formName}");
        
        return $token;
    }
    
    /**
     * Weryfikuje token CSRF
     * 
     * @param string $token Token do weryfikacji
     * @param string $formName Nazwa formularza
     * @return bool Czy token jest prawidłowy
     */
    public static function validateCSRFToken(string $token, string $formName = 'default'): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['csrf_tokens'][$formName])) {
            logger::addEvent(2, __FILE__, __LINE__, "Brak tokenu CSRF dla formularza: {$formName}");
            return false;
        }
        
        $isValid = hash_equals($_SESSION['csrf_tokens'][$formName], $token);
        
        if ($isValid) {
            // Usuń token po użyciu (one-time use)
            unset($_SESSION['csrf_tokens'][$formName]);
            logger::addEvent(1, __FILE__, __LINE__, "Token CSRF zweryfikowany dla formularza: {$formName}");
        } else {
            logger::addEvent(2, __FILE__, __LINE__, "Nieprawidłowy token CSRF dla formularza: {$formName}");
        }
        
        return $isValid;
    }
    
    /**
     * Renderuje ukryte pole z kluczem keyform
     * 
     * @param array $attributes Dodatkowe atrybuty HTML
     * @return string HTML input hidden
     */
    public static function renderKeyField(array $attributes = []): string
    {
        $key = self::generateKey();
        $safeKey = htmlspecialchars($key, ENT_QUOTES, 'UTF-8');
        
        $attr = '';
        foreach ($attributes as $name => $value) {
            $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
            $safeValue = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            $attr .= " {$safeName}=\"{$safeValue}\"";
        }
        
        return "<input type=\"hidden\" name=\"keyform\" value=\"{$safeKey}\"{$attr}>";
    }
    
    /**
     * Renderuje ukryte pole z tokenem CSRF
     * 
     * @param string $formName Nazwa formularza
     * @param array $attributes Dodatkowe atrybuty HTML
     * @return string HTML input hidden
     */
    public static function renderCSRFField(string $formName = 'default', array $attributes = []): string
    {
        $token = self::generateCSRFToken($formName);
        $safeToken = htmlspecialchars($token, ENT_QUOTES, 'UTF-8');
        
        $attr = '';
        foreach ($attributes as $name => $value) {
            $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
            $safeValue = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            $attr .= " {$safeName}=\"{$safeValue}\"";
        }
        
        return "<input type=\"hidden\" name=\"csrf_token\" value=\"{$safeToken}\"{$attr}>";
    }
    
    /**
     * Sprawdza czy klucz jest wygenerowany dla dzisiejszego dnia
     * 
     * @param string $key Klucz do sprawdzenia
     * @return bool Czy klucz jest aktualny
     */
    public static function isKeyCurrentDay(string $key): bool
    {
        try {
            $keyParts = explode('|', $key);
            if (count($keyParts) !== 2) {
                return false;
            }

            $validKeys = explode('|', self::generateKey());
            foreach ($keyParts as $sub) {
                foreach ($validKeys as $valid) {
                    if (hash_equals($valid, $sub)) {
                        return true;
                    }
                }
            }
            return false;

        } catch (Exception $e) {
            logger::addEvent(2, __FILE__, __LINE__, "Blad sprawdzania aktualnosci klucza: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Czyści cache kluczy
     */
    public static function clearKeyCache(): void
    {
        self::$keyCache = [];
        logger::addEvent(1, __FILE__, __LINE__, 'Cache kluczy keyform został wyczyszczony');
    }
    
    /**
     * Zwraca statystyki cache
     * 
     * @return array Statystyki cache
     */
    public static function getCacheStats(): array
    {
        return [
            'cached_keys' => count(self::$keyCache),
            'cache_keys' => array_keys(self::$keyCache)
        ];
    }
    
    /**
     * Sprawdza konfigurację zabezpieczeń
     * 
     * @return array Status konfiguracji
     */
    public static function getSecurityStatus(): array
    {
        $multiplier = self::getMultiplier();
        $sessionsEnabled = session_status() !== PHP_SESSION_DISABLED;
        
        return [
            'multiplier_configured' => $multiplier !== null,
            'multiplier_value' => $multiplier ?? self::DEFAULT_MULTIPLIER,
            'sessions_enabled' => $sessionsEnabled,
            'csrf_available' => $sessionsEnabled,
            'cache_size' => count(self::$keyCache)
        ];
    }
}

// Klasa kompatybilności wstecznej
if (!class_exists('keyform')) {
    class keyform extends Keyform
    {
        // Dziedziczenie wszystkich metod z klasy Keyform
    }
}
