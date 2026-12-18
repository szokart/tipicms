#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * CI / wcag32: statyczna bramka regresji dostępności TIPICMS 3.2.0.
 * Wykrywa antywzorce w ścieżkach objętych kontraktem Accessible Foundation.
 */

$root = dirname(__DIR__, 2);

/** @var list<string> */
$violations = [];

function wcagRegressionFail(string $message): void
{
    global $violations;
    $violations[] = $message;
}

function wcagRegressionRead(string $root, string $relativePath): string
{
    $path = $root . '/' . ltrim($relativePath, '/');
    if (!is_file($path)) {
        wcagRegressionFail('Brak wymaganego pliku kontraktu: ' . $relativePath);

        return '';
    }

    $contents = file_get_contents($path);
    if ($contents === false) {
        wcagRegressionFail('Nie mozna odczytac pliku: ' . $relativePath);

        return '';
    }

    return $contents;
}

function wcagRegressionExpectContains(string $relativePath, string $needle, string $label): void
{
    global $root;
    $source = wcagRegressionRead($root, $relativePath);
    if ($source === '') {
        return;
    }

    if (!str_contains($source, $needle)) {
        wcagRegressionFail($relativePath . ': brak wymaganego wzorca — ' . $label);
    }
}

function wcagRegressionExpectNotContains(string $relativePath, string $needle, string $label): void
{
    global $root;
    $source = wcagRegressionRead($root, $relativePath);
    if ($source === '') {
        return;
    }

    if (str_contains($source, $needle)) {
        wcagRegressionFail($relativePath . ': wykryto antywzorzec — ' . $label);
    }
}

function wcagRegressionCssFocusContract(string $relativePath): void
{
    global $root;
    $source = wcagRegressionRead($root, $relativePath);
    if ($source === '') {
        return;
    }

    if (preg_match('/outline\s*:\s*none/i', $source) && !str_contains($source, ':focus-visible')) {
        wcagRegressionFail(
            $relativePath . ': plik ma outline:none bez wzorca :focus-visible (A11Y-011)'
        );
    }
}

function wcagRegressionExpectOrder(string $relativePath, string $before, string $after, string $label): void
{
    global $root;
    $source = wcagRegressionRead($root, $relativePath);
    if ($source === '') {
        return;
    }

    $beforePosition = strpos($source, $before);
    $afterPosition = strpos($source, $after);
    if ($beforePosition === false || $afterPosition === false || $beforePosition > $afterPosition) {
        wcagRegressionFail($relativePath . ': nieprawidlowa kolejnosc wzorcow — ' . $label);
    }
}

foreach ([
    'design/tipi/framework/base.php',
    'design/tipi/framework/col1.php',
    'design/tipi/framework/col2-l.php',
    'design/tipi/framework/col2-r.php',
    'design/tipi/framework/col3.php',
] as $frameworkFile) {
    wcagRegressionExpectContains($frameworkFile, '<a class="tipi-skip-link" href="#main">', 'skip-link');
    wcagRegressionExpectContains($frameworkFile, '<main id="main"', 'landmark main');
}

wcagRegressionExpectContains(
    'tipiadmin/panel/framework/base.php',
    '<a class="tipi-skip-link" href="#tipi-main-content">',
    'skip-link panelu'
);
wcagRegressionExpectContains(
    'tipiadmin/panel/framework/base.php',
    '<main id="tipi-main-content"',
    'main panelu'
);

wcagRegressionCssFocusContract('design/tipi/css/theme.css');
wcagRegressionCssFocusContract('tipiadmin/panel/dist/css/tipi-admin-2.9.1.css');

wcagRegressionExpectContains('design/tipi/css/theme.css', ':focus-visible', 'styl fokusu focus-visible');
wcagRegressionExpectContains('design/tipi/css/theme.css', 'forced-colors: active', 'obsługa forced-colors');
wcagRegressionExpectContains('design/tipi/css/theme.css', 'prefers-reduced-motion: reduce', 'prefers-reduced-motion');
wcagRegressionExpectContains('design/tipi/css/theme.css', '.tipi-skip-link', 'komponent skip-link');
wcagRegressionExpectContains('design/tipi/css/theme.css', '.tipi-button', 'komponent przycisku');
wcagRegressionExpectContains('design/tipi/css/theme.css', '.tipi-alert', 'komponent alertu');
wcagRegressionExpectContains('design/tipi/css/theme.css', '.tipi-field', 'komponent pola formularza');
wcagRegressionExpectContains('design/tipi/css/theme.css', '.tipi-visually-hidden', 'tekst wizualnie ukryty');
wcagRegressionExpectContains('design/tipi/css/theme.css', '.btn-common:focus-visible', 'fokus CTA nad legacy outline:none');
wcagRegressionExpectContains('design/tipi/css/theme.css', 'scroll-padding-top', 'scroll-padding frontu');
wcagRegressionExpectContains('design/tipi/css/main.css', 'a:focus:not(:focus-visible)', 'legacy outline:none tylko bez klawiatury');
wcagRegressionExpectContains('design/tipi/js/main.js', 'lastTrigger', 'lightbox zapamietuje trigger');
wcagRegressionExpectContains('design/tipi/js/main.js', 'restoreFocus', 'lightbox przywraca fokus');
wcagRegressionExpectContains('src/Tipi/Accessibility/AlertHtml.php', 'role="\' . $role . \'"', 'wspolny helper alert/status');
wcagRegressionExpectContains('tipi/core/contact/contact.class.php', 'Tipi\\Accessibility\\AlertHtml', 'contact uzywa AlertHtml');
wcagRegressionExpectContains('tipi/core/gallery/gallery.class.php', 'aria-label="Powiększ:', 'galeria ma dostepne nazwy lightbox');
wcagRegressionExpectContains('tipi/core/text/text.class.php', 'data-lightbox=', 'legacy galeria bez prettyPhoto');
wcagRegressionExpectNotContains('tipi/core/text/text.class.php', 'prettyPhoto', 'brak prettyPhoto w text gallery');
wcagRegressionExpectContains(
    'tipiadmin/panel/dist/css/tipi-admin-2.9.1.css',
    'scroll-padding-top: var(--tipi-topbar-height)',
    'panel scroll-padding pod sticky topbar'
);
wcagRegressionExpectContains('tipiadmin/panel/dist/css/tipi-admin-2.9.1.css', ':focus-visible', 'styl fokusu panelu');
wcagRegressionExpectContains('tipiadmin/panel/dist/css/tipi-admin-2.9.1.css', 'forced-colors: active', 'forced-colors panelu');
wcagRegressionExpectContains(
    'tipiadmin/panel/dist/css/tipi-admin-2.9.1.css',
    'prefers-reduced-motion: reduce',
    'prefers-reduced-motion panelu'
);

wcagRegressionExpectNotContains(
    'tipi/core/blocks/blocks.class.php',
    'role="menu"',
    'menu nawigacyjne nie powinno uzywac role=menu'
);
wcagRegressionExpectContains(
    'tipi/core/blocks/blocks.class.php',
    'aria-current="page"',
    'menu frontu oznacza biezaca strone'
);
wcagRegressionExpectContains(
    'tipi/core/posts/posts.class.php',
    'aria-label="Paginacja wpisow"',
    'paginacja z etykieta dostepna'
);
wcagRegressionExpectContains(
    'design/tipi/strukture/footer.php',
    'role="region"',
    'cookie banner jako region'
);
wcagRegressionExpectContains(
    'tipiadmin/panel/strukture/left.php',
    'aria-current="page"',
    'menu panelu oznacza biezaca strone'
);
wcagRegressionExpectContains(
    'sky/core/tipi.php',
    'tipi-form-error-summary',
    'podsumowanie bledow formularza'
);
wcagRegressionExpectContains(
    'sky/core/tipi.php',
    'tipi_form_input',
    'zachowanie wartosci formularza po bledzie'
);

foreach ([
    'tipiadmin/panel/strukture/general/login/login.php' => [
        ['tipi-skip-link', 'skip-link auth'],
        ['for="tipi-login-email"', 'etykieta e-mail'],
        ['for="tipi-login-password"', 'etykieta hasla'],
        ['<main id="tipi-main-content"', 'landmark main auth'],
    ],
    'tipiadmin/panel/strukture/general/login/password.php' => [
        ['tipi-skip-link', 'skip-link auth'],
        ['for="tipi-remind-email"', 'etykieta przypomnienia hasla'],
        ['aria-describedby="tipi-remind-email-help"', 'opis pola przypomnienia hasla'],
        ['<main id="tipi-main-content"', 'landmark main auth'],
    ],
    'tipiadmin/panel/strukture/general/login/reset.php' => [
        ['tipi-skip-link', 'skip-link auth'],
        ['for="tipi-reset-password"', 'etykieta resetu hasla'],
        ['<main id="tipi-main-content"', 'landmark main auth'],
    ],
    'design/tipi/strukture/general/contact.php' => [
        ['for="contact-imie"', 'etykieta imienia kontaktu'],
        ['for="contact-email"', 'etykieta e-mail kontaktu'],
        ['for="contact-tresc"', 'etykieta tresci kontaktu'],
    ],
    'design/tipi/strukture/top.php' => [
        ['aria-current="page"', 'aria-current na brandzie home'],
    ],
] as $relativePath => $patterns) {
    foreach ($patterns as [$needle, $label]) {
        wcagRegressionExpectContains($relativePath, $needle, $label);
    }
}

wcagRegressionExpectContains(
    'sky/core/contentbuilder.php',
    'AccessibilityValidator::assertPublishable',
    'blokada publikacji buildera przez walidator'
);
wcagRegressionExpectOrder(
    'sky/core/contentbuilder.php',
    'ColorContrast.php',
    'AccessibilityValidator.php',
    'bootstrap kontrastu przed walidatorem'
);
wcagRegressionExpectContains(
    'src/Tipi/Core/ContentBuilder/ImageBlock.php',
    'role="presentation"',
    'obraz dekoracyjny z role=presentation'
);
wcagRegressionExpectContains(
    'src/Tipi/Core/ContentBuilder/AccessibilityValidator.php',
    'image.alt_missing',
    'regula P0 image.alt_missing'
);
foreach ([
    'heading.missing_h2' => 'hierarchia naglowkow',
    'button.empty_label' => 'puste przyciski',
    'section.contrast_low' => 'kontrast tla sekcji',
    'layout.mobile_order' => 'kolejnosc mobile',
    'embed.captions_or_transcript_missing' => 'napisy/transkrypcja',
    'download.metadata_missing' => 'metadane pliku',
] as $rule => $label) {
    wcagRegressionExpectContains(
        'src/Tipi/Core/ContentBuilder/AccessibilityValidator.php',
        $rule,
        'regula walidatora — ' . $label
    );
}

$colorContrastPath = $root . '/src/Tipi/Core/ContentBuilder/ColorContrast.php';
if (!is_file($colorContrastPath)) {
    wcagRegressionFail('Brak ColorContrast.php do kontroli tokenow kontrastu.');
} else {
    require_once $colorContrastPath;
    $themeCss = wcagRegressionRead($root, 'design/tipi/css/theme.css');
    $tokenPairs = [
        ['--tipi-text', '--tipi-surface', 'tekst na surface'],
        ['--tipi-text', '#ffffff', 'tekst na bieli'],
        ['--tipi-muted', '--tipi-surface', 'muted na surface'],
        ['--tipi-muted', '#ffffff', 'muted na bieli'],
    ];
    $resolved = [];
    foreach (['--tipi-text', '--tipi-muted', '--tipi-surface', '--tipi-primary'] as $token) {
        if (preg_match('/' . preg_quote($token, '/') . '\s*:\s*(#[0-9a-fA-F]{6})\b/', $themeCss, $match)) {
            $resolved[$token] = $match[1];
        } else {
            wcagRegressionFail('theme.css: brak tokenu koloru ' . $token);
        }
    }

    if (
        class_exists(\Tipi\Core\ContentBuilder\ColorContrast::class)
        && isset($resolved['--tipi-text'], $resolved['--tipi-muted'], $resolved['--tipi-surface'])
    ) {
        foreach ($tokenPairs as [$fgToken, $bgToken, $label]) {
            $fg = str_starts_with($fgToken, '#') ? $fgToken : ($resolved[$fgToken] ?? '');
            $bg = str_starts_with($bgToken, '#') ? $bgToken : ($resolved[$bgToken] ?? '');
            if ($fg === '' || $bg === '') {
                continue;
            }
            if (!\Tipi\Core\ContentBuilder\ColorContrast::meetsAaText($fg, $bg)) {
                wcagRegressionFail(
                    'theme.css: kontrast AA niespelniony — ' . $label . ' (' . $fg . ' / ' . $bg . ')'
                );
            }
        }
    }
}
wcagRegressionExpectContains(
    'tipiadmin/panel/js/content-builder.js',
    'function collectAccessibilityIssues',
    'zbieranie issues dostepnosci w JS buildera'
);
wcagRegressionExpectContains(
    'tipiadmin/panel/js/content-builder.js',
    'function renderAccessibilityReport',
    'raport dostepnosci w UI buildera'
);
wcagRegressionExpectContains(
    'tipiadmin/panel/strukture/general/contentbuilder/editor.php',
    'data-accessibility-report',
    'kontener raportu dostepnosci w edytorze'
);

if ($violations !== []) {
    fwrite(STDERR, "Bramka regresji WCAG 3.2.0 — znaleziono " . count($violations) . " problem(ow):\n");
    foreach ($violations as $violation) {
        fwrite(STDERR, '  - ' . $violation . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "OK: bramka regresji WCAG 3.2.0 — kontrakt spelniony.\n");
exit(0);
