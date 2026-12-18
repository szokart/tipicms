<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

function vanillaThemeExpect(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$head = (string) file_get_contents($root . '/design/tipi/strukture/head.php');
$footer = (string) file_get_contents($root . '/design/tipi/strukture/footer.php');
$error = (string) file_get_contents($root . '/design/tipi/strukture/general/error.php');
$runtime = (string) file_get_contents($root . '/design/tipi/js/main.js');
$galleryCss = (string) file_get_contents($root . '/design/tipi/css/lightbox.css');
$bootstrapCss = (string) file_get_contents($root . '/design/tipi/css/bootstrap.min.css');
$themeCss = (string) file_get_contents($root . '/design/tipi/css/theme.css');
$layout = (string) file_get_contents($root . '/design/tipi/framework/col1.php');
$home = (string) file_get_contents($root . '/design/tipi/strukture/general/strona-glowna.php');
$database = (string) file_get_contents($root . '/design/tipi/strukture/general/baza-danych.php');
$documentation = (string) file_get_contents($root . '/design/tipi/strukture/general/dokumentacja.php');
$userDocs = (string) file_get_contents($root . '/design/tipi/strukture/general/dla-uzytkownika.php');
$developerDocs = (string) file_get_contents($root . '/design/tipi/strukture/general/dla-dewelopera.php');
$roadmap = (string) file_get_contents($root . '/design/tipi/strukture/general/roadmap.php');
$versionHistory = (string) file_get_contents($root . '/design/tipi/strukture/general/historia-wersji.php');
$activeTemplates = $head . $footer . $error;

foreach (["getJs('jquery.js')", "getJs('bootstrap.min.js')", "getJs('lightbox.min.js')", 'jquery.collagePlus', 'jquery.removeWhitespace'] as $legacyAsset) {
    vanillaThemeExpect(!str_contains($activeTemplates, $legacyAsset), 'aktywny theme nie laduje ' . $legacyAsset);
}

foreach (['jQuery(', '$(', '$.ajax'] as $jqueryApi) {
    vanillaThemeExpect(!str_contains($runtime, $jqueryApi), 'main.js nie korzysta z ' . $jqueryApi);
}

foreach (['initNavigation', 'initContactForm', 'initGallery', 'fetch(', 'showModal', 'IntersectionObserver'] as $feature) {
    vanillaThemeExpect(str_contains($runtime, $feature), 'runtime vanilla zawiera ' . $feature);
}

vanillaThemeExpect(str_contains($runtime, "replacement.querySelector('#contact-form')"), 'AJAX kontaktu nie podmienia karty bez formularza');

vanillaThemeExpect(str_contains($footer, 'data-cookie-dismiss="eucookie-contener"'), 'baner cookie nie wymaga inline JS');
vanillaThemeExpect(str_contains($galleryCss, '.tipi-lightbox::backdrop'), 'galeria ma styl natywnego dialogu');

$themeSources = '';
$themeFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/design/tipi'));
foreach ($themeFiles as $themeFile) {
    if ($themeFile->isFile() && $themeFile->getExtension() === 'php') {
        $themeSources .= (string) file_get_contents($themeFile->getPathname());
    }
}

vanillaThemeExpect(str_contains($bootstrapCss, 'Bootstrap  v5.3.8'), 'systemowy theme korzysta z Bootstrap 5.3.8');
foreach (['col-xs-', 'col-sm-offset-', 'img-responsive', 'form-group', 'navbar-inverse', 'class="navbar-toggle ', 'navbar-right', 'data-toggle=', 'data-target='] as $bootstrap3Marker) {
    vanillaThemeExpect(!str_contains($themeSources, $bootstrap3Marker), 'markup systemowego theme nie zawiera Bootstrap 3: ' . $bootstrap3Marker);
}
foreach (['navbar-expand-lg', 'data-bs-toggle="collapse"', 'offset-sm-1', 'img-fluid'] as $bootstrap5Marker) {
    vanillaThemeExpect(str_contains($themeSources, $bootstrap5Marker), 'markup systemowego theme zawiera Bootstrap 5: ' . $bootstrap5Marker);
}
vanillaThemeExpect(str_contains($runtime, "classList.toggle('show'"), 'nawigacja vanilla obsluguje stan collapse Bootstrap 5');
vanillaThemeExpect(str_contains($themeCss, '.navbar-nav li.open > ul.dropdown-menu'), 'mobilne podmenu ma jawny styl bez Bootstrap JS');
vanillaThemeExpect(str_contains($themeSources, 'container-fluid tipi-header-container'), 'naglowek wykorzystuje pelna szerokosc dla menu wyrownanego do prawej');
vanillaThemeExpect(str_contains($themeCss, 'color: #fff !important;'), 'aktywna nawigacja dokumentacji zachowuje kontrast tekstu');

vanillaThemeExpect(!str_contains($layout, 'text-justify'), 'glowny layout nie wymusza justowania calej strony');
vanillaThemeExpect(!str_contains($layout, 'wow fadeInUp'), 'glowny layout nie ukrywa calej strony animacja startowa');
vanillaThemeExpect(str_contains($home, 'class="tipi-home-page"'), 'homepage ma pelnoszerokosciowy kontener');
vanillaThemeExpect(substr_count($home, 'single-features row') === 3, 'sekcje funkcji homepage korzystaja z siatki Bootstrap 5');
vanillaThemeExpect(!str_contains($home, 'style="'), 'homepage nie ma doraznych stylow inline');
vanillaThemeExpect(str_contains($themeCss, '.tipi-home-features .single-features {'), 'theme definiuje layout sekcji funkcji homepage');

foreach ([$database, $documentation, $userDocs, $developerDocs, $roadmap, $versionHistory] as $documentationPage) {
    vanillaThemeExpect(str_contains($documentationPage, 'tipi-doc-hero'), 'strona dokumentacji ma wspolny hero');
    vanillaThemeExpect(str_contains($documentationPage, 'tipi-doc-nav'), 'strona dokumentacji ma wspolna nawigacje');
    vanillaThemeExpect(str_contains($documentationPage, 'tipi-doc-sidebar'), 'strona dokumentacji ma responsywny sidebar');
    vanillaThemeExpect(!str_contains($documentationPage, 'container tipi-doc-page'), 'strona dokumentacji nie zagniezdza kontenera Bootstrap');
}

vanillaThemeExpect(str_contains($documentation, '/dokumentacja/dla-uzytkownika'), 'landing dokumentacji linkuje instrukcje uzytkownika');
vanillaThemeExpect(str_contains($developerDocs, 'general/dla-dewelopera.php'), 'dokumentacja developera opisuje mapping typu other');
vanillaThemeExpect(strpos($roadmap, 'id="wersja-3-1-0"') < strpos($roadmap, 'id="wersja-3-0-0"'), 'roadmap pokazuje 3.1.0 przed 3.0.0');
vanillaThemeExpect(strpos($roadmap, 'id="wersja-3-0-0"') < strpos($roadmap, 'id="wersja-2-9-2"'), 'roadmap pokazuje 3.0.0 przed 2.9.2');
vanillaThemeExpect(strpos($roadmap, 'id="wersja-2-9-2"') < strpos($roadmap, 'id="wersja-2-8-0"'), 'roadmap pokazuje 2.9.2 przed 2.8.0');
vanillaThemeExpect(strpos($roadmap, 'id="wersja-2-8-0"') < strpos($roadmap, 'id="wersja-2-7-0"'), 'roadmap pokazuje wersje od najnowszej');
vanillaThemeExpect(str_contains($versionHistory, 'id="wersja-3-1-0"'), 'historia wersji zawiera aktualna wersje 3.1.0');

echo "design/tipi Bootstrap 5 + vanilla JS smoke OK\n";
