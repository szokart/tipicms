<?php
global $parameters;

echo "<h1>Test Panelu Modułów</h1>";

echo "<h3>1. Sprawdzenie parametrów:</h3>";
echo "<pre>";
print_r($parameters);
echo "</pre>";

echo "<h3>2. Sprawdzenie ścieżek:</h3>";
$currentDir = dirname(__FILE__);
echo "Bieżący katalog: " . $currentDir . "<br>";
echo "Plik index.php: " . $currentDir . "/index.php " . (file_exists($currentDir . "/index.php") ? "(ISTNIEJE)" : "(NIE ISTNIEJE)") . "<br>";
echo "Plik info.php: " . $currentDir . "/info.php " . (file_exists($currentDir . "/info.php") ? "(ISTNIEJE)" : "(NIE ISTNIEJE)") . "<br>";

// Sprawdź ścieżkę do menedżera modułów
$managerPath1 = dirname(__FILE__) . '/../../../sky/core/module.manager.class.php';
$managerPath2 = tipi_admin_fs_path('sky/core/module.manager.class.php');
$managerPath3 = realpath(dirname(__FILE__) . '/../../../sky/core/module.manager.class.php');

echo "Ścieżka menedżera 1: " . $managerPath1 . " " . (file_exists($managerPath1) ? "(ISTNIEJE)" : "(NIE ISTNIEJE)") . "<br>";
echo "Ścieżka menedżera 2: " . $managerPath2 . " " . (file_exists($managerPath2) ? "(ISTNIEJE)" : "(NIE ISTNIEJE)") . "<br>";
echo "Ścieżka menedżera 3: " . $managerPath3 . " " . (file_exists($managerPath3) ? "(ISTNIEJE)" : "(NIE ISTNIEJE)") . "<br>";

echo "<h3>3. Sprawdzenie klasy menedżera:</h3>";
try {
    // Sprawdź dostępność klas TIPIcms
    echo "Klasa Db: " . (class_exists('Db') ? "✅ DOSTĘPNA" : "❌ NIEDOSTĘPNA") . "<br>";
    echo "Klasa framework: " . (class_exists('framework') ? "✅ DOSTĘPNA" : "❌ NIEDOSTĘPNA") . "<br>";
    echo "Klasa tipi: " . (class_exists('tipi') ? "✅ DOSTĘPNA" : "❌ NIEDOSTĘPNA") . "<br>";
    
    // Spróbuj różnych ścieżek do menedżera
    $managerLoaded = false;
    
    if (file_exists($managerPath1)) {
        require_once $managerPath1;
        $managerLoaded = true;
        echo "✅ Plik module.manager.class.php załadowany z ścieżki 1<br>";
    } elseif (file_exists($managerPath2)) {
        require_once $managerPath2;
        $managerLoaded = true;
        echo "✅ Plik module.manager.class.php załadowany z ścieżki 2<br>";
    } elseif (file_exists($managerPath3)) {
        require_once $managerPath3;
        $managerLoaded = true;
        echo "✅ Plik module.manager.class.php załadowany z ścieżki 3<br>";
    } else {
        echo "❌ Nie można znaleźć pliku module.manager.class.php<br>";
    }
    
    if ($managerLoaded) {
        echo "Klasa TipiModuleManager: " . (class_exists('TipiModuleManager') ? "✅ DOSTĘPNA" : "❌ NIEDOSTĘPNA") . "<br>";
        
        $moduleManager = new TipiModuleManager();
        echo "✅ Klasa TipiModuleManager utworzona<br>";
        
        $availableModules = $moduleManager->scanAvailableModules();
        echo "✅ Znaleziono " . count($availableModules) . " dostępnych modułów<br>";
        
        $installedModules = $moduleManager->getInstalledModules();
        echo "✅ Znaleziono " . count($installedModules) . " zainstalowanych modułów<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Błąd: " . $e->getMessage() . "<br>";
}echo "<h3>4. Lista dostępnych modułów:</h3>";
if (isset($availableModules)) {
    echo "<ul>";
    foreach ($availableModules as $name => $info) {
        echo "<li>$name - " . ($info['display_name'] ?? 'Brak nazwy') . "</li>";
    }
    echo "</ul>";
}

echo "<h3>5. Test ładowania widoku:</h3>";
if ($parameters[1] === 'debug') {
    echo "Tryb debug aktywny";
} else {
    echo '<a href="?debug">Kliknij tutaj aby przetestować</a>';
}
?>
