<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

function accessibilityExpect(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$frameworkFiles = [
    'design/tipi/framework/base.php',
    'design/tipi/framework/col1.php',
    'design/tipi/framework/col2-l.php',
    'design/tipi/framework/col2-r.php',
    'design/tipi/framework/col3.php',
];

foreach ($frameworkFiles as $relativePath) {
    $source = (string) file_get_contents($root . '/' . $relativePath);

    accessibilityExpect(str_contains($source, '<a class="tipi-skip-link" href="#main">'), $relativePath . ' has skip link');
    accessibilityExpect(substr_count($source, 'id="main"') === 1, $relativePath . ' has exactly one main landmark id');
    accessibilityExpect(str_contains($source, '<main id="main"'), $relativePath . ' uses semantic main element');
    accessibilityExpect(str_contains($source, 'tabindex="-1"'), $relativePath . ' lets skip link move focus to main');
    accessibilityExpect(str_contains($source, 'htmlspecialchars($pageId'), $relativePath . ' escapes body id');
    accessibilityExpect(str_contains($source, '$language = htmlspecialchars'), $relativePath . ' escapes document language');
}

foreach (['design/tipi/framework/col2-l.php', 'design/tipi/framework/col2-r.php', 'design/tipi/framework/col3.php'] as $relativePath) {
    $source = (string) file_get_contents($root . '/' . $relativePath);

    accessibilityExpect(str_contains($source, '<aside id='), $relativePath . ' uses aside for secondary columns');
}

$theme = (string) file_get_contents($root . '/design/tipi/css/theme.css');
foreach ([
    '--tipi-focus-color',
    '--tipi-focus-width',
    '--tipi-target-min',
    '--tipi-target-comfortable',
    '.tipi-skip-link',
    '.tipi-visually-hidden',
    '.tipi-alert',
    '.tipi-alert-success',
    '.tipi-alert-danger',
    '.tipi-field',
    '.tipi-error',
    '.tipi-table',
    '.tipi-button',
    '.tipi-link-new-window',
    ':focus-visible',
    'forced-colors: active',
] as $needle) {
    accessibilityExpect(str_contains($theme, $needle), 'theme.css contains ' . $needle);
}

$menuRuntime = (string) file_get_contents($root . '/tipi/core/blocks/blocks.class.php');
accessibilityExpect(str_contains($menuRuntime, 'aria-current="page"'), 'main menu marks the current page');
accessibilityExpect(str_contains($menuRuntime, "aria-controls=\"'.\$submenuId"), 'main menu submenu toggle references submenu');
accessibilityExpect(!str_contains($menuRuntime, 'role="menu"'), 'main menu avoids ARIA menu role for normal navigation');

$headerRuntime = (string) file_get_contents($root . '/design/tipi/strukture/top.php');
accessibilityExpect(str_contains($headerRuntime, 'aria-current="page"'), 'home brand link can mark current page');

$contactForm = (string) file_get_contents($root . '/design/tipi/strukture/general/contact.php');
accessibilityExpect(str_contains($contactForm, 'for="contact-imie"'), 'contact form labels name field');
accessibilityExpect(str_contains($contactForm, 'for="contact-email"'), 'contact form labels email field');
accessibilityExpect(str_contains($contactForm, 'for="contact-tresc"'), 'contact form labels message field');

foreach (glob($root . '/design/tipi/strukture/general/*.php') ?: [] as $docTemplate) {
    $docSource = (string) file_get_contents($docTemplate);
    accessibilityExpect(
        !str_contains($docSource, '<main '),
        basename($docTemplate) . ' does not nest a second main landmark'
    );
}

$footer = (string) file_get_contents($root . '/design/tipi/strukture/footer.php');
accessibilityExpect(str_contains($footer, 'role="region"'), 'cookie banner uses region landmark');
accessibilityExpect(str_contains($footer, 'aria-labelledby="tipi-cookie-title"'), 'cookie banner has accessible title');
accessibilityExpect(str_contains($footer, 'aria-describedby="tipi-cookie-description"'), 'cookie banner has accessible description');

$themeJs = (string) file_get_contents($root . '/design/tipi/js/main.js');
accessibilityExpect(!str_contains($themeJs, "control.setAttribute('role', 'button');\n            control.setAttribute('aria-expanded', 'false');"), 'submenu JS does not add button role to native submenu buttons');
accessibilityExpect(str_contains($themeJs, "control.setAttribute('aria-controls', submenu.id)"), 'submenu JS keeps aria-controls synchronized');
accessibilityExpect(str_contains($themeJs, "main.focus({ preventScroll: true })"), 'cookie dismiss returns focus to main content');

$postsRuntime = (string) file_get_contents($root . '/tipi/core/posts/posts.class.php');
accessibilityExpect(str_contains($postsRuntime, 'aria-label="Paginacja wpisow"'), 'post pagination has accessible label');
accessibilityExpect(str_contains($postsRuntime, 'aria-current="page"'), 'post pagination marks current page');

$contactRuntime = (string) file_get_contents($root . '/tipi/core/contact/contact.class.php');
accessibilityExpect(str_contains($contactRuntime, 'Tipi\\Accessibility\\AlertHtml'), 'contact form message uses shared AlertHtml helper');
accessibilityExpect(str_contains($contactRuntime, 'tipi-alert'), 'contact form message uses shared alert component');
accessibilityExpect(str_contains($contactRuntime, 'tipi-contact-alert'), 'contact form message keeps contact alert class');
accessibilityExpect(!str_contains($contactRuntime, 'str_replace(\'tipi-alert"\''), 'contact form message does not use by-ref str_replace');

$alertHelper = (string) file_get_contents($root . '/src/Tipi/Accessibility/AlertHtml.php');
accessibilityExpect(str_contains($alertHelper, "role=\"' . \$role . '\""), 'AlertHtml sets dynamic role');
accessibilityExpect(str_contains($alertHelper, "aria-live=\"' . \$live . '\""), 'AlertHtml sets aria-live');
accessibilityExpect(str_contains($alertHelper, 'tipi-alert-danger'), 'AlertHtml has danger variant');
accessibilityExpect(str_contains($alertHelper, 'tipi-alert-success'), 'AlertHtml has success variant');

accessibilityExpect(str_contains($theme, 'scroll-padding-top'), 'theme.css sets scroll-padding for skip/focus targets');
accessibilityExpect(str_contains($theme, '.btn-common:focus-visible'), 'theme.css restores focus ring on CTA buttons');
accessibilityExpect(str_contains($theme, '.form-control:focus-visible'), 'theme.css restores focus ring on form controls');

$mainCss = (string) file_get_contents($root . '/design/tipi/css/main.css');
accessibilityExpect(str_contains($mainCss, 'a:focus:not(:focus-visible)'), 'main.css does not strip keyboard focus outline');
accessibilityExpect(str_contains($mainCss, '.btn-common:focus:not(:focus-visible)'), 'main.css keeps CTA mouse focus quiet without killing keyboard ring');

accessibilityExpect(str_contains($themeJs, 'lastTrigger'), 'lightbox remembers trigger for focus restore');
accessibilityExpect(str_contains($themeJs, 'restoreFocus'), 'lightbox restores focus on close');
accessibilityExpect(str_contains($themeJs, 'closeButton.focus'), 'lightbox moves focus to close control on open');
accessibilityExpect(str_contains($themeJs, "prefers-reduced-motion: reduce"), 'counters respect prefers-reduced-motion');

$galleryRuntime = (string) file_get_contents($root . '/tipi/core/gallery/gallery.class.php');
accessibilityExpect(str_contains($galleryRuntime, 'aria-label="Powiększ:'), 'gallery lightbox links have accessible names');
accessibilityExpect(str_contains($galleryRuntime, 'lightboxAnchor'), 'gallery uses shared lightbox markup helper');

$textRuntime = (string) file_get_contents($root . '/tipi/core/text/text.class.php');
accessibilityExpect(str_contains($textRuntime, 'data-lightbox='), 'legacy text gallery uses data-lightbox');
accessibilityExpect(!str_contains($textRuntime, 'prettyPhoto'), 'legacy text gallery no longer depends on prettyPhoto');

$adminCss = (string) file_get_contents($root . '/tipiadmin/panel/dist/css/tipi-admin-2.9.1.css');
accessibilityExpect(str_contains($adminCss, 'scroll-padding-top: var(--tipi-topbar-height)'), 'panel compensates sticky topbar for in-page focus');
accessibilityExpect(str_contains($adminCss, '#tipi-main-content'), 'panel main content has scroll-margin under sticky topbar');

echo "Theme accessibility smoke OK\n";
