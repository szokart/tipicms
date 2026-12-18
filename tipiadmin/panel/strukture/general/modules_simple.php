<?php
/**
 * Uproszczony panel modułów - wersja testowa
 */
global $parameters, $framework;

echo '<section class="content-header">';
echo '<h1>Panel Modułów <small>wersja testowa</small></h1>';
echo '</section>';

echo '<section class="content">';

// Test podstawowy
echo '<div class="row">';
echo '<div class="col-md-12">';
echo '<div class="box box-primary">';
echo '<div class="box-header with-border">';
echo '<h3 class="box-title">Test panelu modułów</h3>';
echo '</div>';
echo '<div class="box-body">';

echo '<p><strong>Status:</strong> Panel modułów jest aktywny</p>';
echo '<p><strong>Parametry:</strong> ' . print_r($parameters, true) . '</p>';
echo '<p><strong>Framework:</strong> ' . (isset($framework) ? 'Dostępny' : 'Niedostępny') . '</p>';

// Test klasy Db
if (class_exists('Db')) {
    echo '<p><strong>Baza danych:</strong> ✅ Połączenie OK</p>';
    
    // Sprawdź pozycję menu
    try {
        $result = Db::select('tipi_modules', array('name' => 'modules'), '*');
        if (Db::numRows($result) > 0) {
            echo '<p><strong>Pozycja menu:</strong> ✅ Istnieje</p>';
        } else {
            echo '<p><strong>Pozycja menu:</strong> ❌ Brak - <a href="#" onclick="addMenuEntry()">Dodaj teraz</a></p>';
        }
        Db::close();
    } catch (Exception $e) {
        echo '<p><strong>Błąd bazy:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
    }
} else {
    echo '<p><strong>Baza danych:</strong> ❌ Klasa Db niedostępna</p>';
}

// Test menedżera modułów
try {
    $managerPath = dirname(__FILE__) . '/../../../sky/core/module.manager.class.php';
    if (file_exists($managerPath)) {
        require_once $managerPath;
        $moduleManager = new TipiModuleManager();
        echo '<p><strong>Menedżer modułów:</strong> ✅ Załadowany</p>';
        
        $modules = $moduleManager->scanAvailableModules();
        echo '<p><strong>Znalezione moduły:</strong> ' . count($modules) . '</p>';
        
        foreach ($modules as $name => $info) {
            echo '<div class="alert alert-info">';
            echo '<strong>' . htmlspecialchars($info['display_name'] ?? $name) . '</strong><br>';
            echo 'Wersja: ' . htmlspecialchars($info['version'] ?? '1.0') . '<br>';
            echo 'Status: ' . ($info['installed'] ? 'Zainstalowany' : 'Niezainstalowany');
            echo '</div>';
        }
        
    } else {
        echo '<p><strong>Menedżer modułów:</strong> ❌ Plik nie istnieje: ' . $managerPath . '</p>';
    }
} catch (Exception $e) {
    echo '<p><strong>Menedżer modułów:</strong> ❌ Błąd: ' . htmlspecialchars($e->getMessage()) . '</p>';
}

echo '<hr>';
echo '<p><strong>Akcje:</strong></p>';
echo '<a href="' . ($framework->getUrla('diagnose') ?? '#') . '" class="btn btn-info">Diagnostyka szczegółowa</a> ';
echo '<a href="#" onclick="location.reload()" class="btn btn-outline-secondary">Odśwież</a>';

echo '</div>';
echo '</div>';
echo '</div>';
echo '</div>';

echo '</section>';

echo '<script>
function addMenuEntry() {
    if (confirm("Czy chcesz dodać pozycję menu do bazy danych?")) {
        fetch(window.location.href, {
            method: "POST",
            headers: {"Content-Type": "application/x-www-form-urlencoded"},
            body: "action=add_menu"
        }).then(() => {
            alert("Pozycja menu została dodana. Odśwież stronę.");
            location.reload();
        });
    }
}
</script>';

// Obsługa POST
if ($_POST['action'] ?? '' === 'add_menu') {
    try {
        $menuData = [
            'name' => 'modules',
            'menu' => 'Moduły',
            'icon' => 'fa-cubes',
            'view' => 1,
            'in_amenu' => 100,
            'status' => 1,
            'submenu' => ''
        ];
        
        Db::insert('tipi_modules', [
            'name' => 'modules',
            'display_name' => 'Moduly',
            'version' => '1.0.0',
            'status' => 'active',
            'icon' => 'fa-cubes',
            'sort' => 100,
            'admin_view' => 1,
            'site_type' => 0,
        ]);
        echo '<div class="alert alert-success">Pozycja menu została dodana!</div>';
    } catch (Exception $e) {
        echo '<div class="alert alert-danger">Błąd: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}
?>
