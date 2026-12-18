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
<?php $blocks->getBox(3); //Sekcja Head ?>
</head> 
<body id="page-<?php echo htmlspecialchars($pageId, ENT_QUOTES, 'UTF-8'); ?>">
<a class="tipi-skip-link" href="#main">Przejdź do treści</a>
<?php $blocks->getBox(6); //Nad nagłowkiem ?>
<?php include($framework->getSURL('top')); ?> 
<?php $blocks->getBox(7); //Pod nagłowkiem ?>
<main id="main" class="col3 tipi-page-main" tabindex="-1">
<div id="general" >
<aside id="left-col" aria-label="Treść uzupełniająca">
<?php include($framework->getSURL('left')); ?>
<?php $blocks->getBox(1); //lewa kolumna ?>
</aside>
<section id="general-col" class="tipi-main-content">
<?php $blocks->getBox(4); //Nad centralną kolumną ?>
<?php include($framework->getSURL('general')); ?>
<?php $blocks->getBox(5); //Pod centralną kolumną ?>
</section>
<aside id="right-col" aria-label="Treść uzupełniająca">
<?php include($framework->getSURL('right')); ?>
<?php $blocks->getBox(2); //prawa kolumna ?>
</aside>
</div>
</main>
<?php $blocks->getBox(8); //Nad Stopką ?>
<?php include($framework->getSURL('footer')); ?>
<?php $blocks->getBox(9); //Pod Stopką ?>
</body>
</html>
