<?php
/**
 * TIPIcms Modules Controller
 * Kontroler modułu zarządzania modułami
 */

global $infosite;
global $index;
global $parameters;
global $framework;

$infosite['module'] = 'modules';
$infosite['id_site'] = 0;
$infosite['name_site'] = 'Zarządzanie modułami';


$posts = new Modules();
$posts->setTab('tipi_modules');
$posts->setName('Moduły');

// Udostępnij manager i listy modułów dla widoku
global $moduleManager, $availableModules, $installedModules;
$moduleManager = $posts;
try {
	$availableModules = $posts->scanAvailableModules();
} catch (Exception $e) {
	$availableModules = [];
}
try {
	$installedModules = $posts->getInstalledModules();
} catch (Exception $e) {
	$installedModules = [];
}



// Akcje zmieniające stan tylko przez POST z keyform - odnośnik GET nie może niczego uruchomić.
$mutatingActions = ['install', 'activate', 'update', 'repair', 'deactivate', 'uninstall'];
if (in_array((string) ($parameters[1] ?? ''), $mutatingActions, true)
	&& (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !Keyform::validateKey($_POST))) {
	tipi::setMsg('Sesja formularza wygasła, spróbuj ponownie.', 3);
	framework::Redirect($framework->getUrla(''));
	exit;
}

switch($parameters[1]) 
{
	   case NULL:
		  include($index->framework($infosite));    
		  break;
		case 'info':
		   $posts->Info();  
		  break;
		case 'install':
		   $moduleName = $parameters[2] ?? '';
		   if ($moduleName && $posts->installModule($moduleName)) {
			   tipi::setMsg('Moduł zainstalowany', 1);
		   } else {
			   $errors = $posts->getErrors();
			   tipi::setMsg('Błąd instalacji: '.(implode('; ', $errors)), 3);
		   }
		   framework::Redirect($framework->getUrla(''));
		  break; 
		case 'activate':
		   $moduleName = $parameters[2] ?? '';
		   if ($moduleName && $posts->activateModule($moduleName)) {
			   tipi::setMsg('Moduł aktywowany', 1);
		   } else {
			   $errors = $posts->getErrors();
			   tipi::setMsg('Błąd aktywacji: '.(implode('; ', $errors)), 3);
		   }
		   framework::Redirect($framework->getUrla(''));
		  break;
		case 'update':
		   $moduleName = $parameters[2] ?? '';
		   if ($moduleName && $posts->updateModule($moduleName)) {
			   tipi::setMsg('Moduł zaktualizowany', 1);
		   } else {
			   $errors = $posts->getErrors();
			   tipi::setMsg('Błąd aktualizacji: '.(implode('; ', $errors)), 3);
		   }
		   framework::Redirect($framework->getUrla(''));
		  break;
		case 'repair':
		   $moduleName = strtolower(trim((string) ($parameters[2] ?? '')));
		   if ($moduleName && method_exists($posts, 'repairModule') && $posts->repairModule($moduleName)) {
			   tipi::setMsg('Instalacja modulu zostala naprawiona', 1);
		   } else {
			   $errors = $posts->getErrors();
			   tipi::setMsg('Blad naprawy: '.(implode('; ', $errors)), 3);
		   }
		   framework::Redirect($framework->getUrla(''));
		  break;
		case 'deactivate':
		   $moduleName = $parameters[2] ?? '';
		   if ($moduleName && $posts->deactivateModule($moduleName)) {
			   tipi::setMsg('Moduł dezaktywowany', 1);
		   } else {
			   $errors = $posts->getErrors();
			   tipi::setMsg('Błąd dezaktywacji: '.(implode('; ', $errors)), 3);
		   }
		   framework::Redirect($framework->getUrla(''));
		  break;
		case 'uninstall':
		   $moduleName = $parameters[2] ?? '';
		   $removeData = (isset($parameters[3]) && $parameters[3] === 'data');
		   if ($moduleName && $posts->uninstallModule($moduleName, $removeData)) {
			   tipi::setMsg('Moduł odinstalowany', 1);
		   } else {
			   $errors = $posts->getErrors();
			   tipi::setMsg('Błąd odinstalacji: '.(implode('; ', $errors)), 3);
		   }
		   framework::Redirect($framework->getUrla(''));
		  break;
		case 'del_comments':
		   $posts->Del_comments();  
		  break; 
	   default:
		  include($index->framework($infosite)); 
		 
}
