<?php
include_once __DIR__ . "/air.php";  // funkcja ładowania class
include_once __DIR__ . "/sky.php";  // dane info

// Defensive bootstrap for VPS migrations with legacy empty *.class.php stubs.
if (!class_exists('Wind', false) && file_exists(ROOT_DIR . 'sky/core/wind.php')) {
    require_once ROOT_DIR . 'sky/core/wind.php';
}

//echo $_SERVER['REQUEST_URI'];
$index = new Index();

//logger::addEvent (1, __FILE__, __LINE__, 'POST: '.print_r($_POST, true));

if (isset($_GET['install'])) {
    tipi::controller('install');
} else {
    $sky = array_merge($sky, Wind::getSky(0));
    //print_r($sky);
    $infosite = $index->getInfosite(); // info o stronie
    $parameters = $index->getParameters($infosite); // pobranie parametrów z adresu

    //
    //print_r($sky);
    //print_r($infosite);
    //echo keyform::getKf(); // klucz zabezpieczający formularze //
    //tipi::controller('cache');
    tipi::controller('observers');  //włączenie controllera observatora
    tipi::controller($infosite['typ_name']);  //włączenie controllera danego modułu
}
