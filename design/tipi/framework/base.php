<?php
///////////////////////////////////////////////////////////////////////////////////////////////
// system zarzadzania trescia cmsHOT dedytkowany //////////////////////////////////////////////
// created by Septsite [www.septsite.pl] //////////////////////////////////////////////////////
///////////////////////////////////////////////////////////////////////////////////////////////

global $infosite;
global $sky;

$framework = new Framework();
$blocks = new Blocks();
$pageId = preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string) ($infosite['url_site'] ?? 'page'));
$language = htmlspecialchars((string) ($sky['sky']['lang'] ?? 'pl'), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="<?php echo $language; ?>">
<head>
<?php include($framework->getSURL('head')); ?>
</head> 
<body id="page-<?php echo htmlspecialchars($pageId, ENT_QUOTES, 'UTF-8'); ?>">
<a class="tipi-skip-link" href="#main">Przejdź do treści</a>
<?php $blocks->getAnalytics(); ?>
<?php include($framework->getSURL('top')); ?>

<main id="main" class="col1 tipi-page-main" tabindex="-1">
<div id="general" class="tipi-main-content">
<?php include($framework->getSURL('general')); ?>
</div>
</main>
<?php include($framework->getSURL('footer')); ?>
</body>
</html>
