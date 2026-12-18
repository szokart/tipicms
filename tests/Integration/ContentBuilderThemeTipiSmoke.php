<?php

declare(strict_types=1);

use Tipi\Core\ContentBuilder\Renderer;

$root = dirname(__DIR__, 2);
require_once $root . '/src/Tipi/Core/ContentBuilder/BlockType.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/TextBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/ImageBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/HeadingBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/ButtonBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/SpacerBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/EmbedBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/FaqBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/WidgetRegistry.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/WidgetBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/BlockRegistry.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/Document.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/Sanitizer.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/Renderer.php';
require_once $root . '/sky/core/contentbuilder.php';

function themeExpect(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$bootstrap = (string) file_get_contents($root . '/design/tipi/css/bootstrap.min.css');
$theme = (string) file_get_contents($root . '/design/tipi/css/theme.css');
$head = (string) file_get_contents($root . '/design/tipi/strukture/head.php');
$textRuntime = (string) file_get_contents($root . '/tipi/core/text/text.class.php');
$postRuntime = (string) file_get_contents($root . '/tipi/core/posts/posts.class.php');

themeExpect(str_contains($bootstrap, 'Bootstrap  v5.3.8'), 'motyw tipi korzysta z oczekiwanego Bootstrap 5.3.8');
themeExpect(strpos($head, "getCss('bootstrap.min.css')") < strpos($head, "getCss('theme.css')"), 'theme.css jest ladowany po Bootstrapie');
themeExpect(str_contains($textRuntime, "ContentBuilder::render('page'"), 'slot strony text korzysta z buildera');
themeExpect(preg_match('/ContentBuilder::render\(\s*[\'\"]post[\'\"]/', $postRuntime) === 1, 'slot posta korzysta z buildera');
foreach (['tipi-section-muted', 'tipi-section-accent', 'tipi-content-narrow', 'tipi-no-gutters'] as $class) {
    themeExpect(str_contains($theme, '.' . $class), 'theme.css definiuje klase ' . $class);
}

$document = ['rows' => [[
    'settings' => [
        'container' => 'container-fluid',
        'spacing' => 'md',
        'theme_class' => 'tipi-section-accent',
        'hidden' => ['xs'],
    ],
    'columns' => [[
        'width' => 8,
        'widths' => ['xs' => 12, 'sm' => 8],
        'blocks' => [['type' => 'text', 'content' => '<h2>Tytul</h2><p>Tekst</p>']],
    ], [
        'width' => 4,
        'widths' => ['xs' => 12, 'sm' => 4],
        'blocks' => [[
            'type' => 'image',
            'src' => '/media/content/pilot.jpg',
            'alt' => 'Pilot',
            'caption' => 'Podpis',
            'ratio' => '4:3',
        ]],
    ]],
]]];

$bootstrap3 = Renderer::render($document, 'bootstrap_3');
foreach (['container-fluid', 'col-xs-12', 'col-sm-8', 'col-sm-4', 'img-responsive', 'tipi-section-accent', 'tipi-hide-xs'] as $needle) {
    themeExpect(str_contains($bootstrap3, $needle), 'renderer Bootstrap 3 zawiera ' . $needle);
}

$bootstrap5 = Renderer::render($document, 'bootstrap_5');
foreach (['container-fluid', 'col-12', 'col-sm-8', 'col-sm-4', 'img-fluid', 'tipi-section-accent', 'tipi-hide-xs'] as $needle) {
    themeExpect(str_contains($bootstrap5, $needle), 'renderer Bootstrap 5 zawiera ' . $needle);
}

$stackedMobile = Renderer::render(['rows' => [[
    'columns' => [[
        'width' => 6,
        'widths' => ['xs' => 12, 'sm' => 12, 'md' => 6],
        'blocks' => [['type' => 'text', 'content' => '<p>Pierwsza</p>']],
    ], [
        'width' => 6,
        'widths' => ['xs' => 12, 'sm' => 12, 'md' => 6],
        'blocks' => [['type' => 'text', 'content' => '<p>Druga</p>']],
    ]],
]]], 'bootstrap_5');
themeExpect(
    substr_count($stackedMobile, 'col-12') === 2
        && substr_count($stackedMobile, 'col-sm-12') === 2
        && substr_count($stackedMobile, 'col-md-6') === 2,
    'dwie kolumny ukladaja sie pionowo na mobile'
);

$normalizedStacked = \Tipi\Core\ContentBuilder\Document::normalize(['rows' => [[
    'columns' => [[
        'width' => 12,
        'widths' => ['xs' => 12, 'sm' => 12, 'md' => 12],
        'blocks' => [],
    ], [
        'width' => 12,
        'widths' => ['xs' => 12, 'sm' => 12, 'md' => 12],
        'blocks' => [],
    ]],
]]]);
themeExpect(count($normalizedStacked['rows'][0]['columns']) === 2, 'normalizacja zachowuje dwie kolumny 12/12');
themeExpect(
    $normalizedStacked['rows'][0]['columns'][0]['width'] === 12
        && $normalizedStacked['rows'][0]['columns'][1]['width'] === 12,
    'normalizacja pozwala na bazowy uklad 12/12 + 12/12'
);

themeExpect(!str_contains($bootstrap3, '<script'), 'fixture pilota nie emituje skryptu');

$sky = ['sky' => ['design' => 'tipi']];
themeExpect(ContentBuilder::getState('page', 0)['profile'] === 'bootstrap_5', 'nowa tresc motywu tipi domyslnie uzywa Bootstrap 5');
$sky = ['sky' => ['design' => 'anvi']];
themeExpect(ContentBuilder::getState('page', 0)['profile'] === 'bootstrap_5', 'nowa tresc motywu anvi domyslnie uzywa Bootstrap 5');
$sky = ['sky' => ['design' => 'klient']];
themeExpect(ContentBuilder::getState('page', 0)['profile'] === 'bootstrap_3', 'motyw klienta zachowuje domyslny Bootstrap 3');

// Szablony postow Anvijoga/Lisy usuwaja legacy wymiary CKEditora tymi regexami.
$legacyProcessed = preg_replace('/(<[^>]+) width=".*?"/i', '$1', $bootstrap3) ?? '';
$legacyProcessed = preg_replace('/(<[^>]+) height=".*?"/i', '$1', $legacyProcessed) ?? '';
$legacyProcessed = preg_replace('/height:[0-9]*px;/i', '', $legacyProcessed) ?? '';
$legacyProcessed = preg_replace('/width:[0-9]*px;/i', '', $legacyProcessed) ?? '';
foreach (['tipi-content-builder', 'tipi-image-size-original', 'aspect-ratio:4/3', 'img-responsive'] as $needle) {
    themeExpect(str_contains($legacyProcessed, $needle), 'legacy transform klienta zachowuje ' . $needle);
}

$missingAlt = [
    'rows' => [[
        'columns' => [[
            'width' => 12,
            'blocks' => [[
                'type' => 'image',
                'src' => '/media/content/test.jpg',
                'alt' => '',
                'decorative' => false,
            ]],
        ]],
    ]],
];
$altErrors = \Tipi\Core\ContentBuilder\AccessibilityValidator::blockingErrors($missingAlt);
themeExpect(count($altErrors) === 1, 'walidator wykrywa obraz bez alt/decorative');
themeExpect(($altErrors[0]['code'] ?? '') === 'image.alt_missing', 'kod bledu to image.alt_missing');

$decorativeDoc = \Tipi\Core\ContentBuilder\Document::normalize([
    'rows' => [[
        'columns' => [[
            'width' => 12,
            'blocks' => [[
                'type' => 'image',
                'src' => '/media/content/decor.jpg',
                'alt' => 'ignorowany',
                'decorative' => true,
            ]],
        ]],
    ]],
]);
themeExpect($decorativeDoc['rows'][0]['columns'][0]['blocks'][0]['alt'] === '', 'dekoracyjny obraz czysci alt');
themeExpect(
    \Tipi\Core\ContentBuilder\AccessibilityValidator::blockingErrors($decorativeDoc) === [],
    'dekoracyjny obraz przechodzi walidacje'
);
$decorativeHtml = Renderer::render($decorativeDoc, 'bootstrap_5');
themeExpect(str_contains($decorativeHtml, 'role="presentation"'), 'dekoracyjny obraz ma role=presentation');
themeExpect(str_contains($decorativeHtml, 'alt=""'), 'dekoracyjny obraz ma pusty alt');

$blocked = false;
try {
    \Tipi\Core\ContentBuilder\AccessibilityValidator::assertPublishable($missingAlt);
} catch (DomainException $e) {
    $blocked = str_contains($e->getMessage(), 'tekstu alternatywnego');
}
themeExpect($blocked, 'assertPublishable blokuje publikacje bez decyzji alt');

$headingSkip = [
    'rows' => [[
        'columns' => [[
            'width' => 12,
            'blocks' => [
                ['type' => 'heading', 'text' => 'Sekcja', 'level' => 'h2'],
                ['type' => 'heading', 'text' => 'Podsekcja', 'level' => 'h4'],
            ],
        ]],
    ]],
];
$headingIssues = \Tipi\Core\ContentBuilder\AccessibilityValidator::validate($headingSkip);
themeExpect(count($headingIssues) === 1, 'walidator wykrywa przeskok poziomu naglowka');
themeExpect(($headingIssues[0]['code'] ?? '') === 'heading.level_skip', 'kod ostrzezenia to heading.level_skip');
themeExpect(($headingIssues[0]['severity'] ?? '') === 'warning', 'przeskok naglowka jest warningiem');
themeExpect(
    \Tipi\Core\ContentBuilder\AccessibilityValidator::blockingErrors($headingSkip) === [],
    'przeskok naglowka nie blokuje publikacji'
);

$missingH2 = [
    'rows' => [[
        'columns' => [[
            'width' => 12,
            'blocks' => [
                ['type' => 'heading', 'text' => 'Od razu H3', 'level' => 'h3'],
            ],
        ]],
    ]],
];
$missingH2Issues = \Tipi\Core\ContentBuilder\AccessibilityValidator::validate($missingH2);
themeExpect(($missingH2Issues[0]['code'] ?? '') === 'heading.missing_h2', 'walidator wykrywa brak H2 na poczatku');

$validOutline = [
    'rows' => [[
        'columns' => [[
            'width' => 12,
            'blocks' => [
                ['type' => 'heading', 'text' => 'Sekcja', 'level' => 'h2'],
                ['type' => 'heading', 'text' => 'Podsekcja', 'level' => 'h3'],
                ['type' => 'text', 'content' => '<h4>Szczegol</h4>'],
            ],
        ]],
    ]],
];
themeExpect(
    \Tipi\Core\ContentBuilder\AccessibilityValidator::validate($validOutline) === [],
    'poprawna hierarchia naglowkow nie generuje issues'
);

$genericButton = [
    'rows' => [[
        'columns' => [[
            'width' => 12,
            'blocks' => [[
                'type' => 'button',
                'label' => 'Kliknij tutaj',
                'url' => '/kontakt',
            ]],
        ]],
    ]],
];
$genericButtonIssues = \Tipi\Core\ContentBuilder\AccessibilityValidator::validate($genericButton);
themeExpect(($genericButtonIssues[0]['code'] ?? '') === 'button.generic_label', 'walidator wykrywa ogolna etykiete przycisku');

$genericHtmlLink = [
    'rows' => [[
        'columns' => [[
            'width' => 12,
            'blocks' => [[
                'type' => 'text',
                'content' => '<p><a href="/oferta">wiecej</a></p>',
            ]],
        ]],
    ]],
];
$genericHtmlLinkIssues = \Tipi\Core\ContentBuilder\AccessibilityValidator::validate($genericHtmlLink);
themeExpect(($genericHtmlLinkIssues[0]['code'] ?? '') === 'link.generic_text', 'walidator wykrywa ogolny tekst linku HTML');

echo "Content Builder design/tipi theme smoke OK\n";
