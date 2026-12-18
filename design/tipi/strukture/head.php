<?php
global $infosite;

$framework = new Framework();
$headmeta = new Head();
echo $headmeta->tdkHead();

$generalTemplate = '';
if (is_array($infosite ?? null) && $infosite !== []) {
    $generalTemplate = (string) ($framework->getGeneral($infosite) ?? '');
}
$isHomePage = $generalTemplate !== '' && str_ends_with(str_replace('\\', '/', $generalTemplate), 'strona-glowna.php');
if ($isHomePage) {
    $heroImage = $framework->modernizeAssetUrl('/design/tipi/images/home_tipicms.png');
    // Te same srcset i sizes co w <img>, inaczej przeglądarka pobierze obraz dwa razy.
    $heroSrcset = $framework->responsiveSrcset('/design/tipi/images/home_tipicms.png');
    $heroResponsive = $heroSrcset !== ''
        ? ' imagesrcset="' . htmlspecialchars($heroSrcset, ENT_QUOTES, 'UTF-8') . '" imagesizes="(min-width: 992px) 50vw, 100vw"'
        : '';
    echo '<link rel="preload" as="image" href="' . htmlspecialchars($heroImage, ENT_QUOTES, 'UTF-8') . '"' . $heroResponsive . ' fetchpriority="high">' . "\n";
}
?>

<link href="<?php echo $framework->getCss('bootstrap.min.css'); ?>" rel="stylesheet">
<link href="<?php echo $framework->getCss('main.css'); ?>" rel="stylesheet">
<link href="<?php echo $framework->getCss('responsive.css'); ?>" rel="stylesheet">
<?php $themeCssPath = dirname(__DIR__) . '/css/theme.css'; ?>
<link href="<?php echo $framework->getCss('theme.css') . '?v=' . (is_file($themeCssPath) ? filemtime($themeCssPath) : '1'); ?>" rel="stylesheet">
<?php echo $framework->getAsyncCss('font-awesome.min.css'); ?>
<?php echo $framework->getAsyncCss('reveal.css'); ?>
<script>document.documentElement.className += ' wow-ready';</script>
<?php echo $framework->getAsyncCss('lightbox.css'); ?>
<?php
// Czcionka z własnego serwera (@font-face w main.css); preload przyspiesza pierwsze wyrenderowanie.
foreach (array('latin', 'latin-ext') as $fontSubset) {
    echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="'
        . htmlspecialchars($framework->getFonts('plus-jakarta-sans-' . $fontSubset . '.woff2'), ENT_QUOTES, 'UTF-8')
        . '">' . "\n";
}
?>

<?php /* responsive-tables.js removed from the default theme. */ ?>
<?php /* 2.9.0: systemowy theme nie laduje jQuery. */ ?>

<?php
$headmeta->headPlus();

//$plus_analytics = $plus_head_url.'google-analytics.php';
//if(file_exists($plus_analytics)){ include_once($plus_analytics); }
?>
