<?php 
///////////////////////////////////////////////////////////////////////////////////////////////
// system zarzadzania trescia cmsHOT dedytkowany //////////////////////////////////////////////
// created by Septsite [www.septsite.pl] //////////////////////////////////////////////////////
///////////////////////////////////////////////////////////////////////////////////////////////

$framework = new Framework(); 
//global $design;
//global $infosite;
?>
 <meta charset="utf-8">

<?php 
$headmeta = new Head();
echo $headmeta->tdkHead();
?>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="septsite.pl">
<META NAME="ROBOTS" CONTENT="NOINDEX, NOFOLLOW">
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">
    
    <link rel="stylesheet" href="<?php echo $framework->getFi('bootstrap.min.css', 'bootstrap/css'); ?>">

    <link href="<?php echo $framework->getFi('all.css', 'dist/css'); ?>" rel="stylesheet" />

  <link href="<?php echo $framework->getFi('fontawesome.css', 'dist/css'); ?>" rel="stylesheet" />
  <!-- <link href="<?php echo $framework->getFi('brands.css', 'dist/css'); ?>" rel="stylesheet" /> -->
  <link href="<?php echo $framework->getFi('solid.css', 'dist/css'); ?>" rel="stylesheet" />
    <link href="<?php echo $framework->getFi('v4-font-face.css', 'dist/css'); ?>" rel="stylesheet" />
    <link href="<?php echo $framework->getFi('v4-shims.css', 'dist/css'); ?>" rel="stylesheet" />
  <!-- <link href="<?php echo $framework->getFi('sharp-thin.css', 'dist/css'); ?>" rel="stylesheet" />
  <link href="<?php echo $framework->getFi('duotone-thin.css', 'dist/css'); ?>" rel="stylesheet" />
  <link href="<?php echo $framework->getFi('sharp-duotone-thin.css', 'dist/css'); ?>" rel="stylesheet" /> -->

   <link rel="stylesheet" href="<?php echo $framework->getFi('custom.css', 'dist/css/skins'); ?>">

  <link rel="stylesheet" href="<?php echo $framework->getFi('admin-bootstrap5.css', 'dist/css'); ?>">
  <link rel="stylesheet" href="<?php echo $framework->getFi('tipi-admin-2.9.1.css', 'dist/css'); ?>">
    

<?php 

$headmeta->headPlus();

if (function_exists('tipi_admin_url')) {
    echo '<script>window.TIPI_CKEDITOR_MEDIA_BROWSER_URL = '
        . json_encode(tipi_admin_url('settings/ckeditor-media-browser'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        . ';</script>' . PHP_EOL;
}

//$plus_analytics = $plus_head_url.'google-analytics.php';
//if(file_exists($plus_analytics)){ include_once($plus_analytics); }

?>
