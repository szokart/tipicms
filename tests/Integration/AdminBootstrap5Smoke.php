<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

function adminBootstrapExpect(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

/**
 * @return array<string, string>
 */
function adminBootstrapCssTokens(string $css): array
{
    if (!preg_match('/:root\s*\{([^}]+)\}/s', $css, $rootMatch)) {
        return [];
    }

    $tokens = [];
    if (preg_match_all('/(--tipi-[a-z0-9-]+)\s*:\s*([^;]+);/i', $rootMatch[1], $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $tokens[$match[1]] = strtolower(trim($match[2]));
        }
    }

    return $tokens;
}

function adminBootstrapRelativeLuminance(string $hex): float
{
    $hex = ltrim($hex, '#');
    adminBootstrapExpect(strlen($hex) === 6, 'token koloru musi byc 6-znakowym hex: ' . $hex);

    $channels = [
        hexdec(substr($hex, 0, 2)) / 255,
        hexdec(substr($hex, 2, 2)) / 255,
        hexdec(substr($hex, 4, 2)) / 255,
    ];

    $linear = array_map(static function (float $channel): float {
        return $channel <= 0.03928
            ? $channel / 12.92
            : (($channel + 0.055) / 1.055) ** 2.4;
    }, $channels);

    return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
}

function adminBootstrapContrastRatio(string $foreground, string $background): float
{
    $l1 = adminBootstrapRelativeLuminance($foreground);
    $l2 = adminBootstrapRelativeLuminance($background);
    $hi = max($l1, $l2);
    $lo = min($l1, $l2);

    return ($hi + 0.05) / ($lo + 0.05);
}

$bootstrapCss = (string) file_get_contents($root . '/tipiadmin/panel/bootstrap/css/bootstrap.min.css');
$bootstrapJs = (string) file_get_contents($root . '/tipiadmin/panel/bootstrap/js/bootstrap.bundle.min.js');
$bridgeCss = (string) file_get_contents($root . '/tipiadmin/panel/dist/css/admin-bootstrap5.css');
$themeCss = (string) file_get_contents($root . '/tipiadmin/panel/dist/css/tipi-admin-2.9.1.css');
$themeJs = (string) file_get_contents($root . '/tipiadmin/panel/dist/js/tipi-admin-2.9.1.js');
$head = (string) file_get_contents($root . '/tipiadmin/panel/strukture/head.php');
$loginHead = (string) file_get_contents($root . '/tipiadmin/panel/strukture/general/login/head.php');
$footer = (string) file_get_contents($root . '/tipiadmin/panel/strukture/footer.php');
$top = (string) file_get_contents($root . '/tipiadmin/panel/strukture/top.php');
$left = (string) file_get_contents($root . '/tipiadmin/panel/strukture/left.php');
$base = (string) file_get_contents($root . '/tipiadmin/panel/framework/base.php');
$builder = (string) file_get_contents($root . '/tipiadmin/panel/js/content-builder.js');
$builderCss = (string) file_get_contents($root . '/tipiadmin/panel/dist/css/content-builder.css');
$messages = (string) file_get_contents($root . '/sky/core/tipi.php');
$builderPreview = (string) file_get_contents($root . '/tipiadmin/tipi/core/contentbuilder/preview.php');
$builderEditor = (string) file_get_contents($root . '/tipiadmin/panel/strukture/general/contentbuilder/editor.php');
$xform = (string) file_get_contents($root . '/tipiadmin/sky/core/xform.class.php');
$framework = (string) file_get_contents($root . '/tipiadmin/sky/core/framework.class.php');
$loginForm = (string) file_get_contents($root . '/tipiadmin/panel/strukture/general/login/login.php');
$remindForm = (string) file_get_contents($root . '/tipiadmin/panel/strukture/general/login/password.php');
$resetForm = (string) file_get_contents($root . '/tipiadmin/panel/strukture/general/login/reset.php');
$postsIndex = (string) file_get_contents($root . '/tipiadmin/panel/strukture/general/posts/index.php');
$sitesIndex = (string) file_get_contents($root . '/tipiadmin/panel/strukture/general/sites/index.php');
$usersIndex = (string) file_get_contents($root . '/tipiadmin/panel/strukture/general/users/index.php');
$headClass = (string) file_get_contents($root . '/tipiadmin/sky/core/head.class.php');
$postsController = (string) file_get_contents($root . '/tipiadmin/tipi/core/posts/controller.php');
$sitesController = (string) file_get_contents($root . '/tipiadmin/tipi/core/sites/controller.php');
$usersController = (string) file_get_contents($root . '/tipiadmin/tipi/core/users/controller.php');
$dashboardController = (string) file_get_contents($root . '/tipiadmin/tipi/core/dashboard/controller.php');
$settingsController = (string) file_get_contents($root . '/tipiadmin/tipi/core/settings/controller.php');
$dashboardView = (string) file_get_contents($root . '/tipiadmin/panel/strukture/general/dashboard.php');
$settingsView = (string) file_get_contents($root . '/tipiadmin/panel/strukture/general/settings.php');

adminBootstrapExpect(str_contains($bootstrapCss, 'Bootstrap  v5.3.8'), 'panel laduje Bootstrap CSS 5.3.8');
adminBootstrapExpect(str_contains($bootstrapJs, 'Bootstrap v5.3.8'), 'panel laduje Bootstrap bundle 5.3.8');
adminBootstrapExpect(str_contains($head, "getFi('admin-bootstrap5.css'"), 'glowny layout laduje bridge AdminLTE 2');
adminBootstrapExpect(str_contains($loginHead, "getFi('admin-bootstrap5.css'"), 'layout logowania laduje bridge AdminLTE 2');
adminBootstrapExpect(str_contains($head, "getFi('tipi-admin-2.9.1.css'"), 'glowny layout laduje theme 2.9.1');
adminBootstrapExpect(str_contains($loginHead, "getFi('tipi-admin-2.9.1.css'"), 'logowanie laduje theme 2.9.1');
adminBootstrapExpect(str_contains($footer, "getFi('bootstrap.bundle.min.js'"), 'panel uzywa bundle Bootstrap 5');
adminBootstrapExpect(!str_contains($footer, "getFi('bootstrap.min.js'"), 'panel nie laduje Bootstrap 3 JS');
adminBootstrapExpect(str_contains($footer, "getFi('tipi-admin-2.9.1.js'"), 'panel laduje vanilla JS theme 2.9.1');
adminBootstrapExpect(strpos($footer, "bootstrap.bundle.min.js") < strpos($footer, "jQuery-2.1.4.min.js"), 'niezalezny runtime Bootstrap 5 laduje sie przed opcjonalnym jQuery');
adminBootstrapExpect(str_contains($top, 'data-bs-toggle="dropdown"'), 'menu uzytkownika korzysta z API Bootstrap 5');
adminBootstrapExpect(str_contains($top, 'data-admin-sidebar-toggle'), 'topbar uzywa kontraktu vanilla JS dla sidebara');
adminBootstrapExpect(str_contains($left, 'data-admin-submenu-toggle'), 'submenu uzywa kontraktu vanilla JS');
adminBootstrapExpect(str_contains($left, 'aria-current="page"'), 'aktywne linki menu panelu uzywaja aria-current');
adminBootstrapExpect(str_contains($base, 'class="tipi-admin-shell"'), 'layout korzysta z nowego shella 2.9.1');
adminBootstrapExpect(str_contains($base, '<a class="tipi-skip-link" href="#tipi-main-content">'), 'panel ma skip-link do glownej tresci');
adminBootstrapExpect(str_contains($base, '<main id="tipi-main-content"'), 'panel ma semantyczny glowny obszar tresci');
adminBootstrapExpect(!str_contains($head, "getFi('AdminLTE.min.css'"), 'layout nie laduje CSS AdminLTE');
adminBootstrapExpect(!str_contains($footer, "getFi('app.min.js'"), 'layout nie laduje runtime AdminLTE');
adminBootstrapExpect(str_contains($themeJs, "'use strict'"), 'nowy runtime jest vanilla JS');
adminBootstrapExpect(str_contains($themeCss, '@media (min-width: 992px)'), 'theme ma mobile-first breakpoint desktopowy');
adminBootstrapExpect(str_contains($builder, "columnNode.className = 'col-'"), 'builder panelu generuje siatke Bootstrap 5');
adminBootstrapExpect(str_contains($builder, "xs: 'Telefon <576'"), 'builder opisuje mobilny breakpoint szerokosci kolumn');
adminBootstrapExpect(str_contains($builder, "return remainingRowWidth(row, 'md') > 0;"), 'mobilne zawijanie nie blokuje dodawania kolumn desktopowych');
adminBootstrapExpect(!str_contains($builder, 'option.disabled = optionWidth > maxWidth'), 'builder pozwala ustawic 12/12 dla wielu kolumn mobilnych');
adminBootstrapExpect(str_contains($builderEditor, 'data-media-confirm disabled'), 'biblioteka mediow ma przycisk potwierdzenia wyboru');
adminBootstrapExpect(str_contains($builderEditor, 'aria-labelledby="tipi-media-dialog-title"'), 'dialog mediow ma aria-labelledby');
adminBootstrapExpect(str_contains($builderEditor, 'for="tipi-media-search"'), 'dialog mediow ma etykiete wyszukiwania');
adminBootstrapExpect(str_contains($builderEditor, 'role="alert" data-media-error'), 'blad biblioteki mediow ma role alert');
adminBootstrapExpect(str_contains($builder, 'selectMediaCandidate'), 'biblioteka mediow rozdziela zaznaczenie od zatwierdzenia');
adminBootstrapExpect(str_contains($builder, 'selectImage(mediaState.selectedUrl)'), 'biblioteka stosuje zatwierdzone zdjecie');
adminBootstrapExpect(str_contains($builder, 'function trapMediaFocus'), 'dialog mediow ma focus trap');
adminBootstrapExpect(str_contains($builder, 'function keepMediaFocus'), 'dialog mediow pilnuje fokusu w panelu');
adminBootstrapExpect(str_contains($builder, 'function closeMedia(restoreFocus)'), 'dialog mediow przywraca fokus po zamknieciu');
adminBootstrapExpect(str_contains($builder, "event.key === 'Escape'"), 'dialog mediow zamyka sie klawiszem Escape');
adminBootstrapExpect(str_contains($builder, 'function createDragHandle'), 'builder ma wspolny uchwyt drag and drop');
adminBootstrapExpect(str_contains($builder, "'data-move-block': 'up'"), 'bloki maja klawiaturowa alternative W gore');
adminBootstrapExpect(str_contains($builder, "'data-move-row': 'up'"), 'wiersze maja klawiaturowa alternative W gore');
adminBootstrapExpect(str_contains($builder, "'data-move-column': 'left'"), 'kolumny maja klawiaturowa alternative W lewo');
adminBootstrapExpect(str_contains($builder, 'Alternatywa klawiaturowa'), 'uchwyty drag informuja o alternative klawiaturowej');
adminBootstrapExpect(str_contains($builder, 'data-image-decorative'), 'edytor obrazu ma checkbox dekoracyjny');
adminBootstrapExpect(str_contains($builder, 'function collectAccessibilityIssues'), 'builder zbiera issues dostepnosci przed publikacja');
adminBootstrapExpect(str_contains($builder, 'heading.level_skip'), 'builder wykrywa przeskok poziomu naglowka');
adminBootstrapExpect(str_contains($builder, 'heading.missing_h2'), 'builder wykrywa brak H2 na poczatku tresci');
adminBootstrapExpect(str_contains($builder, 'button.generic_label'), 'builder wykrywa ogolna etykiete przycisku');
adminBootstrapExpect(str_contains($builder, 'link.generic_text'), 'builder wykrywa ogolny tekst linku HTML');
adminBootstrapExpect(str_contains($builder, 'section.contrast_low'), 'builder wykrywa niski kontrast tla sekcji');
adminBootstrapExpect(str_contains($builder, 'layout.mobile_order'), 'builder wykrywa zmiane kolejnosci kolumn mobilnych');
adminBootstrapExpect(str_contains($builder, 'layout.content_hidden'), 'builder wykrywa ukrywanie tresci per breakpoint');
adminBootstrapExpect(str_contains($builder, 'embed.captions_or_transcript_missing'), 'builder wykrywa brak napisow lub transkrypcji wideo');
adminBootstrapExpect(str_contains($builder, 'download.metadata_missing'), 'builder wykrywa brak metadanych dokumentu');
adminBootstrapExpect(str_contains($builder, 'link.download_undescribed'), 'builder wykrywa link do pobrania w HTML');
adminBootstrapExpect(str_contains($builder, '+ Dokument'), 'builder ma blok dokumentu do pobrania');
adminBootstrapExpect(str_contains($builder, 'Podaj format, rozmiar i język'), 'edytor dokumentu ma pomoc metadanych');
adminBootstrapExpect(str_contains($builder, 'data-embed-transcript'), 'edytor wideo ma pole transkrypcji');
adminBootstrapExpect(str_contains($builder, 'kontrastem co najmniej 4,5:1'), 'edytor tla sekcji ma pomoc kontrastu');
adminBootstrapExpect(str_contains($builder, 'nie tracisz istotnej informacji'), 'edytor widocznosci ma pomoc dostepnosci');
adminBootstrapExpect(str_contains($builder, 'nie kolejność w kodzie'), 'edytor mobile_order ma pomoc dostepnosci');
adminBootstrapExpect(str_contains($builder, 'Unikaj ogólnych etykiet typu'), 'edytor przycisku ma pomoc etykiety');
adminBootstrapExpect(str_contains($builder, 'Opublikować mimo ostrzeżeń dostępności?'), 'ostrzezenia a11y wymagaja potwierdzenia publikacji');
adminBootstrapExpect(str_contains($builder, 'H1 to tytuł strony. Zaczynaj od H2'), 'edytor naglowka ma pomoc hierarchii');
adminBootstrapExpect(str_contains($builder, 'Obraz wymaga tekstu alternatywnego albo oznaczenia jako dekoracyjny.'), 'komunikat braku alt jest obecny w edytorze');
adminBootstrapExpect(str_contains($builderEditor, 'data-accessibility-report'), 'edytor ma kontener raportu dostepnosci');
adminBootstrapExpect(str_contains($builder, 'function renderAccessibilityReport'), 'builder renderuje raport dostepnosci');
adminBootstrapExpect(str_contains($builder, 'Brak błędów i ostrzeżeń dostępności w aktualnym układzie.'), 'builder komunikuje brak issue dostepnosci');
adminBootstrapExpect(str_contains($builderCss, '.tipi-builder-accessibility-report'), 'builder CSS styluje raport dostepnosci');
adminBootstrapExpect(str_contains($builderCss, '.tipi-media-item.is-selected'), 'wybrane zdjecie jest widocznie zaznaczone');
adminBootstrapExpect(str_contains($xform, 'data-bs-toggle="modal"'), 'przycisk usuwania korzysta z API Bootstrap 5');
adminBootstrapExpect(str_contains($xform, 'data-bs-dismiss="modal"'), 'modal usuwania zamyka sie przez API Bootstrap 5');
adminBootstrapExpect(!str_contains($xform, 'data-toggle="modal"'), 'przycisk usuwania nie uzywa API Bootstrap 3');
adminBootstrapExpect(str_contains($xform, 'aria-labelledby="removeBoxTitle'), 'modal usuwania ma aria-labelledby');
adminBootstrapExpect(str_contains($xform, 'aria-modal="true"'), 'modal usuwania ma aria-modal');
adminBootstrapExpect(str_contains($xform, 'aria-label="Usuń '), 'przycisk usuwania ma dostepna nazwe');
adminBootstrapExpect(str_contains($xform, 'scope="col"'), 'naglowki tabel panelu maja scope=col');
adminBootstrapExpect(str_contains($xform, 'function tabCaption'), 'xform udostepnia caption tabeli');
adminBootstrapExpect(str_contains($xform, 'visually-hidden'), 'caption tabeli jest ukryty wizualnie');
adminBootstrapExpect(str_contains($xform, 'aria-describedby="'), 'pola formularza moga miec aria-describedby');
adminBootstrapExpect(str_contains($xform, 'id="Help'), 'pomoc pola formularza ma id Help');
adminBootstrapExpect(str_contains($xform, 'id="Error'), 'blad pola formularza ma id Error');
adminBootstrapExpect(str_contains($xform, 'aria-invalid="true"'), 'bledne pole formularza ma aria-invalid');
adminBootstrapExpect(str_contains($xform, "Tipi::fieldError"), 'xform podpina bledy pol z Tipi::fieldError');
adminBootstrapExpect(str_contains($xform, "Tipi::hasPostedValue"), 'xform podpina wartosci pol z Tipi::hasPostedValue');
adminBootstrapExpect(str_contains($xform, "Tipi::postedValue"), 'xform odtwarza wartosci pol z Tipi::postedValue');
adminBootstrapExpect(str_contains($messages, 'function fieldError'), 'Tipi udostepnia fieldError dla pol formularza');
adminBootstrapExpect(str_contains($messages, 'function fieldErrors'), 'Tipi udostepnia fieldErrors dla mapy bledow');
adminBootstrapExpect(str_contains($messages, 'function stashFormInput'), 'Tipi udostepnia stashFormInput dla POST po bledzie');
adminBootstrapExpect(str_contains($messages, 'function stashFormInputOnErrorRedirect'), 'Tipi zapisuje POST przy redirectcie z bledami');
adminBootstrapExpect(str_contains($messages, 'function hasPostedValue'), 'Tipi udostepnia hasPostedValue');
adminBootstrapExpect(str_contains($messages, 'function postedValue'), 'Tipi udostepnia postedValue');
adminBootstrapExpect(str_contains($messages, 'tipi_form_input'), 'Tipi trzyma wartosci formularza w sesji tipi_form_input');
adminBootstrapExpect(str_contains($messages, 'tipi-form-error-summary'), 'echoMsg renderuje podsumowanie bledow formularza');
adminBootstrapExpect(str_contains($messages, "'#Input'"), 'podsumowanie bledow linkuje do pol Input{name}');
adminBootstrapExpect(str_contains($messages, 'function collectFieldErrors'), 'echoMsg paruje MSG_ERROR z nazwami pol MSG_FIELD_ERROR');
adminBootstrapExpect(str_contains($messages, 'function filterFieldNameEntries'), 'nazwy pol nie sa renderowane jako ostrzezenia');
adminBootstrapExpect(str_contains($framework, 'stashFormInputOnErrorRedirect'), 'Redirect panelu zapisuje POST przy bledach formularza');
adminBootstrapExpect(str_contains($xform, "actionLabelForIcon"), 'przyciski ikonowe maja mape dostepnych nazw');
adminBootstrapExpect(str_contains($xform, "'fa-edit' => 'Edytuj'"), 'przycisk edycji ma domyslna nazwe Edytuj');
adminBootstrapExpect(str_contains($xform, 'aria-hidden="true"'), 'ikony przyciskow akcji sa dekoracyjne');
adminBootstrapExpect(str_contains($postsIndex, "tabCaption('Lista artykułów')"), 'lista artykulow ma caption');
adminBootstrapExpect(str_contains($sitesIndex, "tabCaption('Lista stron')"), 'lista stron ma caption');
adminBootstrapExpect(str_contains($usersIndex, "tabCaption('Lista użytkowników')"), 'lista uzytkownikow ma caption');
adminBootstrapExpect(str_contains($headClass, " — TIPI admin"), 'tytul strony panelu ma wspolny sufiks TIPI admin');
adminBootstrapExpect(str_contains($headClass, 'htmlspecialchars($this->title, ENT_QUOTES, \'UTF-8\')'), 'tytul strony panelu jest escapowany');
adminBootstrapExpect(str_contains($postsController, "\$infosite['name_site'] = 'Artykuły'"), 'kontroler artykulow ustawia tytul listy');
adminBootstrapExpect(str_contains($sitesController, "\$infosite['name_site'] = 'Strony'"), 'kontroler stron ustawia tytul listy');
adminBootstrapExpect(str_contains($usersController, "\$infosite['name_site'] = 'Użytkownicy'"), 'kontroler uzytkownikow ustawia tytul listy');
adminBootstrapExpect(str_contains($dashboardController, "\$infosite['name_site'] = 'Dashboard'"), 'kontroler dashboardu ustawia tytul strony');
adminBootstrapExpect(str_contains($settingsController, "\$infosite['name_site'] = 'Ustawienia'"), 'kontroler ustawien ustawia tytul strony');
adminBootstrapExpect(str_contains($postsIndex, '<section class="content-header">'), 'lista artykulow ma content-header');
adminBootstrapExpect(str_contains($postsIndex, '<h1>Artykuły</h1>'), 'lista artykulow ma h1');
adminBootstrapExpect(str_contains($sitesIndex, '<h1>Strony</h1>'), 'lista stron ma h1');
adminBootstrapExpect(str_contains($usersIndex, '<h1>Użytkownicy</h1>'), 'lista uzytkownikow ma h1');
adminBootstrapExpect(str_contains($dashboardView, '<section class="content-header">'), 'dashboard ma content-header');
adminBootstrapExpect(str_contains($dashboardView, 'Dashboard'), 'dashboard ma naglowek Dashboard');
adminBootstrapExpect(str_contains($settingsView, '<h1>Ustawienia</h1>'), 'ustawienia maja h1');
adminBootstrapExpect(str_contains($top, 'aria-label="Menu użytkownika:'), 'menu uzytkownika ma dostepna nazwe');
adminBootstrapExpect(str_contains($top, 'role="combobox"'), 'wyszukiwarka panelu ma role combobox');
adminBootstrapExpect(str_contains($top, 'aria-controls="tipi-panel-search-listbox"'), 'wyszukiwarka panelu wskazuje listbox');
adminBootstrapExpect(str_contains($top, 'aria-autocomplete="list"'), 'wyszukiwarka panelu ma aria-autocomplete');
adminBootstrapExpect(str_contains($top, 'role="listbox"'), 'wyniki wyszukiwania panelu maja role listbox');
adminBootstrapExpect(str_contains($top, 'data-admin-search-status'), 'wyszukiwarka panelu ma status live');
adminBootstrapExpect(str_contains($themeJs, "setAttribute('role', 'option')"), 'wyniki wyszukiwania panelu maja role option');
adminBootstrapExpect(str_contains($themeJs, 'aria-activedescendant'), 'wyszukiwarka panelu uzywa aria-activedescendant');
adminBootstrapExpect(str_contains($themeJs, "event.key === 'ArrowDown'"), 'wyszukiwarka panelu obsluguje ArrowDown');
adminBootstrapExpect(str_contains($themeJs, "event.key === 'ArrowUp'"), 'wyszukiwarka panelu obsluguje ArrowUp');
adminBootstrapExpect(str_contains($themeJs, 'event.metaKey'), 'skrot wyszukiwania dziala tez z Meta');
adminBootstrapExpect(str_contains($themeCss, '.tipi-panel-search {'), 'theme definiuje wyszukiwarke panelu');
adminBootstrapExpect(!preg_match('/\.tipi-panel-search\s*\{\s*[^}]*display:\s*none/s', $themeCss), 'wyszukiwarka panelu nie jest ukryta na waskim viewporcie');
adminBootstrapExpect(str_contains($themeCss, 'a.is-active'), 'aktywna opcja wyszukiwania ma widoczny styl');
adminBootstrapExpect(str_contains($themeCss, 'html { min-width: 320px;'), 'theme deklaruje podloge reflow 320 CSS px');
adminBootstrapExpect(str_contains($themeCss, 'forced-colors: active'), 'theme obsluguje forced-colors');
adminBootstrapExpect(str_contains($themeCss, '--tipi-focus-color'), 'theme ma token koloru fokusu');
adminBootstrapExpect(str_contains($themeCss, '--tipi-focus-width'), 'theme ma token szerokosci fokusu');
adminBootstrapExpect(str_contains($themeCss, 'prefers-reduced-motion: reduce'), 'theme obsluguje prefers-reduced-motion');
adminBootstrapExpect(str_contains($themeCss, 'flex-wrap: wrap'), 'topbar moze zawijac sie na waskim viewporcie');
adminBootstrapExpect(str_contains($postsIndex, 'box-body table-responsive'), 'lista artykulow owija tabele w table-responsive');
adminBootstrapExpect(str_contains($sitesIndex, 'box-body table-responsive'), 'lista stron owija tabele w table-responsive');
adminBootstrapExpect(str_contains($usersIndex, 'box-body table-responsive'), 'lista uzytkownikow owija tabele w table-responsive');

$themeTokens = adminBootstrapCssTokens($themeCss);
foreach ([
    '--tipi-text',
    '--tipi-muted',
    '--tipi-bg',
    '--tipi-surface',
    '--tipi-border-strong',
    '--tipi-blue-700',
    '--tipi-success',
    '--tipi-warning',
    '--tipi-danger',
    '--tipi-warning-accent',
] as $tokenName) {
    adminBootstrapExpect(isset($themeTokens[$tokenName]), 'theme definiuje token ' . $tokenName);
}

adminBootstrapExpect(
    adminBootstrapContrastRatio($themeTokens['--tipi-text'], $themeTokens['--tipi-surface']) >= 4.5,
    'kontrast tekstu względem surface >= 4.5:1'
);
adminBootstrapExpect(
    adminBootstrapContrastRatio($themeTokens['--tipi-text'], $themeTokens['--tipi-bg']) >= 4.5,
    'kontrast tekstu względem bg >= 4.5:1'
);
adminBootstrapExpect(
    adminBootstrapContrastRatio($themeTokens['--tipi-muted'], $themeTokens['--tipi-surface']) >= 4.5,
    'kontrast muted względem surface >= 4.5:1'
);
adminBootstrapExpect(
    adminBootstrapContrastRatio($themeTokens['--tipi-border-strong'], $themeTokens['--tipi-surface']) >= 3.0,
    'kontrast granicy kontrolek względem surface >= 3:1'
);
adminBootstrapExpect(
    adminBootstrapContrastRatio('#ffffff', $themeTokens['--tipi-blue-700']) >= 4.5,
    'kontrast bialego tekstu na primary >= 4.5:1'
);
adminBootstrapExpect(
    adminBootstrapContrastRatio($themeTokens['--tipi-success'], $themeTokens['--tipi-surface']) >= 4.5,
    'kontrast success jako tekst >= 4.5:1'
);
adminBootstrapExpect(
    adminBootstrapContrastRatio($themeTokens['--tipi-warning'], $themeTokens['--tipi-surface']) >= 4.5,
    'kontrast warning jako tekst >= 4.5:1'
);
adminBootstrapExpect(
    adminBootstrapContrastRatio($themeTokens['--tipi-danger'], $themeTokens['--tipi-surface']) >= 4.5,
    'kontrast danger jako tekst >= 4.5:1'
);
adminBootstrapExpect(
    adminBootstrapContrastRatio($themeTokens['--tipi-warning-accent'], $themeTokens['--tipi-surface']) >= 3.0,
    'kontrast warning accent (nietekstowy) >= 3:1'
);
adminBootstrapExpect(str_contains($loginHead, '$loginPageTitle'), 'logowanie ma dynamiczny tytul strony');
adminBootstrapExpect(str_contains($loginForm, 'tipi-skip-link'), 'logowanie ma skip-link');
adminBootstrapExpect(str_contains($loginForm, 'for="tipi-login-email"'), 'logowanie ma etykiete e-mail');
adminBootstrapExpect(str_contains($loginForm, 'for="tipi-login-password"'), 'logowanie ma etykiete hasla');
adminBootstrapExpect(str_contains($loginForm, 'autocomplete="username"'), 'logowanie ustawia autocomplete username');
adminBootstrapExpect(str_contains($loginForm, 'autocomplete="current-password"'), 'logowanie ustawia autocomplete current-password');
adminBootstrapExpect(str_contains($loginForm, 'Tipi::echoMsg()'), 'logowanie pokazuje komunikaty sesji');
adminBootstrapExpect(!str_contains($loginForm, 'print_r($msg)'), 'logowanie nie uzywa print_r do komunikatow');
adminBootstrapExpect(str_contains($remindForm, 'tipi-skip-link'), 'przypomnienie hasla ma skip-link');
adminBootstrapExpect(str_contains($remindForm, 'for="tipi-remind-email"'), 'przypomnienie hasla ma etykiete e-mail');
adminBootstrapExpect(str_contains($remindForm, 'aria-describedby="tipi-remind-email-help"'), 'przypomnienie hasla ma aria-describedby');
adminBootstrapExpect(str_contains($remindForm, 'autocomplete="email"'), 'przypomnienie hasla ustawia autocomplete email');
adminBootstrapExpect(str_contains($remindForm, 'Tipi::echoMsg()'), 'przypomnienie hasla pokazuje komunikaty sesji');
adminBootstrapExpect(str_contains($resetForm, 'tipi-skip-link'), 'reset hasla ma skip-link');
adminBootstrapExpect(str_contains($resetForm, 'for="tipi-reset-password"'), 'reset hasla ma etykiete nowego hasla');
adminBootstrapExpect(str_contains($resetForm, 'autocomplete="new-password"'), 'reset hasla ustawia autocomplete new-password');
adminBootstrapExpect(str_contains($resetForm, 'aria-describedby="tipi-reset-password-help"'), 'reset hasla opisuje wymagania hasla');
adminBootstrapExpect(str_contains($resetForm, 'role="alert"'), 'reset hasla oznacza blad tokenu jako alert');
adminBootstrapExpect(str_contains($messages, 'btn-close'), 'alerty panelu maja przycisk zamkniecia Bootstrap 5');
adminBootstrapExpect(str_contains($messages, 'data-bs-dismiss="alert"'), 'alerty panelu uzywaja API Bootstrap 5');
adminBootstrapExpect(str_contains($messages, "'role' => 'alert'"), 'bledy panelu sa komunikowane jako alert');
adminBootstrapExpect(str_contains($messages, "'role' => 'status'"), 'statusy panelu sa komunikowane jako status');
adminBootstrapExpect(str_contains($messages, 'aria-live="\' . $live . \'"'), 'alerty panelu maja aria-live zaleznie od typu');
adminBootstrapExpect(str_contains($messages, 'aria-hidden="true"'), 'ikony alertow panelu sa dekoracyjne');
adminBootstrapExpect(!str_contains($messages, 'class="close" data-dismiss="alert"'), 'alerty panelu nie uzywaja przycisku Bootstrap 3');
adminBootstrapExpect(str_contains($builderPreview, 'panel/bootstrap/css/bootstrap.min.css'), 'podglad buildera laduje Bootstrap 5 panelu');
adminBootstrapExpect(str_contains($builderPreview, "'/assets/css/bootstrap.min.css'"), 'podglad buildera zachowuje profil Bootstrap 3');
adminBootstrapExpect(str_contains($builderPreview, "['style.css', 'main.css', 'responsive.css', 'theme.css']"), 'podglad buildera laduje aktywne style motywu');
adminBootstrapExpect(str_contains($builderEditor, 'name="renderer_profile" value="bootstrap_5"'), 'edytor wymusza profil Bootstrap 5');
adminBootstrapExpect(str_contains($builderEditor, 'data-renderer-profile'), 'edytor przekazuje profil renderera do podgladu');
adminBootstrapExpect(str_contains($builderEditor, "filemtime(\$contentBuilderJsPath)"), 'builder wersjonuje skrypt po zmianie pliku');
adminBootstrapExpect(str_contains($builderEditor, "filemtime(\$contentBuilderCssPath)"), 'builder wersjonuje style po zmianie pliku');
adminBootstrapExpect(str_contains($builderEditor, 'data-builder-unlock-mobile-widths'), 'edytor ma zabezpieczenie dla starszego skryptu buildera');
foreach (['xs', 'sm', 'md'] as $mobileBreakpoint) {
    adminBootstrapExpect(
        str_contains($builderEditor, 'data-breakpoint="' . $mobileBreakpoint . '"] option[value="12"]'),
        'opcja 12/12 jest zawsze aktywna dla ' . $mobileBreakpoint
    );
}

foreach (['.btn-default', '.btn-xs', '.form-group', '.input-group-btn', '.glyphicon-envelope'] as $selector) {
    adminBootstrapExpect(str_contains($bridgeCss, $selector), 'bridge definiuje kompatybilnosc ' . $selector);
}

foreach (['bootstrap.js', 'bootstrap.min.js', 'npm.js'] as $legacyFile) {
    adminBootstrapExpect(!is_file($root . '/tipiadmin/panel/bootstrap/js/' . $legacyFile), 'usunieto Bootstrap 3 asset ' . $legacyFile);
}

echo "TIPIadmin Bootstrap 5 smoke OK\n";
