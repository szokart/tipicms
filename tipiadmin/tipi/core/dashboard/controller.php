<?php

global $infosite; 
global $index;  
global $parameters;

//dashboard = new Dashboard();
$infosite['name_site'] = 'Dashboard';

switch ($parameters[1] ?? null) {
	case 'clear-cache':
		if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST' || !keyform::validateKey($_POST)) {
			tipi::setMsg('Nieprawidlowy token bezpieczenstwa dla czyszczenia cache.', 0);
			framework::Redirect('');
		}

		if (class_exists('Tipi') && Tipi::isAdminDemoAccess($_SESSION['tipi_admin_access'] ?? null)) {
			tipi::setMsg('Konto DEMO nie moze czyscic cache.', Tipi::MSG_ERROR);
			framework::Redirect('');
		}

		try {
			$result = \Tipi\Cache::clearAll();
			$runtime = implode(', ', $result['runtime_cleared'] ?? array());
			$activeDriver = (string) ($result['driver'] ?? 'unknown');
			$configuredDriver = (string) ($result['configured_driver'] ?? $activeDriver);
			$storageStatus = !empty($result['driver_cleared']) ? 'OK' : 'blad';
			tipi::setMsg('Cache wyczyszczony (aktywny: ' . $activeDriver . '; skonfigurowany: ' . $configuredDriver . '; storage: ' . $storageStatus . ($runtime !== '' ? '; runtime: ' . $runtime : '; runtime: brak') . ')');
		} catch (\Throwable $e) {
			if (class_exists('logger')) {
				logger::addEvent(3, __FILE__, __LINE__, 'dashboard/clear-cache failed: ' . $e->getMessage());
			}
			tipi::setMsg('Nie udalo sie wyczyscic cache: ' . $e->getMessage(), 0);
		}

		framework::Redirect('');
		break;
	default:
		include($index->framework($infosite));
		break;
}


//switch($parameters[0])
//{
//		   case NULL:
//			  include($framework->getGS('artykuly'));    
//			  break;
//			case 'str':
//			   include($framework->getGS('artykuly'));   
//			  break;  
//		   default:
//			  include($framework->getGS('artykul')); 
//			 
//}