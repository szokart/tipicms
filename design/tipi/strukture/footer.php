<?php
///////////////////////////////////////////////////////////////////////////////////////////////
// TIPIcms - stopka motywu produktowego ///////////////////////////////////////////////////////
// created by Septsite [www.septsite.pl] //////////////////////////////////////////////////////
///////////////////////////////////////////////////////////////////////////////////////////////
global $sky;
$framework = new Framework();

$tipiVersion = defined('TIPI_VERSION') ? TIPI_VERSION : '2.x';
$baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
$contactUrl = $baseUrl . '/kontakt';
$adminUrl = function_exists('tipi_admin_url') ? tipi_admin_url() : ($baseUrl . '/tipiadmin');
$isProductSite = class_exists(\Tipi\Core\Seo\ProductIdentity::class)
    && \Tipi\Core\Seo\ProductIdentity::isProductSite(isset($sky) && is_array($sky) ? $sky : null);
?>
<?php //$boxy->getCustomBox(3); //box stopka ?>

<footer id="footer">
    <div class="container">
        <div class="tipi-footer-shell">
            <div class="row">
                <div class="col-md-4 col-sm-6">
                    <div class="tipi-footer-card tipi-footer-card-accent">
                        <span class="tipi-footer-kicker">TIPIcms <?php echo e($tipiVersion); ?></span>
                        <h2>Nowoczesna baza dla stron, kt&oacute;re maj&#261; by&#263; &#322;atwe w obs&#322;udze i gotowe do rozwoju.</h2>
                        <p>TIPIcms to polski, lekki CMS rozwijany przez SzokArt. Nie jest forkiem ani wersj&#261; TypiCMS (Laravel). &#321;&#261;czy prosty panel, podstawy SEO i opiek&#281; techniczn&#261; bez ekosystemu wtyczek WordPressa.</p>
                        <div class="tipi-footer-brandline">
                            <img src="<?php echo htmlspecialchars($framework->getModernImage('logo.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="TIPIcms logo">
                            <span>Rozwijany i wdra&#380;any przez SzokArt Anna Mienko</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <div class="tipi-footer-card">
                        <h3>Co dostajesz</h3>
                        <ul class="tipi-footer-list">
                            <li>prosty panel do codziennej edycji tre&#347;ci,</li>
                            <li>modu&#322;ow&#261; budow&#281; gotow&#261; na rozw&oacute;j serwisu,</li>
                            <li>stabilny core i porz&#261;dek w strukturze strony,</li>
                            <li>wdro&#380;enia z naciskiem na SEO i wygod&#281; obs&#322;ugi.</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4 col-sm-12">
                    <div class="tipi-footer-card">
                        <h3>Szybkie linki</h3>
                        <ul class="tipi-footer-links">
                            <li><a href="<?php echo htmlspecialchars($baseUrl . '/', ENT_QUOTES, 'UTF-8'); ?>">Strona g&#322;&oacute;wna</a></li>
                            <li><a href="<?php echo htmlspecialchars($baseUrl . '/mozliwosci', ENT_QUOTES, 'UTF-8'); ?>">Mo&#380;liwo&#347;ci</a></li>
                            <li><a href="<?php echo htmlspecialchars($baseUrl . '/content-builder', ENT_QUOTES, 'UTF-8'); ?>">Content Builder</a></li>
                            <li><a href="<?php echo htmlspecialchars($baseUrl . '/wdrozenia', ENT_QUOTES, 'UTF-8'); ?>">Wdro&#380;enia</a></li>
                            <li><a href="<?php echo htmlspecialchars($baseUrl . '/dokumentacja', ENT_QUOTES, 'UTF-8'); ?>">Dokumentacja</a></li>
                            <li><a href="<?php echo htmlspecialchars($baseUrl . '/aktualnosci', ENT_QUOTES, 'UTF-8'); ?>">Aktualno&#347;ci</a></li>
                            <li><a href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Kontakt</a></li>
                        </ul>
                        <div class="tipi-footer-meta">
                            <strong>Wsparcie</strong>
                            <span>Kontakt i dalszy rozw&oacute;j systemu realizowane s&#261; przez SzokArt.</span>
                        </div>
                        <div class="tipi-footer-meta">
                            <strong>Napisz do nas</strong>
                            <span>Masz pytania o wdro&#380;enie, rozbudow&#281; lub utrzymanie strony? Skorzystaj z zak&#322;adki <a href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Kontakt</a>.</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="tipi-footer-bottom text-center">
                <p>&copy; SzokArt Anna Mienko <?php echo date('Y'); ?>. Wszelkie prawa zastrze&#380;one.</p>
                <p>
                    <a href="https://tipicms.pl" target="_blank" rel="noopener">TIPIcms</a> |
                    <a href="https://septsite.pl" target="_blank" rel="noopener">septsite.pl</a>
                    <?php if (!$isProductSite) { ?>
                    | <a href="<?php echo htmlspecialchars($adminUrl, ENT_QUOTES, 'UTF-8'); ?>" rel="nofollow">Logowanie do panelu</a>
                    <?php } ?>
                </p>
            </div>
        </div>
    </div>
</footer>

<?php if(isset($_COOKIE['eucookie'])): ?>
<?php else: ?>

<div id="eucookie-contener" class="tipi-cookie-banner" role="region" aria-live="polite" aria-labelledby="tipi-cookie-title" aria-describedby="tipi-cookie-description"><div class="eucookie-block">
<div class="eucookie-content">
<h2 id="tipi-cookie-title" class="tipi-visually-hidden">Informacja o plikach cookie</h2>
<p id="tipi-cookie-description">
Ta witryna korzysta z plik&oacute;w cookie. Mo&#380;esz wy&#322;&#261;czy&#263; ten mechanizm w ustawieniach przegl&#261;darki. Wi&#281;cej informacji na ten temat znajdziesz w naszej 
<a href="<?php echo $sky['sky']['base_url']; ?>/polityka-dotyczaca-cookies.html" class="tipi-cookie-link">
Polityce prywatno&#347;ci &raquo;
</a></p>
</div>
<div class="tipi-cookie-actions"><button type="button" class="eucookie_close" data-cookie-dismiss="eucookie-contener">Akceptuj i zamknij</button></div>
</div>
</div>

<?php endif; ?>


<?php /* 2.9.0: menu, formularz i galeria sa obslugiwane przez samodzielny vanilla JS. */ ?>
<?php $mainJsPath = dirname(__DIR__) . '/js/main.js'; ?>
<script type="text/javascript" src="<?php echo $framework->getJs('main.js') . '?v=' . (is_file($mainJsPath) ? filemtime($mainJsPath) : '1'); ?>" defer></script>

<?php $headmeta->footerPlus(); ?>

<?php echo $blocks->getAnalytics($sky['analitics']);  ?> 
