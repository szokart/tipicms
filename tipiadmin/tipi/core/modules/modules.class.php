<?php
/**
 * Menedżer modułów TIPIcms
 * Centralny system zarządzania modułami
 * 
 * @package TIPIcms
 * @version 2.0.0
 */

// Zabezpieczenie przed bezpośrednim dostępem - dodajemy flagę TIPIADMIN
if (!defined('TIPI_SECURITY') && !defined('TIPIADMIN')) {
    // Upewniamy się, że to jest kontekst admin panelu
    define('TIPIADMIN', true);
}

class Modules extends Core
{
    private const NATIVE_MODULES = [
        'text',
        'contact',
        'gallery',
        'posts',
        'link',
        'other',
        'blank',
        'login',
        'dashboard',
        'sites',
        'settings',
        'users',
        'blocks',
        'bannery',
        'cache',
        'modules',
        'webhooks',
        'aiwebmaster',
        'contentbuilder',
        'newcooking',
        'observers',
        'error',
    ];

    private $errors = [];
    private $success = [];
    private $modulesPath;

    private function ensureModuleRegistryLoaded(): void
    {
        if (class_exists(\Tipi\Module\ModuleRegistry::class, false)) {
            return;
        }

        $rootDir = defined('ROOT_DIR')
            ? rtrim((string) ROOT_DIR, '\\/')
            : dirname(__FILE__, 5);

        $registryPath = $rootDir . '/src/Tipi/Module/ModuleRegistry.php';
        if (is_file($registryPath)) {
            require_once $registryPath;
        }
    }
    
    public function __construct()
    {
        // W kontekście TIPIcms klasy powinny być już załadowane
        if (!class_exists('Db')) {
            throw new Exception('Klasa Db nie jest dostępna. Moduł musi być uruchamiany w kontekście TIPIcms.');
        }
        
        // Ustaw względną ścieżkę do modułów
        $this->modulesPath = dirname(__FILE__) . '/../../local/';
        $this->initModulesTable();
    }
    
    /**
     * Inicjalizacja tabeli modułów
     */
    private function initModulesTable(): void
    {
        $sql = "
        CREATE TABLE IF NOT EXISTS `{prefix}tipi_modules` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `name` varchar(100) NOT NULL,
            `display_name` varchar(255) NOT NULL,
            `version` varchar(20) NOT NULL,
            `status` enum('active','inactive','installed','uninstalled') DEFAULT 'active',
            `install_date` timestamp DEFAULT CURRENT_TIMESTAMP,
            `update_date` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            `config` text,
            `dependencies` text,
            `typ_id` int(11) DEFAULT NULL,
            `manifest_path` varchar(255) DEFAULT NULL,
            `panel_menu` text DEFAULT NULL,
            `icon` varchar(64) DEFAULT NULL,
            `sort` int(11) NOT NULL DEFAULT 0,
            `admin_view` tinyint(1) NOT NULL DEFAULT 0,
            `site_type` tinyint(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (`id`),
            UNIQUE KEY `name` (`name`),
            KEY `idx_tipi_modules_typ_id` (`typ_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        
        Db::query($sql);
    }
    
    /**
     * Skanowanie dostępnych modułów
     */
    public function scanAvailableModules(): array
    {
        $modules = [];

        $this->ensureModuleRegistryLoaded();

        if (class_exists(\Tipi\Module\ModuleRegistry::class, false)) {
            foreach (\Tipi\Module\ModuleRegistry::discover($this->modulesPath) as $moduleName => $manifest) {
                $modules[$moduleName] = $manifest;
                $modules[$moduleName]['installed'] = $this->isModuleInstalled($moduleName);
                $modules[$moduleName]['active'] = $this->isModuleActive($moduleName);
            }

            return $modules;
        }

        $dirs = glob($this->modulesPath . '*', GLOB_ONLYDIR);
        
        foreach ($dirs as $dir) {
            $moduleName = basename($dir);
            $infoFile = $dir . '/module.info.php';
            
            if (file_exists($infoFile)) {
                $moduleInfo = include $infoFile;
                $modules[$moduleName] = $moduleInfo['module_info'] ?? [];
                $modules[$moduleName]['path'] = $dir;
                $modules[$moduleName]['installed'] = $this->isModuleInstalled($moduleName);
                $modules[$moduleName]['active'] = $this->isModuleActive($moduleName);
            }
        }
        
        return $modules;
    }
    
    /**
     * Lista zainstalowanych modułów
     */
    public function getInstalledModules(): array
    {
        $modules = [];
        $result = Db::select('tipi_modules', '', '*', 'name ASC, id ASC');

        while ($row = Db::fetch($result)) {
            $name = (string) ($row['name'] ?? '');
            if ($name === '') {
                continue;
            }

            $rowId = (int) ($row['id'] ?? 0);
            $existingId = isset($modules[$name]) ? (int) ($modules[$name]['id'] ?? 0) : 0;
            if (!isset($modules[$name]) || $rowId >= $existingId) {
                $modules[$name] = $row;
            }
        }

        Db::close();
        return array_values($modules);
    }
    
    /**
     * Sprawdzenie czy moduł jest zainstalowany
     */
    public function isModuleInstalled(string $moduleName): bool
    {
        $result = Db::select('tipi_modules', ['name' => $moduleName], 'id');
        $installed = Db::rowCount($result) > 0;
        Db::close();
        
        return $installed;
    }
    
    /**
     * Sprawdzenie czy moduł jest aktywny
     */
    public function isModuleActive(string $moduleName): bool
    {
        $result = Db::select('tipi_modules', ['name' => $moduleName, 'status' => 'active'], 'id');
        $active = Db::rowCount($result) > 0;
        Db::close();
        
        return $active;
    }

    public function isNativeModule(string $moduleName): bool
    {
        $moduleName = strtolower(trim($moduleName));
        if ($moduleName === '' || preg_match('/^[a-z][a-z0-9_]*$/', $moduleName) !== 1) {
            return false;
        }

        $localInstaller = $this->modulesPath . $moduleName . '/installer.php';
        if (is_file($localInstaller)) {
            return false;
        }

        if (in_array($moduleName, self::NATIVE_MODULES, true)) {
            return true;
        }

        $rootDir = defined('ROOT_DIR')
            ? rtrim((string) ROOT_DIR, '/\\')
            : dirname(__DIR__, 5);

        foreach ([
            dirname(__DIR__) . '/' . $moduleName,
        ] as $corePath) {
            if (is_dir($corePath)) {
                return true;
            }
        }

        $frontendRuntime = $rootDir . '/tipi/core/' . $moduleName;
        if (is_dir($frontendRuntime) && !is_file($this->modulesPath . $moduleName . '/module.json')) {
            return true;
        }

        return false;
    }

    public function repairModule(string $moduleName): bool
    {
        try {
            $moduleName = strtolower(trim($moduleName));
            if ($moduleName === '' || preg_match('/^[a-z][a-z0-9_]*$/', $moduleName) !== 1) {
                $this->errors[] = 'Niepoprawna nazwa modulu';
                return false;
            }

            if ($this->isNativeModule($moduleName)) {
                $this->errors[] = "Modul natywny '$moduleName' nie wymaga naprawy instalacji";
                return false;
            }

            $installerPath = $this->modulesPath . $moduleName . '/installer.php';
            if (!is_file($installerPath)) {
                $this->errors[] = "Brak pliku instalatora dla modulu '$moduleName'";
                return false;
            }

            require_once $installerPath;
            $installerClass = ucfirst($moduleName) . 'Installer';
            if (!class_exists($installerClass)) {
                $this->errors[] = "Klasa instalatora '$installerClass' nie istnieje";
                return false;
            }

            $installer = new $installerClass();
            if (!method_exists($installer, 'install') || !$installer->install()) {
                $this->errors = array_merge(
                    $this->errors,
                    method_exists($installer, 'getErrors') ? (array) $installer->getErrors() : []
                );
                if ($this->errors === []) {
                    $this->errors[] = "Instalator modulu '$moduleName' zakonczyl sie bledem";
                }
                return false;
            }

            if (method_exists($installer, 'getSuccess')) {
                $this->success = array_merge($this->success, (array) $installer->getSuccess());
            }
            $this->success[] = "Instalacja modulu '$moduleName' zostala naprawiona";

            return true;
        } catch (Throwable $e) {
            $this->errors[] = "Blad naprawy instalacji modulu '$moduleName': " . $e->getMessage();
            return false;
        }
    }
    
    /**
     * Instalacja modułu
     */
    public function installModule(string $moduleName): bool
    {
        try {
            // Sprawdź czy moduł już nie jest zainstalowany
            if ($this->isModuleInstalled($moduleName)) {
                $this->errors[] = "Moduł '$moduleName' jest już zainstalowany";
                return false;
            }
            
            if ($this->hasBlockingProblems($moduleName)) {
                return false;
            }

            // Sprawdź czy istnieje instalator
            $installerPath = $this->modulesPath . $moduleName . '/installer.php';
            if (!file_exists($installerPath)) {
                $this->errors[] = "Brak pliku instalatora dla modułu '$moduleName'";
                return false;
            }
            
            // Załaduj instalator
            require_once $installerPath;
            $installerClass = ucfirst($moduleName) . 'Installer';
            
            if (!class_exists($installerClass)) {
                $this->errors[] = "Klasa instalatora '$installerClass' nie istnieje";
                return false;
            }
            
            // Uruchom instalację
            $installer = new $installerClass();
            if ($installer->install()) {
                $this->success = array_merge($this->success, $installer->getSuccess());
                // Instalator tworzy bieżący schemat, więc zapisujemy wersję z manifestu.
                $manifest = $this->manifest($moduleName);
                if ($manifest !== null) {
                    $this->storeVersion($moduleName, (string) $manifest['version']);
                }
                return true;
            } else {
                $this->errors = array_merge($this->errors, $installer->getErrors());
                return false;
            }
            
        } catch (Throwable $e) {
            $this->errors[] = "Błąd podczas instalacji modułu '$moduleName': " . $e->getMessage();
            return false;
        }
    }
    
    /**
     * Deinstalacja modułu
     */
    public function uninstallModule(string $moduleName, bool $removeData = false): bool
    {
        try {
            if ($this->isNativeModule($moduleName)) {
                $this->errors[] = "Modul natywny '$moduleName' nie moze byc odinstalowany z panelu";
                return false;
            }

            // Sprawdź czy moduł jest zainstalowany
            if (!$this->isModuleInstalled($moduleName)) {
                $this->errors[] = "Moduł '$moduleName' nie jest zainstalowany";
                return false;
            }
            
            // Sprawdź zależności
            if (!$this->checkDependencies($moduleName)) {
                return false;
            }
            
            // Załaduj instalator
            $installerPath = $this->modulesPath . $moduleName . '/installer.php';
            if (file_exists($installerPath)) {
                require_once $installerPath;
                $installerClass = ucfirst($moduleName) . 'Installer';
                
                if (class_exists($installerClass)) {
                    $installer = new $installerClass();
                    if ($installer->uninstall($removeData)) {
                        $this->success = array_merge($this->success, $installer->getSuccess());
                        return true;
                    } else {
                        $this->errors = array_merge($this->errors, $installer->getErrors());
                        return false;
                    }
                }
            }
            
            // Jeśli nie ma instalatora, usuń tylko z rejestru
            Db::delete('tipi_modules', array('name' => $moduleName));
            $this->success[] = "Moduł '$moduleName' został usunięty z rejestru";
            
            return true;
            
        } catch (Throwable $e) {
            $this->errors[] = "Błąd podczas deinstalacji modułu '$moduleName': " . $e->getMessage();
            return false;
        }
    }
    
    /**
     * Aktywacja modułu
     */
    public function activateModule(string $moduleName): bool
    {
        if (!$this->isModuleInstalled($moduleName)) {
            $this->errors[] = "Moduł '$moduleName' nie jest zainstalowany";
            return false;
        }

        if ($this->hasBlockingProblems($moduleName)) {
            return false;
        }
        
        $data = ['status' => 'active'];
        $result = Db::update('tipi_modules', $data, array('name' => $moduleName));
        
        if ($result) {
            $this->success[] = "Moduł '$moduleName' został aktywowany";
            return true;
        } else {
            $this->errors[] = "Błąd podczas aktywacji modułu '$moduleName'";
            return false;
        }
    }
    
    /**
     * Deaktywacja modułu
     */
    public function deactivateModule(string $moduleName): bool
    {
        if (!$this->isModuleInstalled($moduleName)) {
            $this->errors[] = "Moduł '$moduleName' nie jest zainstalowany";
            return false;
        }
        
        // Sprawdź zależności
        if (!$this->checkDependencies($moduleName)) {
            return false;
        }
        
        $data = ['status' => 'inactive'];
        $result = Db::update('tipi_modules', $data, array('name' => $moduleName));
        
        if ($result) {
            $this->success[] = "Moduł '$moduleName' został deaktywowany";
            return true;
        } else {
            $this->errors[] = "Błąd podczas deaktywacji modułu '$moduleName'";
            return false;
        }
    }

    /**
     * Aktualizacja modułu (migracje i synchronizacja wersji)
     */
    public function updateModule(string $moduleName): bool
    {
        try {
            if (!$this->isValidModuleName($moduleName) || !$this->isModuleInstalled($moduleName)) {
                $this->errors[] = "Moduł '$moduleName' nie jest zainstalowany";
                return false;
            }

            $manifest = $this->manifest($moduleName);
            $installed = $this->installedModulesMap()[$moduleName]['version'] ?? '0.0.0';
            $target = $manifest !== null ? (string) $manifest['version'] : $installed;

            if (version_compare(\Tipi\Module\VersionConstraint::pad($target), \Tipi\Module\VersionConstraint::pad($installed), '<')) {
                $this->errors[] = "Pliki modułu '$moduleName' ($target) są starsze niż zainstalowana wersja ($installed)";
                return false;
            }

            if ($this->hasBlockingProblems($moduleName)) {
                return false;
            }

            $directory = $this->modulesPath . $moduleName;
            $steps = \Tipi\Module\UpdateSteps::pending($directory, $installed, $target);
            $updaterPath = $directory . '/updater.php';

            if (is_file($updaterPath)) {
                if (!$this->runLegacyUpdater($moduleName, $updaterPath)) {
                    return false;
                }
            } elseif (!is_dir($directory . '/updates') && $installed !== $target) {
                $this->errors[] = "Moduł '$moduleName' nie ma katalogu updates/ ani pliku updater.php";
                return false;
            }

            \Tipi\Module\UpdateSteps::run($steps, function (string $version) use ($moduleName): void {
                $this->storeVersion($moduleName, $version);
            });
            $this->storeVersion($moduleName, $target);
            \Tipi\Module\ModuleRegistry::flushCache();

            $this->success[] = "Moduł '$moduleName' jest w wersji $target";
            return true;
        } catch (Throwable $e) {
            $this->errors[] = "Błąd podczas aktualizacji modułu '$moduleName': " . $e->getMessage();
            return false;
        }
    }

    /**
     * Problemy blokujące instalację, aktywację lub aktualizację modułu.
     *
     * @return list<string>
     */
    public function moduleProblems(string $moduleName): array
    {
        $manifest = $this->manifest($moduleName);
        if ($manifest === null) {
            return [];
        }

        return \Tipi\Module\Compatibility::problems(
            $manifest,
            defined('TIPI_VERSION') ? (string) TIPI_VERSION : '0.0.0',
            PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION,
            $this->installedModulesMap()
        );
    }

    /** Wersja z plików, jeżeli jest nowsza od zainstalowanej. */
    public function availableUpdate(string $moduleName, string $installedVersion): ?string
    {
        $manifest = $this->manifest($moduleName);
        if ($manifest === null) {
            return null;
        }

        $available = (string) $manifest['version'];

        return version_compare(
            \Tipi\Module\VersionConstraint::pad($available),
            \Tipi\Module\VersionConstraint::pad($installedVersion),
            '>'
        ) ? $available : null;
    }

    private function isValidModuleName(string $moduleName): bool
    {
        return preg_match('/^[a-z][a-z0-9_]*$/', $moduleName) === 1;
    }

    /** @return array<string, mixed>|null */
    private function manifest(string $moduleName): ?array
    {
        if (!$this->isValidModuleName($moduleName)) {
            return null;
        }

        return \Tipi\Module\ModuleRegistry::load($this->modulesPath . $moduleName);
    }

    /** @return array<string, array{version: string, active: bool}> */
    private function installedModulesMap(): array
    {
        $map = [];
        $result = Db::select('tipi_modules', '', 'name, version, status', 'id ASC');
        while ($row = Db::fetch($result)) {
            $map[(string) $row['name']] = [
                'version' => (string) $row['version'],
                'active' => (string) $row['status'] === 'active',
            ];
        }
        Db::close();

        return $map;
    }

    private function hasBlockingProblems(string $moduleName): bool
    {
        $problems = $this->moduleProblems($moduleName);
        foreach ($problems as $problem) {
            $this->errors[] = "Moduł '$moduleName': " . $problem;
        }

        return $problems !== [];
    }

    private function storeVersion(string $moduleName, string $version): void
    {
        if (Db::update('tipi_modules', ['version' => $version], ['name' => $moduleName]) === false) {
            throw new RuntimeException("Nie zapisano wersji $version modułu '$moduleName'");
        }
    }

    private function runLegacyUpdater(string $moduleName, string $updaterPath): bool
    {
        require_once $updaterPath;
        $updaterClass = ucfirst($moduleName) . 'Updater';
        if (!class_exists($updaterClass)) {
            $this->errors[] = "Klasa updatera '$updaterClass' nie istnieje";
            return false;
        }

        $updater = new $updaterClass();
        if (!method_exists($updater, 'updateToLatest')) {
            $this->errors[] = "Updater modułu '$moduleName' nie posiada metody updateToLatest()";
            return false;
        }

        if (!$updater->updateToLatest()) {
            $errors = method_exists($updater, 'getErrors') ? (array) $updater->getErrors() : [];
            $this->errors = array_merge(
                $this->errors,
                $errors !== [] ? $errors : ["Aktualizacja modułu '$moduleName' zakończyła się błędem"]
            );
            return false;
        }

        if (method_exists($updater, 'getSuccess')) {
            $this->success = array_merge($this->success, (array) $updater->getSuccess());
        }

        return true;
    }
    
    /**
     * Sprawdzenie zależności modułu
     */
    private function checkDependencies(string $moduleName): bool
    {
        // Sprawdź czy inne moduły zależą od tego modułu
        $result = Db::select('tipi_modules', [
            'dependencies' => ['operator' => 'LIKE', 'value' => '%' . $moduleName . '%'],
            'status' => 'active',
        ], 'name, display_name');
        
        $dependentModules = [];
        while ($row = Db::fetch($result)) {
            $dependentModules[] = $row['display_name'];
        }
        Db::close();

        $activeManifests = [];
        foreach ($this->installedModulesMap() as $name => $row) {
            $manifest = $row['active'] ? $this->manifest($name) : null;
            if ($manifest !== null) {
                $activeManifests[$name] = $manifest;
            }
        }
        $dependentModules = array_values(array_unique(array_merge(
            $dependentModules,
            \Tipi\Module\Compatibility::dependents($moduleName, $activeManifests)
        )));
        
        if (!empty($dependentModules)) {
            $this->errors[] = "Nie można deaktywować/usunąć modułu '$moduleName'. Zależą od niego moduły: " . implode(', ', $dependentModules);
            return false;
        }
        
        return true;
    }
    
    /**
     * Pobierz informacje o module
     */
    public function getModuleInfo(string $moduleName): ?array
    {
        $moduleName = trim($moduleName);
        if ($moduleName === '') {
            return null;
        }

        $infoFile = $this->modulesPath . $moduleName . '/module.info.php';
        
        if (file_exists($infoFile)) {
            return include $infoFile;
        }

        $result = Db::select('tipi_modules', ['name' => $moduleName], '*', null, '1');
        while ($row = Db::fetch($result)) {
            Db::close();

            return [
                'module_info' => [
                    'name' => $row['name'] ?? $moduleName,
                    'display_name' => $row['display_name'] ?? $moduleName,
                    'description' => 'Modul core zarejestrowany w tipi_modules.',
                    'version' => $row['version'] ?? '1.0.0',
                    'author' => 'TIPIcms',
                    'category' => ((int) ($row['site_type'] ?? 0) === 1) ? 'Frontend' : 'Panel',
                    'license' => 'TIPIcms',
                    'created' => $row['install_date'] ?? 'N/A',
                    'php_version' => '8.4.0',
                    'min_tipi_version' => '3.1.0',
                ],
                'module_features' => array_values(array_filter([
                    ((int) ($row['admin_view'] ?? 0) > 0) ? 'Widoczny w panelu administracyjnym' : null,
                    ((int) ($row['site_type'] ?? 0) === 1) ? 'Dostepny jako typ strony frontendowej' : null,
                    trim((string) ($row['panel_menu'] ?? '')) !== '' ? 'Posiada submenu panelu' : null,
                ])),
            ];
        }
        Db::close();
        
        return null;
    }

    /**
     * Akcja info dla kontrolera – ładuje widok info.php
     */
    public function Info(): void
    {
        global $index, $infosite, $framework;
        include($index->framework($infosite));
    }
    
    /**
     * Pobierz błędy
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
    
    /**
     * Pobierz komunikaty sukcesu
     */
    public function getSuccess(): array
    {
        return $this->success;
    }
    
    /**
     * Wyczyść komunikaty
     */
    public function clearMessages(): void
    {
        $this->errors = [];
        $this->success = [];
    }
}
