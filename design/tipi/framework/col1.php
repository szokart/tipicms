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
<?php $blocks->getBox(6); //Nad naglowkiem ?>
<?php include($framework->getSURL('top')); ?> 
<?php $blocks->getBox(7); //Pod naglowkiem ?>

<main id="main" class="tipi-page-main col1" tabindex="-1">
	<div class="container">
		<div class="row">
			<div class="col-12 tipi-main-content">
            <?php $blocks->getBox(4); //Nad centralna kolumna ?>
			<?php include($framework->getSURL('general')); ?>
			<?php $blocks->getBox(5); //Pod centralna kolumna ?>
			</div>
		</div>
	</div>
</main>
    
<?php $blocks->getBox(8); //Nad Stopka ?>
<?php include($framework->getSURL('footer')); ?>
<?php $blocks->getBox(9); //Pod Stopka ?>
</body>
</html>
