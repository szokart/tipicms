<?php
/**
 * TIPIcms 2.2.1 — Ustawienia globalne modułu Galeria.
 * Wartości przechowywane w tabeli `sky` (klucze gallery_*).
 * Dostęp: /tipiadmin/gallery/settings
 */
global $parameters;
global $sky;

// Defensive load: autoloader admina bywa kapryśny dla 1-członowych nazw klas core.
if (!class_exists('TipiImage', false)) {
    $tipiImagePath = dirname(__DIR__, 5) . '/sky/core/tipiimage.php';
    if (is_file($tipiImagePath)) {
        require_once $tipiImagePath;
    }
}

if (!class_exists('TipiImage', false)) {
    echo '<section class="content-header"><h1>Ustawienia Galerii</h1></section>';
    echo '<section class="content"><div class="alert alert-danger">';
    echo '<strong>Błąd konfiguracji:</strong> brak pliku <code>sky/core/tipiimage.php</code>. ';
    echo 'Wgraj aktualny plik <code>sky/core/tipiimage.php</code> na serwer.';
    echo '</div></section>';
    return;
}

$data = $gallery->getGlobalSettings();
$ratios = TipiImage::getRatios();
$ratioOptions = array();
foreach ($ratios as $key => $info) {
    $ratioOptions[] = array('id' => $key, 'nazwa' => $info['label']);
}

$webpSupported = TipiImage::isWebpSupported();
?>

<section class="content-header"><h1>Ustawienia Galerii</h1></section>
<section class="content">

<?php if (!$webpSupported): ?>
<div class="alert alert-warning">
    <strong>Uwaga:</strong> środowisko PHP nie obsługuje generacji WEBP
    (brak funkcji <code>imagewebp()</code>). Skontaktuj się z administratorem
    serwera, aby włączyć rozszerzenie GD z obsługą WEBP. Do tego czasu
    pliki .webp nie będą generowane — galeria działa, ale używa oryginałów.
</div>
<?php endif; ?>

<form method="post" id="form<?php echo date('Ym') ?>">

<div class="row">
    <div class="col-md-8 col-ms-12">

        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Proporcje i rozmiary miniatur</h3>
            </div>
            <div class="box-body">

<?php
echo xform::addField(array(
    'name'  => 'keyform',
    'value' => keyform::getKf(),
    'typ'   => 'hidden'
));

echo xform::addField(array(
    'label'  => 'Domyślne proporcje miniatury (dla nowych albumów):',
    'name'   => 'gallery_thumb_ratio',
    'value'  => $data['gallery_thumb_ratio'],
    'typ'    => 'select',
    'values' => $ratioOptions,
));

echo xform::addField(array(
    'label' => 'Szerokość miniatury w px (zalecane 400-800):',
    'name'  => 'gallery_thumb_width',
    'value' => $data['gallery_thumb_width'],
    'typ'   => 'text',
    'plus'  => 'required'
));

echo xform::addField(array(
    'label' => 'Maksymalna szerokość pełnowymiarowego zdjęcia w px (zalecane 1600-2400):',
    'name'  => 'gallery_full_width',
    'value' => $data['gallery_full_width'],
    'typ'   => 'text',
    'plus'  => 'required'
));

echo xform::addField(array(
    'label' => 'Jakość WEBP w % (40-100, zalecane 85-92):',
    'name'  => 'gallery_webp_quality',
    'value' => $data['gallery_webp_quality'],
    'typ'   => 'text',
    'plus'  => 'required'
));
?>

            </div>
        </div>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">Informacja</h3>
            </div>
            <div class="box-body">
                <p>Po zmianie proporcji <strong>nowe</strong> uploady używają nowych ustawień automatycznie.</p>
                <p>Aby zregenerować miniatury dla istniejących albumów, wejdź w album
                   i użyj przycisku <em>„Regeneruj miniatury WEBP”</em> na ekranie zarządzania zdjęciami.</p>
                <p>Każdy album może mieć indywidualną proporcję (pole <em>Proporcje miniatury</em> w edycji albumu).</p>
            </div>
        </div>

    </div>
</div>

<div class="col-md-12 col-ms-12">
<?php
echo xform::addButton(array(
    array(
        'value'  => 'Zapisz ustawienia',
        'type'   => 'submit',
        'onclik' => $framework->getUrla('savesettings/')
    )
));
?>
</div>

</form>
</section>
