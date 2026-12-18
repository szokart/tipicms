<?php
/**
 * TIPIcms Core Class - Modernized Version
 * Główna klasa systemu TIPIcms z ulepszoną funkcjonalnością
 * 
 * @version 2.0
 * @author TIPIcms Team
 * @since PHP 8.1
 */

class Tipi
{
    // Stałe dla typów wiadomości
    public const MSG_ERROR = 0;
    public const MSG_INFO = 1;
    public const MSG_SUCCESS = 2;
    public const MSG_FIELD_ERROR = 3;
    public const ADMIN_ACCESS_ALL = 'ALL';
    public const ADMIN_ACCESS_DEMO = 'DEMO';
    
    // Cache dla kontrollerów
    private static array $controllerCache = [];

    /** @var array<string, string> Błędy pól formularza z bieżącego requestu (name => komunikat) */
    private static array $fieldErrors = [];

    /**
     * Wartości formularza z poprzedniego POST (po błędzie walidacji i redirectcie).
     * null = jeszcze nie wczytano z sesji; array = wczytano (może być puste).
     *
     * @var array<string, mixed>|null
     */
    private static ?array $formInput = null;

    /** @var list<string> Nazwy pól nigdy nieprzywracane z POST (hasła, tokeny). */
    private const FORM_INPUT_EXCLUDED = [
        'password',
        'return',
        'xpass',
        'xpass2',
        'passwd',
        'pass',
        'keyform',
    ];
    
    /**
     * Ładuje kontroler z hierarchii katalogów (local -> core)
     * 
     * @param string $type Nazwa kontrolera
     * @param array $params Parametry do przekazania
     * @return bool Czy kontroler został załadowany
     */
    public static function controller(string $type, array $params = []): bool
    {
        global $sky;

        // Walidacja nazwy kontrolera
        if (!self::isValidControllerName($type)) {
            logger::addEvent(2, __FILE__, __LINE__, "Nieprawidłowa nazwa kontrolera: {$type}");
            return false;
        }
        
        $controllerPath = self::findControllerPath($type);
        
        if (!$controllerPath) {
            logger::addEvent(2, __FILE__, __LINE__, "Nie znaleziono kontrolera: {$type}");
            return false;
        }
        
        try {
            // Cache sprawdzenie
            $cacheKey = md5($controllerPath);
            if (!isset(self::$controllerCache[$cacheKey])) {
                require_once $controllerPath;
                self::$controllerCache[$cacheKey] = true;
            }
            
            // Przekaż parametry jeśli są dostępne
            if (!empty($params)) {
                global $controllerParams;
                $controllerParams = $params;
            }
            
            logger::addEvent(1, __FILE__, __LINE__, "Załadowano kontroler: {$type}");
            return true;
            
        } catch (Exception $e) {
            logger::addEvent(3, __FILE__, __LINE__, "Błąd ładowania kontrolera {$type}: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Znajduje ścieżkę do kontrolera w hierarchii katalogów
     */
    private static function findControllerPath(string $type): ?string
    {
        $paths = [
            "tipi/local/{$type}/controller.php",
            "tipi/core/{$type}/controller.php"
        ];
        
        foreach ($paths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }
        
        return null;
    }
    
    /**
     * Waliduje nazwę kontrolera
     */
    private static function isValidControllerName(string $name): bool
    {
        return preg_match('/^[a-z][0-9a-z]*(_[0-9a-z]+)*$/i', $name) === 1;
    }
    
    /**
     * Dodaje wiadomość do sesji
     * 
     * @param string $text Treść wiadomości
     * @param int $type Typ wiadomości (MSG_ERROR, MSG_INFO, MSG_SUCCESS, MSG_FIELD_ERROR)
     * @param array $context Dodatkowy kontekst
     */
    public static function setMsg(string $text, int $type = self::MSG_SUCCESS, array $context = []): void
    {
        if (!isset($_SESSION)) {
            session_start();
        }
        
        $msg = $_SESSION['msg'] ?? [];
        
        $message = [
            'text' => htmlspecialchars($text, ENT_QUOTES, 'UTF-8'),
            'time' => time(),
            'context' => $context
        ];
        
        $msg[$type][] = $message;
        $_SESSION['msg'] = $msg;
        
        // Log message dla ważnych typów
        if (in_array($type, [self::MSG_ERROR, self::MSG_FIELD_ERROR])) {
            logger::addEvent(2, __FILE__, __LINE__, "Wiadomość użytkownika [{$type}]: {$text}");
        }
    }
    
    /**
     * Zwraca komunikat błędu dla pola formularza (po echoMsg w tym samym requeście).
     */
    public static function fieldError(string $name): string
    {
        return self::$fieldErrors[$name] ?? '';
    }

    /**
     * Zwraca mapę błędów pól formularza z bieżącego requestu.
     *
     * @return array<string, string>
     */
    public static function fieldErrors(): array
    {
        return self::$fieldErrors;
    }

    /**
     * Zapisuje bezpieczny podzbiór danych formularza przed redirectem po błędzie walidacji.
     * Wywoływane automatycznie z framework::Redirect, gdy w sesji są błędy.
     *
     * @param array<string, mixed>|null $input Domyślnie $_POST
     */
    public static function stashFormInput(?array $input = null): void
    {
        if ($input === null) {
            $input = (isset($_POST) && is_array($_POST)) ? $_POST : [];
        }

        if ($input === []) {
            return;
        }

        if (!isset($_SESSION)) {
            session_start();
        }

        $_SESSION['tipi_form_input'] = [
            'module' => self::currentAdminModule(),
            'values' => self::sanitizeFormInput($input),
        ];
    }

    /**
     * Jeśli w sesji są błędy formularza i bieżący request ma POST — zapamiętaj wartości pól.
     */
    public static function stashFormInputOnErrorRedirect(): void
    {
        if (!isset($_POST) || !is_array($_POST) || $_POST === []) {
            return;
        }

        if (!isset($_SESSION) || !is_array($_SESSION['msg'] ?? null)) {
            return;
        }

        $msg = $_SESSION['msg'];
        $hasErrors = !empty($msg[self::MSG_ERROR]) || !empty($msg[self::MSG_FIELD_ERROR]);
        if (!$hasErrors) {
            return;
        }

        self::stashFormInput($_POST);
    }

    /**
     * Czy dla pola jest zachowana wartość z poprzedniego POST (ten sam moduł).
     */
    public static function hasPostedValue(string $name): bool
    {
        self::hydrateFormInput();

        return array_key_exists($name, self::$formInput ?? []);
    }

    /**
     * Zwraca zachowaną wartość pola formularza lub $default.
     */
    public static function postedValue(string $name, mixed $default = null): mixed
    {
        self::hydrateFormInput();

        return (self::$formInput ?? [])[$name] ?? $default;
    }

    /**
     * Wyświetla wiadomości z sesji w formacie Bootstrap
     * 
     * @param bool $return Czy zwrócić HTML zamiast echo
     * @return string|null
     */
    public static function echoMsg(bool $return = false): ?string
    {
        self::hydrateFormInput();

        if (!isset($_SESSION['msg']) || empty($_SESSION['msg'])) {
            return $return ? '' : null;
        }
        
        $html = '';
        $msg = $_SESSION['msg'];
        self::$fieldErrors = self::collectFieldErrors($msg);
        
        // Mapa typów wiadomości
        $messageTypes = [
            self::MSG_ERROR => [
                'class' => 'alert-danger',
                'icon' => 'fa-ban',
                'title' => 'Błąd',
                'role' => 'alert',
                'live' => 'assertive'
            ],
            self::MSG_INFO => [
                'class' => 'alert-info',
                'icon' => 'fa-info',
                'title' => 'Informacja',
                'role' => 'status',
                'live' => 'polite'
            ],
            self::MSG_SUCCESS => [
                'class' => 'alert-success',
                'icon' => 'fa-check',
                'title' => 'Sukces',
                'role' => 'status',
                'live' => 'polite'
            ],
            self::MSG_FIELD_ERROR => [
                'class' => 'alert-warning',
                'icon' => 'fa-exclamation-triangle',
                'title' => 'Ostrzeżenie',
                'role' => 'alert',
                'live' => 'assertive'
            ]
        ];
        
        foreach ($messageTypes as $type => $config) {
            if (empty($msg[$type])) {
                continue;
            }

            if ($type === self::MSG_FIELD_ERROR) {
                $warnings = self::filterFieldNameEntries($msg[$type]);
                if ($warnings === []) {
                    continue;
                }
                $html .= self::renderMessageGroup($warnings, $config);
                continue;
            }

            if ($type === self::MSG_ERROR) {
                $html .= self::renderMessageGroup($msg[$type], $config, self::$fieldErrors);
                continue;
            }

            $html .= self::renderMessageGroup($msg[$type], $config);
        }
        
        // Wyczyść wiadomości z sesji
        $_SESSION['msg'] = null;
        
        if ($return) {
            return $html;
        }
        
        echo $html;
        return null;
    }

    /**
     * Paruje komunikaty MSG_ERROR z nazwami pól w MSG_FIELD_ERROR (ten sam indeks).
     *
     * @param array<int|string, mixed> $msg
     * @return array<string, string>
     */
    private static function collectFieldErrors(array $msg): array
    {
        $errors = [];
        $errorMessages = $msg[self::MSG_ERROR] ?? [];
        $fieldNames = $msg[self::MSG_FIELD_ERROR] ?? [];

        if (!is_array($errorMessages) || !is_array($fieldNames)) {
            return [];
        }

        foreach ($fieldNames as $index => $fieldEntry) {
            $fieldName = self::normalizeFieldErrorName($fieldEntry);
            if ($fieldName === null) {
                continue;
            }

            if (!array_key_exists($index, $errorMessages)) {
                continue;
            }

            $text = self::messageText($errorMessages[$index]);
            if ($text === '') {
                continue;
            }

            $errors[$fieldName] = $text;
        }

        return $errors;
    }

    /**
     * Usuwa z listy ostrzeżeń legacy wpisy będące samymi nazwami pól.
     *
     * @param array<int|string, mixed> $messages
     * @return list<mixed>
     */
    private static function filterFieldNameEntries(array $messages): array
    {
        $filtered = [];
        foreach ($messages as $message) {
            if (self::normalizeFieldErrorName($message) !== null) {
                continue;
            }
            $filtered[] = $message;
        }

        return $filtered;
    }

    /**
     * Rozpoznaje legacy wpis MSG_FIELD_ERROR jako nazwę pola formularza.
     */
    private static function normalizeFieldErrorName(mixed $entry): ?string
    {
        if (!is_string($entry)) {
            return null;
        }

        $name = trim($entry);
        if ($name === '' || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name) !== 1) {
            return null;
        }

        return $name;
    }

    private static function messageText(mixed $message): string
    {
        if (is_array($message)) {
            return trim((string) ($message['text'] ?? ''));
        }

        return trim((string) $message);
    }

    /**
     * Wczytuje zachowane wartości formularza z sesji do pamięci requestu (jednorazowo).
     */
    private static function hydrateFormInput(): void
    {
        if (self::$formInput !== null) {
            return;
        }

        self::$formInput = [];

        if (!isset($_SESSION) || !is_array($_SESSION['tipi_form_input'] ?? null)) {
            return;
        }

        $stored = $_SESSION['tipi_form_input'];
        unset($_SESSION['tipi_form_input']);

        $module = (string) ($stored['module'] ?? '');
        $values = $stored['values'] ?? null;
        if (!is_array($values)) {
            return;
        }

        $currentModule = self::currentAdminModule();
        if ($module !== '' && $currentModule !== '' && $module !== $currentModule) {
            return;
        }

        self::$formInput = self::sanitizeFormInput($values);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private static function sanitizeFormInput(array $input): array
    {
        $clean = [];

        foreach ($input as $key => $value) {
            if (!is_string($key) || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key) !== 1) {
                continue;
            }

            if (in_array(strtolower($key), self::FORM_INPUT_EXCLUDED, true)) {
                continue;
            }

            if (is_array($value)) {
                $items = [];
                foreach ($value as $item) {
                    if (is_scalar($item)) {
                        $items[] = (string) $item;
                    }
                }
                $clean[$key] = $items;
                continue;
            }

            if (is_scalar($value)) {
                $clean[$key] = (string) $value;
            }
        }

        return $clean;
    }

    private static function currentAdminModule(): string
    {
        global $infosite;

        if (is_array($infosite) && isset($infosite['module'])) {
            return (string) $infosite['module'];
        }

        return '';
    }
    
    /**
     * Renderuje grupę wiadomości określonego typu
     *
     * @param array<int|string, mixed> $messages
     * @param array<string, string> $config
     * @param array<string, string> $fieldErrors
     */
    private static function renderMessageGroup(array $messages, array $config, array $fieldErrors = []): string
    {
        $role = htmlspecialchars((string) ($config['role'] ?? 'status'), ENT_QUOTES, 'UTF-8');
        $live = htmlspecialchars((string) ($config['live'] ?? 'polite'), ENT_QUOTES, 'UTF-8');
        $html = '<div class="alert ' . $config['class'] . ' alert-dismissible fade show" role="' . $role . '" aria-live="' . $live . '">';
        $html .= '<button type="button" class="btn-close tipi-alert-close" data-bs-dismiss="alert" aria-label="Zamknij"></button>';

        if ($fieldErrors !== []) {
            $html .= '<p class="mb-2"><strong>Formularz zawiera błędy.</strong> Przejdź do pól:</p>';
            $html .= '<ul class="tipi-form-error-summary mb-0">';
            foreach ($fieldErrors as $fieldName => $text) {
                $href = '#Input' . htmlspecialchars($fieldName, ENT_QUOTES, 'UTF-8');
                $label = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
                $html .= '<li><a href="' . $href . '">' . $label . '</a></li>';
            }
            $html .= '</ul>';

            $pairedTexts = array_values($fieldErrors);
            foreach ($messages as $message) {
                $text = self::messageText($message);
                if (in_array($text, $pairedTexts, true)) {
                    continue;
                }

                $raw = is_array($message) ? $message['text'] : $message;
                $html .= '<div class="d-flex align-items-center mb-1 mt-2">';
                $html .= '<i class="fas ' . $config['icon'] . ' me-2" aria-hidden="true"></i>';
                $html .= '<span>' . $raw . '</span>';
                $html .= '</div>';
            }

            $html .= '</div>';

            return $html;
        }
        
        foreach ($messages as $message) {
            $text = is_array($message) ? $message['text'] : $message;
            $html .= '<div class="d-flex align-items-center mb-1">';
            $html .= '<i class="fas ' . $config['icon'] . ' me-2" aria-hidden="true"></i>';
            $html .= '<span>' . $text . '</span>';
            $html .= '</div>';
        }
        
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Sprawdza czy są wiadomości określonego typu
     */
    public static function hasMessages(?int $type = null): bool
    {
        if (!isset($_SESSION['msg'])) {
            return false;
        }
        
        if ($type === null) {
            return !empty($_SESSION['msg']);
        }
        
        return !empty($_SESSION['msg'][$type]);
    }
    
    /**
     * Pobiera wiadomości określonego typu bez ich usuwania
     */
    public static function getMessages(?int $type = null): array
    {
        if (!isset($_SESSION['msg'])) {
            return [];
        }
        
        if ($type === null) {
            return $_SESSION['msg'];
        }
        
        return $_SESSION['msg'][$type] ?? [];
    }
    
    /**
     * Czyści wszystkie wiadomości lub określonego typu
     */
    public static function clearMessages(?int $type = null): void
    {
        if (!isset($_SESSION['msg'])) {
            return;
        }
        
        if ($type === null) {
            $_SESSION['msg'] = null;
        } else {
            unset($_SESSION['msg'][$type]);
        }
    }

    public static function normalizeAdminAccess(?string $access): string
    {
        $normalized = strtoupper(trim((string) $access));

        if ($normalized === self::ADMIN_ACCESS_DEMO) {
            return self::ADMIN_ACCESS_DEMO;
        }

        return self::ADMIN_ACCESS_ALL;
    }

    public static function isAdminDemoAccess(?string $access): bool
    {
        return self::normalizeAdminAccess($access) === self::ADMIN_ACCESS_DEMO;
    }

    public static function isAdminMutatingRequest(array $parameters = []): bool
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return true;
        }

        $mutatingActions = [
            'save',
            'del',
            'delete',
            'upload',
            'savesettings',
            'generate-sitemap',
			'indexnow-generate-key',
			'indexnow-submit-selected',
			'indexnow-submit-all',
            'regenerate',
            'clear-cache',
            'activate',
            'deactivate',
            'install',
            'uninstall',
            'repair',
            'update',
            'retry',
            'process',
            'ai-save',
            'api-rotate-token',
        ];

        foreach ([1, 2, 3] as $index) {
            $action = strtolower(trim((string) ($parameters[$index] ?? '')));
            if ($action === '') {
                continue;
            }

            if (
                in_array($action, $mutatingActions, true)
                || preg_match('/^(del|delete)([-_]|$)/', $action) === 1
            ) {
                return true;
            }
        }

        return false;
    }
    
    /**
     * Dodaje wiadomość błędu
     */
    public static function setError(string $text, array $context = []): void
    {
        self::setMsg($text, self::MSG_ERROR, $context);
    }
    
    /**
     * Dodaje wiadomość informacyjną
     */
    public static function setInfo(string $text, array $context = []): void
    {
        self::setMsg($text, self::MSG_INFO, $context);
    }
    
    /**
     * Dodaje wiadomość sukcesu
     */
    public static function setSuccess(string $text, array $context = []): void
    {
        self::setMsg($text, self::MSG_SUCCESS, $context);
    }
    
    /**
     * Dodaje wiadomość ostrzeżenia
     */
    public static function setWarning(string $text, array $context = []): void
    {
        self::setMsg($text, self::MSG_FIELD_ERROR, $context);
    }
    
    /**
     * Pobiera wartość z tablicy lub zwraca pustą wartość
     * Kompatybilność wsteczna z panelem administracyjnym
     * 
     * @param array $array Tablica z danymi
     * @param string|int $index Klucz do sprawdzenia
     * @param mixed $default Wartość domyślna (domyślnie pusty string)
     * @return mixed Wartość z tablicy lub wartość domyślna
     */
    public static function val(array $array, string|int $index, mixed $default = ''): mixed
    {
        return isset($array[$index]) ? $array[$index] : $default;
    }
    
    /**
     * Zwraca statystyki cache kontrollerów
     */
    public static function getControllerCacheStats(): array
    {
        return [
            'cached_controllers' => count(self::$controllerCache),
            'cache_keys' => array_keys(self::$controllerCache)
        ];
    }
    
    /**
     * Czyści cache kontrollerów
     */
    public static function clearControllerCache(): void
    {
        self::$controllerCache = [];
        logger::addEvent(1, __FILE__, __LINE__, 'Cache kontrollerów został wyczyszczony');
    }
}

// Funkcje kompatybilności wstecznej dla klasy tipi
if (!class_exists('tipi')) {
    class tipi extends Tipi
    {
        // Dziedziczenie wszystkich metod z klasy Tipi
    }
}
