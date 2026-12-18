<?php

include_once __DIR__ . "/air.php";  // funkcja ładowania class //wersja dla panelu //
$sky['sky']['base_dir'] = '..';
include_once(ROOT_DIR."sky/sky.php");  // dane globalne
$sky['sky']['admin_slug'] = tipi_admin_slug();
$sky['sky']['admin'] = $sky['sky']['admin_slug'];
$sky['sky']['admin_url'] = tipi_admin_url();
$sky = array_merge($sky, Wind::getSky());

$index = new Index();
$login = new Login();
$user = $login->checkIsLogin();
//print_r($user);

tipi::controller('observers');  //włączenie obserwatora

if ($user['id'] == 0) {
    $parameters = $index->getParameters();

    // Dla niezalogowanego panelu pierwszy segment po REQUEST_URI to zwykle
    // "tipiadmin", a wlasciwa akcja auth siedzi dopiero w kolejnym segmencie
    // (np. /tipiadmin/remind_password, /tipiadmin/reset/<token>). Normalizujemy
    // tablice tak, aby modul login dostal akcje w [0], a ewentualny token w [1].
    if (($parameters[1] ?? null) !== null) {
        $parameters[0] = $parameters[1] ?? null;
        if (isset($parameters[2])) {
            $parameters[1] = $parameters[2];
        } else {
            unset($parameters[1]);
        }
        if (isset($parameters[3])) {
            $parameters[2] = $parameters[3];
        } else {
            unset($parameters[2]);
        }
        if (isset($parameters[4])) {
            $parameters[3] = $parameters[4];
        } else {
            unset($parameters[3]);
        }
    }

    tipi::controller('login');
} else {
    $infosite = $index->getInfosite(); // info o stronie

    // Twardy fallback: jeśli brak dopasowania modułu w tabeli typ,
    // panel ma otworzyć dashboard zamiast include pustego pliku.
    if (!isset($infosite['module']) || $infosite['module'] === '') {
        $infosite = array(
            'id_site' => 0,
            'module' => 'dashboard',
            'url_site' => $_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'],
        );
    }

    $parameters = $index->getParameters($infosite); // pobranie parametrów z adresu
    $framework = new Framework();

    $isLogoutRequest = false;
    foreach (array_slice($parameters, 0, 4) as $parameter) {
        if (strtolower(trim((string) $parameter)) === 'logout') {
            $isLogoutRequest = true;
            break;
        }
    }

    // Akcje panelu wywolane z obcej strony (CSRF na adresach GET).
    require_once ROOT_DIR . 'src/Tipi/Security/RequestOrigin.php';
    if (\Tipi\Security\RequestOrigin::shouldBlock($_SERVER, $parameters)) {
        Tipi::setMsg('Zablokowano akcje wywolana z innej strony. Wykonaj ja bezposrednio w panelu.', Tipi::MSG_ERROR);
        header('location: ' . $sky['sky']['admin_url'], true, 303);
        exit();
    }

    if (
        Tipi::isAdminDemoAccess($user['access'] ?? '')
        && ($infosite['module'] ?? '') === 'users'
        && !$isLogoutRequest
    ) {
        Tipi::setMsg('Konto DEMO nie ma dostępu do zarządzania użytkownikami.', Tipi::MSG_ERROR);
        header('location: ' . $sky['sky']['admin_url']);
        exit();
    }

    if (Tipi::isAdminDemoAccess($user['access'] ?? '') && Tipi::isAdminMutatingRequest($parameters)) {
        Tipi::setMsg('Konto DEMO ma tylko podgląd. Zapisywanie danych i operacje modyfikujące są zablokowane.', Tipi::MSG_ERROR);
        framework::Redirect();
        exit();
    }

    //print_r($parameters);
    //print_r($infosite);
    if(isset($infosite['module']) && $infosite['module'] !== ''){
        tipi::controller($infosite['module']);  //włączenie controllera danego modułu
    } else {
        tipi::controller('dashboard');  // domyślny moduł po zalogowaniu
    }
    
}
