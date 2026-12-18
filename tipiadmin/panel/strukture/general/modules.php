<?php

global $parameters;

// Inicjalizujemy menadżer modułów
require_once('tipi/core/modules/modules.class.php');

try {
    $moduleManager = new Modules();
    
    // Przygotowujemy dane dla widoków
    $availableModules = $moduleManager->scanAvailableModules();
    $installedModules = $moduleManager->getInstalledModules();
    
} catch (Exception $e) {
    tipi::setMsg('Błąd podczas inicjalizacji menedżera modułów: ' . $e->getMessage(), 'error');
    $availableModules = [];
    $installedModules = [];
    $moduleManager = null;
}

// Udostępniamy globalnie
if (is_array($installedModules)) {
    $normalizedInstalled = [];
    foreach ($installedModules as $moduleKey => $moduleRow) {
        if (!is_array($moduleRow)) {
            continue;
        }

        $moduleName = (string) ($moduleRow['name'] ?? (is_string($moduleKey) ? $moduleKey : ''));
        if ($moduleName === '') {
            continue;
        }

        $rowId = (int) ($moduleRow['id'] ?? 0);
        $existingId = isset($normalizedInstalled[$moduleName]) ? (int) ($normalizedInstalled[$moduleName]['id'] ?? 0) : 0;
        if (!isset($normalizedInstalled[$moduleName]) || $rowId >= $existingId) {
            $normalizedInstalled[$moduleName] = $moduleRow;
        }
    }

    ksort($normalizedInstalled);
    $installedModules = array_values($normalizedInstalled);
}

$GLOBALS['moduleManager'] = $moduleManager;
$GLOBALS['availableModules'] = $availableModules;
$GLOBALS['installedModules'] = $installedModules;

//include(framework::getEditNew($parameters[1]));
$sites = array('index', 'info', 'debug', 'test-paths');
include(framework::getSwitchSite($parameters[1], $sites));

