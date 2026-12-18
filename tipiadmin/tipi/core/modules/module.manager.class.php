<?php
/**
 * Menedżer modułów TIPIcms
 * Centralny system zarządzania modułami
 * 
 * @package TIPIcms
 * @version 2.0.0
 */

// Zabezpieczenie przed bezpośrednim dostępem
if (!defined('TIPI_SECURITY') && !defined('TIPIADMIN')) {
    // Jeśli nie ma żadnej z konstant, sprawdź czy to jest wywołanie z panelu admin
    if (!tipi_is_admin_request_uri()) {
        die('Direct access not permitted');
    }
}

class TipiModuleManager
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
        CREATE TABLE IF NOT EXISTS `tipi_modules` (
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
        $installed = Db::numRows($result) > 0;
        Db::close();
        
        return $installed;
    }
    
    /**
     * Sprawdzenie czy moduł jest aktywny
     */
    public function isModuleActive(string $moduleName): bool
    {
        $result = Db::select('tipi_modules', ['name' => $moduleName, 'status' => 'active'], 'id');
        $active = Db::numRows($result) > 0;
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
        } catch (Exception $e) {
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
                return true;
            } else {
                $this->errors = array_merge($this->errors, $installer->getErrors());
                return false;
            }
            
        } catch (Exception $e) {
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
            
        } catch (Exception $e) {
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
        $infoFile = $this->modulesPath . $moduleName . '/module.info.php';
        
        if (file_exists($infoFile)) {
            return include $infoFile;
        }
        
        return null;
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
