<?php
if (!headers_sent()) {
    http_response_code(404);
}

global $sky;

$baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
$homeUrl = $baseUrl !== '' ? $baseUrl . '/' : '/';
$contactUrl = $baseUrl !== '' ? $baseUrl . '/kontakt' : '/kontakt';
?>
<section class="tipi-error-page" aria-labelledby="tipi-error-title">
    <div class="tipi-error-page__glow" aria-hidden="true"></div>
    <div class="tipi-error-page__content">
        <p class="tipi-section-label">B&#322;&#261;d nawigacji</p>
        <p class="tipi-error-page__code" aria-hidden="true">404</p>
        <h1 id="tipi-error-title">Nie znale&#378;li&#347;my tej strony</h1>
        <p class="tipi-error-page__lead">Adres mo&#380;e by&#263; nieaktualny, zawiera&#263; liter&oacute;wk&#281; albo strona zosta&#322;a przeniesiona.</p>
        <div class="tipi-error-page__actions">
            <a class="btn btn-common tipi-button" href="<?php echo htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8'); ?>">Wr&oacute;&#263; na stron&#281; g&#322;&oacute;wn&#261;</a>
            <a class="btn btn-common btn-outline tipi-button" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Przejd&#378; do kontaktu</a>
        </div>
    </div>
</section>
