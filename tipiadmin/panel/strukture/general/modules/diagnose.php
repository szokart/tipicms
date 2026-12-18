<?php
/**
 * Diagnostyka panelu moduĹ‚Ăłw TIPIcms
 * Sprawdzenie konfiguracji i dostÄ™pnoĹ›ci
 */

// Sprawdzenie Ĺ›cieĹĽek
echo "<h2>đź”Ť Diagnostyka panelu moduĹ‚Ăłw</h2>";

echo "<h3>đź“ Sprawdzenie plikĂłw:</h3>";
$files = [
    'modules.php' => 'tipiadmin/panel/strukture/general/modules.php',
    'index.php' => 'tipiadmin/panel/strukture/general/modules/index.php',
    'info.php' => 'tipiadmin/panel/strukture/general/modules/info.php',
    'module.manager.class.php' => 'tipiadmin/sky/core/module.manager.class.php'
];

foreach ($files as $name => $path) {
    $exists = file_exists($path);
    echo "- <strong>$name</strong>: " . ($exists ? "âś… OK" : "âťŚ BRAK") . " ($path)<br>";
}

echo "<h3>đź—„ď¸Ź Sprawdzenie bazy danych:</h3>";

// SprawdĹş poĹ‚Ä…czenie z bazÄ… danych
try {
    if (class_exists('Db')) {
        echo "- Klasa Db: âś… DostÄ™pna<br>";
        
        // Sprawdz tabele tipi_modules
        $result = Db::query("SHOW TABLES LIKE 'tipi_modules'");
        if (Db::numRows($result) > 0) {
            echo "- Tabela 'tipi_modules': âś… Istnieje<br>";
            
            // SprawdĹş pozycjÄ™ modules
            $result = Db::select('tipi_modules', array('name' => 'modules'), '*');
            if (Db::numRows($result) > 0) {
                echo "- Pozycja 'modules': âś… Istnieje<br>";
                while ($row = Db::fetch($result)) {
                    echo "  - ID: " . $row['id'] . "<br>";
                    echo "  - Menu: " . ($row['display_name'] ?? $row['name']) . "<br>";
                    echo "  - Ikona: " . $row['icon'] . "<br>";
                    echo "  - Status: " . $row['status'] . "<br>";
                    echo "  - Pozycja w menu: " . ($row['sort'] ?? 0) . "<br>";
                }
            } else {
                echo "- Pozycja 'modules': âťŚ BRAK - trzeba dodaÄ‡!<br>";
                echo "<strong>Wykonaj:</strong> php sky/cli/update.php --migrate --yes<br>";
            }
            Db::close();
            
        } else {
            echo "- Tabela 'tipi_modules': âťŚ NIE ISTNIEJE<br>";
        }
        
    } else {
        echo "- Klasa Db: âťŚ NiedostÄ™pna<br>";
    }
} catch (Exception $e) {
    echo "- BĹ‚Ä…d bazy danych: âťŚ " . $e->getMessage() . "<br>";
}

echo "<h3>đź”§ Sprawdzenie klas:</h3>";
$classes = ['TipiModuleManager', 'Core', 'Index', 'framework', 'tipi'];
foreach ($classes as $className) {
    $exists = class_exists($className);
    echo "- <strong>$className</strong>: " . ($exists ? "âś… DostÄ™pna" : "âťŚ NiedostÄ™pna") . "<br>";
}

echo "<h3>đźŚ Sprawdzenie URL:</h3>";
echo "- Aktualny URL: " . $_SERVER['REQUEST_URI'] . "<br>";
echo "- Parametry: " . print_r($_GET, true) . "<br>";

global $parameters;
if (isset($parameters)) {
    echo "- Parametry TIPIcms: " . print_r($parameters, true) . "<br>";
} else {
    echo "- Parametry TIPIcms: âťŚ NiedostÄ™pne<br>";
}

echo "<h3>đź’ˇ Rekomendacje:</h3>";
echo "1. JeĹ›li pozycja 'modules' nie istnieje w bazie, dodaj jÄ… SQL-em<br>";
echo "2. SprawdĹş uprawnienia do katalogĂłw<br>";
echo "3. SprawdĹş logi bĹ‚Ä™dĂłw PHP<br>";
echo "4. Upewnij siÄ™ ĹĽe jesteĹ› zalogowany jako administrator<br>";
?>
