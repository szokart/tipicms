<?php

global $infosite;
global $index;
global $parameters;

$sites = new Sites();

$sitesAction = $parameters[1] ?? null;
if ($sitesAction === 'edit') {
    $infosite['name_site'] = 'Edycja strony';
} elseif ($sitesAction === 'new') {
    $infosite['name_site'] = 'Nowa strona';
} else {
    $infosite['name_site'] = 'Strony';
}

switch ($parameters[1]) {
           case null:
              include($index->framework($infosite));
              break;
            case 'save':
               try {
                  $sites->Save();
               } catch (\Throwable $e) {
                  if (class_exists('logger')) {
                     logger::addEvent(
                        1,
                        __FILE__,
                        __LINE__,
                        'sites/save fatal: '.$e->getMessage().' @ '.$e->getFile().':'.$e->getLine()
                     );
                  }

                  tipi::setMsg('Blad zapisu strony: '.$e->getMessage(), 0);
                  $siteId = (int) ($_POST['id'] ?? 0);
                  framework::Redirect($siteId > 0 ? 'edit/'.$siteId : 'new');
               }
              break;
            case 'del':
               $sites->Del();
              break;
            case 'builder-media':
              include dirname(__DIR__) . '/contentbuilder/media.php';
              break;
            case 'builder-preview':
              include dirname(__DIR__) . '/contentbuilder/preview.php';
              break;
            case 'builder-draft':
              include dirname(__DIR__) . '/contentbuilder/draft.php';
              break;
            case 'builder-revision':
              include dirname(__DIR__) . '/contentbuilder/revision.php';
              break;
           default:
              include($index->framework($infosite));

}
