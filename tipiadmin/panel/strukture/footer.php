<footer class="tipi-footer">
    <span>&copy; 2017-<?php echo date('Y'); ?> <a href="https://septsite.pl/" target="_blank" rel="noopener">Septsite.pl</a></span>
    <span>TIPIcms <strong>v<?php echo htmlspecialchars(defined('TIPI_VERSION') ? TIPI_VERSION : '2.9.1', ENT_QUOTES, 'UTF-8'); ?></strong></span>
</footer>

<!-- Bootstrap 5 oraz shell 2.9.1 nie wymagają jQuery. -->
<script src="<?php echo $framework->getFi('bootstrap.bundle.min.js', 'bootstrap/js'); ?>"></script>
<?php $adminShellJsPath = dirname(__DIR__) . '/dist/js/tipi-admin-2.9.1.js'; ?>
<script src="<?php echo $framework->getFi('tipi-admin-2.9.1.js', 'dist/js') . '?v=' . (is_file($adminShellJsPath) ? filemtime($adminShellJsPath) : '1'); ?>"></script>
<script src="<?php echo $framework->getFi('tipi-admin-core-2.9.2.js', 'dist/js'); ?>"></script>
<?php if (function_exists('tipi_admin_url')): ?>
<script>window.TIPI_CKEDITOR_MEDIA_BROWSER_URL = <?php echo json_encode(tipi_admin_url('settings/ckeditor-media-browser'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;</script>
<?php endif; ?>

<?php
global $infosite;

// Moduly lokalne z pluginami jQuery (DataTables, timepicker, inputmask itd.).
// Shell core nie laduje globalnego jQuery na ekranach modulow panelu core.
$legacyJqueryModules = array(
    'harmonogram', 'kalendarz', 'liga', 'mecz', 'oferta',
    'rezerwacje', 'sklad', 'staty', 'trening'
);
$activeModule = (string) ($infosite['module'] ?? '');
$editedType = (string) ($_SESSION['typedit'] ?? '');
$requiresLegacyJquery = in_array($activeModule, $legacyJqueryModules, true)
    || ($editedType !== '' && in_array($editedType, $legacyJqueryModules, true));
?>
<?php if ($requiresLegacyJquery): ?>
<!-- Warstwa zgodności ładowana tylko dla modułów używających pluginów jQuery. -->
<script src="<?php echo $framework->getFi('jQuery-2.1.4.min.js', 'plugins/jQuery'); ?>"></script>
<?php endif; ?>

<?php
$_SESSION['tab_col'] = 0;
$_SESSION['tab_sort'] = 'desc';
$headmeta->footerPlus();
?>
